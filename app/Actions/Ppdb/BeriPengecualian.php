<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Ppdb\BiayaPenerimaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Pengecualian syarat pembayaran untuk Calon (alur 5 NIS dan menjadi murid aktif; spec 4.5), satu per satu atau
 * sekaligus untuk Calon "sudah membayar sebagian" yang dicentang. Alasan wajib dan dicatat di log.
 */
class BeriPengecualian
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Memberi pengecualian kepada satu Calon.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $alasan): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.nis');
        $alasan = $this->alasan($alasan);

        return DB::transaction(function () use ($pelaku, $pendaftaran, $alasan): Pendaftaran {
            $pendaftaran = Pendaftaran::query()->with('murid')->lockForUpdate()->findOrFail($pendaftaran->id);

            if (! self::calon($pendaftaran)) {
                throw ValidationException::withMessages(['alasan' => 'Pengecualian hanya untuk anak yang sudah diterima dan masih berstatus Calon.']);
            }

            if ($pendaftaran->dikecualikan_pada !== null) {
                throw ValidationException::withMessages(['alasan' => "{$pendaftaran->nama_lengkap} sudah diberi pengecualian."]);
            }

            $this->beri($pelaku, $pendaftaran, $alasan, null);

            return $pendaftaran;
        });
    }

    /**
     * Memberi pengecualian sekaligus kepada pendaftaran terpilih yang termasuk kelompok "sudah membayar sebagian", dengan
     * satu alasan dan satu kode kelompok log. Yang bukan kelompok itu dilewati. Mengembalikan jumlah anak.
     *
     * @param  iterable<int>  $idPendaftaran
     *
     * @throws ValidationException
     */
    public function massal(Akun $pelaku, iterable $idPendaftaran, ?string $alasan): int
    {
        Gate::forUser($pelaku)->authorize('ppdb.nis');
        $alasan = $this->alasan($alasan);
        $id = collect($idPendaftaran)->map(fn ($i): int => (int) $i)->all();

        return DB::transaction(function () use ($pelaku, $id, $alasan): int {
            $kode = (string) Str::uuid();
            $daftar = BiayaPenerimaan::saring(self::kueriCalon()->whereKey($id), BiayaPenerimaan::SEBAGIAN)
                ->orderBy('nama_lengkap')
                ->lockForUpdate()
                ->get();

            foreach ($daftar as $pendaftaran) {
                $this->beri($pelaku, $pendaftaran, $alasan, $kode);
            }

            return $daftar->count();
        });
    }

    /**
     * Pendaftaran Diterima yang muridnya masih Calon.
     *
     * @return Builder<Pendaftaran>
     */
    public static function kueriCalon(): Builder
    {
        return Pendaftaran::query()
            ->where('pendaftaran.status', StatusPendaftaran::Diterima)
            ->whereHas('murid', fn (Builder $murid) => $murid->where('status', StatusMurid::Calon));
    }

    /**
     * Apakah pendaftaran ini Diterima dan muridnya masih Calon.
     */
    public static function calon(Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->status === StatusPendaftaran::Diterima && $pendaftaran->murid?->status === StatusMurid::Calon;
    }

    /**
     * Mengisi kolom pengecualian dan mencatat log.
     */
    private function beri(Akun $pelaku, Pendaftaran $pendaftaran, string $alasan, ?string $kode): void
    {
        $pendaftaran->forceFill([
            'dikecualikan_pada' => now(),
            'dikecualikan_oleh_id' => $pelaku->id,
            'alasan_pengecualian' => $alasan,
        ])->save();

        $this->catat->handle(
            AksiLog::PpdbPengecualian,
            "memberi pengecualian syarat pembayaran kepada {$pendaftaran->label()}",
            $pendaftaran,
            nilaiBaru: ['alasan_pengecualian' => $alasan],
            pelaku: $pelaku,
            kodeKelompok: $kode,
        );
    }

    /**
     * Memeriksa alasan wajib.
     *
     * @throws ValidationException
     */
    private function alasan(?string $alasan): string
    {
        $isian = Validator::make(['alasan' => $alasan], ['alasan' => ['required', 'string', 'max:255']], [
            'alasan.required' => 'Alasan pengecualian wajib diisi.',
        ], ['alasan' => 'Alasan'])->validate();

        return trim((string) $isian['alasan']);
    }
}
