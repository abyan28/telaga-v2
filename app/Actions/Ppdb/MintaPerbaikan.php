<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Meminta wali memperbaiki formulir atau mengunggah ulang dokumen (alur 5 langkah 2; spec 4.3 dan 12.12). Dikirim
 * menjadi Perlu perbaikan dengan catatan, lalu wali dikabari lewat satu email. Saat masih Perlu perbaikan, permintaan
 * dapat diulang untuk menambah dokumen atau catatan yang terlewat.
 */
class MintaPerbaikan
{
    public function __construct(private CatatLog $catat, private UbahStatusPendaftaran $ubahStatus, private KabariPendaftaran $kabari) {}

    /**
     * Mengubah status beserta catatan perbaikan. Dokumen yang ditolak ikut disebut di email.
     *
     * @param  array<int|string, mixed>|null  $dokumen  id semua dokumen yang harus diunggah ulang; null berarti dokumen tidak diubah
     * @param  array<int|string, mixed>  $berkasDilihat  penanda berkas per id dokumen saat jendela dibuka (`penandaBerkas()`)
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, ?string $catatan, ?array $dokumen = null, array $berkasDilihat = []): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        $isian = Validator::make(['catatan' => $catatan, 'dokumen' => $dokumen], [
            'catatan' => ['required', 'string', 'max:1000'],
            'dokumen' => ['nullable', 'array'],
            'dokumen.*' => ['integer'],
        ], [
            'catatan.required' => 'Tulis yang perlu diperbaiki wali.',
        ], ['catatan' => 'Catatan', 'dokumen' => 'Dokumen', 'dokumen.*' => 'Dokumen'])->validate();

        return DB::transaction(function () use ($pelaku, $pendaftaran, $isian, $dokumen, $berkasDilihat): Pendaftaran {
            $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->id);
            $statusLama = $pendaftaran->status;

            if (! in_array($statusLama, self::statusBoleh(), true)) {
                throw ValidationException::withMessages(['catatan' => "Perbaikan hanya diminta saat pendaftaran Dikirim atau Perlu perbaikan. Status sekarang {$statusLama->label()}."]);
            }

            $perubahan = $dokumen === null ? [] : $this->tandaiDokumen($pelaku, $pendaftaran, array_map(intval(...), array_values($dokumen)), $berkasDilihat);

            $catatan = trim((string) $isian['catatan']);
            $this->ubahStatus->handle($pendaftaran, StatusPendaftaran::PerluPerbaikan, $pelaku, $catatan);

            $this->catat->handle(
                AksiLog::PpdbMintaPerbaikan,
                "meminta perbaikan formulir {$pendaftaran->label()}",
                $pendaftaran,
                nilaiLama: ['status' => $statusLama->value],
                nilaiBaru: ['status' => StatusPendaftaran::PerluPerbaikan->value, 'catatan' => $catatan, ...($perubahan === [] ? [] : ['dokumen' => $perubahan])],
                pelaku: $pelaku,
            );

            $ditolak = $pendaftaran->dokumen()->with('jenisDokumen')->where('status', StatusDokumen::Ditolak)->get()
                ->map(fn ($d): string => $d->jenisDokumen->nama.($d->catatan ? " ({$d->catatan})" : ''))
                ->implode(', ');

            $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::PERLU_PERBAIKAN, $catatan, $ditolak === '' ? [] : ["Dokumen yang perlu diganti: {$ditolak}."]);

            return $pendaftaran;
        });
    }

    /**
     * Status pendaftaran yang boleh diminta perbaikan.
     *
     * @return list<StatusPendaftaran>
     */
    public static function statusBoleh(): array
    {
        return [StatusPendaftaran::Dikirim, StatusPendaftaran::PerluPerbaikan];
    }

    /**
     * Penanda berkas sebuah dokumen, berganti setiap kali berkasnya diganti wali.
     */
    public static function penandaBerkas(DokumenPendaftaran $dokumen): string
    {
        return md5($dokumen->berkas);
    }

    /**
     * Menyamakan dokumen dengan pilihan Operator: yang dipilih menjadi Ditolak agar dapat diganti wali, termasuk yang
     * sudah Diterima, dan yang Ditolak tetapi tidak dipilih kembali Menunggu. Catatan dokumen yang sudah Ditolak tetap.
     *
     * @param  list<int>  $dipilih
     * @param  array<int|string, mixed>  $berkasDilihat
     * @return array<string, string> status baru per nama dokumen yang berubah
     *
     * @throws ValidationException
     */
    private function tandaiDokumen(Akun $pelaku, Pendaftaran $pendaftaran, array $dipilih, array $berkasDilihat): array
    {
        if (! $pendaftaran->biayaPendaftaranLunas()) {
            if ($dipilih !== []) {
                throw ValidationException::withMessages(['dokumen' => 'Berkas diperiksa setelah biaya pendaftaran Lunas.']);
            }

            return [];
        }

        $semua = $pendaftaran->dokumen()->with('jenisDokumen')->lockForUpdate()->get()->keyBy('id');

        if (array_diff($dipilih, $semua->modelKeys()) !== []) {
            throw ValidationException::withMessages(['dokumen' => 'Dokumen yang dipilih bukan milik pendaftaran ini.']);
        }

        $perubahan = [];

        foreach ($semua as $dokumen) {
            $diminta = in_array($dokumen->id, $dipilih, true);
            $penanda = $berkasDilihat[$dokumen->id] ?? null;

            // Berkas yang baru diganti wali belum dilihat Operator, jadi tidak boleh ikut tertolak.
            if ($diminta && $penanda !== null && $penanda !== self::penandaBerkas($dokumen)) {
                throw ValidationException::withMessages(['dokumen' => "{$dokumen->jenisDokumen->nama} baru saja diganti wali. Tutup jendela ini, lalu periksa berkas barunya."]);
            }

            if ($diminta === ($dokumen->status === StatusDokumen::Ditolak)) {
                continue;
            }

            $dokumen->update([
                'status' => $diminta ? StatusDokumen::Ditolak : StatusDokumen::Menunggu,
                'catatan' => null,
                'diperiksa_oleh_id' => $diminta ? $pelaku->id : null,
                'diperiksa_pada' => $diminta ? now() : null,
            ]);
            $perubahan[$dokumen->jenisDokumen->nama] = $dokumen->status->value;
        }

        return $perubahan;
    }
}
