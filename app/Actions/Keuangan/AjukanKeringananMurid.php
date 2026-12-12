<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\KategoriKeringanan;
use App\Enums\Keuangan\SasaranKeringanan;
use App\Enums\Keuangan\StatusKeringanan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\Izin;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Sistem\Akun;
use App\Notifications\Keuangan\KeringananMenunggu;
use App\Policies\Keuangan\KeringananMuridPolicy;
use App\Support\PenerimaNotifikasi;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Pengajuan keringanan per murid (spec 11.14): Bendahara atau Operator mengajukan, Kepala RA dikabari. Pengajuan oleh
 * pemegang `keringanan.setujui` langsung disetujui (Keputusan 12). Juga menarik pengajuan yang belum diputuskan.
 */
class AjukanKeringananMurid
{
    public function __construct(
        private CatatLog $catat,
        private PutuskanKeringananMurid $putuskan,
        private PenerimaNotifikasi $penerima,
    ) {}

    /**
     * Mengajukan keringanan. `$data`: sasaran, persen, kategori, keterangan, dan untuk SPP berlaku_mulai serta
     * berlaku_sampai (Y-m atau tanggal apa pun di bulan itu).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Murid $murid, array $data): KeringananMurid
    {
        $isian = $this->validasi($data);

        return DB::transaction(function () use ($pelaku, $murid, $isian): KeringananMurid {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);

            if (! KeringananMuridPolicy::ajukanUntuk($pelaku, $murid)) {
                throw new AuthorizationException('Keringanan hanya dapat diajukan untuk murid Calon atau Aktif oleh pemegang izin.');
            }

            $sasaran = SasaranKeringanan::from($isian['sasaran']);
            $menunggu = KeringananMurid::query()->where('murid_id', $murid->id)->where('sasaran', $sasaran)->where('status', StatusKeringanan::Diajukan)->exists();

            if ($menunggu) {
                throw ValidationException::withMessages(['sasaran' => "{$murid->nama_lengkap} masih punya pengajuan keringanan {$sasaran->label()} yang menunggu persetujuan."]);
            }

            $spp = $sasaran === SasaranKeringanan::Spp;
            $keringanan = KeringananMurid::query()->create([
                'murid_id' => $murid->id,
                'sasaran' => $sasaran,
                'persen' => (int) $isian['persen'],
                'kategori' => $isian['kategori'],
                'keterangan' => trim((string) $isian['keterangan']),
                'berlaku_mulai' => $spp ? $isian['berlaku_mulai'] : null,
                'berlaku_sampai' => $spp ? $isian['berlaku_sampai'] : null,
                'status' => StatusKeringanan::Diajukan,
                'diajukan_oleh_id' => $pelaku->id,
                'diajukan_pada' => now(),
            ])->setRelation('murid', $murid);

            $kodeKelompok = (string) Str::uuid();
            $this->catat->handle(
                AksiLog::KeringananAjukan,
                "mengajukan keringanan {$keringanan->label()} untuk {$murid->nama_lengkap}",
                $keringanan,
                nilaiBaru: $this->ringkas($keringanan),
                dataTambahan: ['keterangan' => $keringanan->keterangan],
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );

            if ($pelaku->can(Izin::KeringananSetujui->value)) {
                return $this->putuskan->setujui($pelaku, $keringanan, null, $kodeKelompok);
            }

            $penerima = $this->penerima->pemegangIzin(Izin::KeringananSetujui);

            if ($penerima->isNotEmpty()) {
                Notification::send($penerima, new KeringananMenunggu($murid->nama_lengkap, $keringanan->label(), $pelaku->nama));
            }

            return $keringanan;
        });
    }

    /**
     * Menarik pengajuan yang belum diputuskan: pengajunya sendiri atau pemegang izin persetujuan.
     *
     * @throws AuthorizationException
     */
    public function tarik(Akun $pelaku, KeringananMurid $keringanan): KeringananMurid
    {
        return DB::transaction(function () use ($pelaku, $keringanan): KeringananMurid {
            $keringanan = KeringananMurid::query()->with('murid')->lockForUpdate()->findOrFail($keringanan->id);
            Gate::forUser($pelaku)->authorize('tarik', $keringanan);

            $keringanan->update(['status' => StatusKeringanan::Ditarik, 'diakhiri_oleh_id' => $pelaku->id, 'diakhiri_pada' => now()]);

            $this->catat->handle(
                AksiLog::KeringananTarik,
                "menarik pengajuan keringanan {$keringanan->label()} untuk {$keringanan->murid->nama_lengkap}",
                $keringanan,
                nilaiLama: ['status' => StatusKeringanan::Diajukan->value],
                nilaiBaru: ['status' => StatusKeringanan::Ditarik->value],
                pelaku: $pelaku,
            );

            return $keringanan;
        });
    }

    /**
     * Ringkasan keringanan untuk log, tanpa keterangan (keterangan di data tambahan).
     *
     * @return array<string, mixed>
     */
    public static function ringkas(KeringananMurid $keringanan): array
    {
        return [
            'sasaran' => $keringanan->sasaran->value,
            'persen' => $keringanan->persen,
            'kategori' => $keringanan->kategori->value,
            'berlaku_mulai' => $keringanan->berlaku_mulai?->toDateString(),
            'berlaku_sampai' => $keringanan->berlaku_sampai?->toDateString(),
            'status' => $keringanan->status->value,
        ];
    }

    /**
     * Memeriksa isian. Bulan diubah menjadi tanggal 1 bulan itu.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    private function validasi(array $data): array
    {
        $data['berlaku_mulai'] = $this->awalBulan($data['berlaku_mulai'] ?? null);
        $data['berlaku_sampai'] = $this->awalBulan($data['berlaku_sampai'] ?? null);
        $spp = ($data['sasaran'] ?? null) === SasaranKeringanan::Spp->value;

        return Validator::make($data, [
            'sasaran' => ['required', Rule::in(SasaranKeringanan::kode())],
            'persen' => ['required', 'integer', 'between:1,99'],
            'kategori' => ['required', Rule::in(KategoriKeringanan::kode())],
            'keterangan' => ['required', 'string', 'max:500'],
            'berlaku_mulai' => [$spp ? 'required' : 'nullable', 'date'],
            'berlaku_sampai' => ['nullable', 'date', ...($spp && $data['berlaku_mulai'] !== null ? ['after_or_equal:berlaku_mulai'] : [])],
        ], [
            'persen.between' => 'Persen keringanan 1 sampai 99. Untuk membebaskan satu tagihan, batalkan tagihannya.',
            'keterangan.required' => 'Alasan keringanan wajib diisi.',
            'berlaku_mulai.required' => 'Bulan mulai berlaku wajib diisi untuk keringanan SPP.',
            'berlaku_sampai.after_or_equal' => 'Bulan akhir tidak boleh sebelum bulan mulai.',
        ], [
            'sasaran' => 'Berlaku Untuk',
            'persen' => 'Persen',
            'kategori' => 'Kategori',
            'keterangan' => 'Alasan',
            'berlaku_mulai' => 'Mulai berlaku',
            'berlaku_sampai' => 'Berlaku sampai',
        ])->validate();
    }

    /**
     * Tanggal 1 bulan dari isian (Y-m atau tanggal), atau null jika kosong atau tidak dikenali (ditolak validasi tanggal).
     */
    private function awalBulan(mixed $nilai): ?string
    {
        if (blank($nilai)) {
            return null;
        }

        try {
            $teks = trim((string) $nilai);

            return CarbonImmutable::parse(preg_match('/^\d{4}-\d{2}$/', $teks) === 1 ? "{$teks}-01" : $teks)->startOfMonth()->toDateString();
        } catch (Throwable) {
            return (string) $nilai;
        }
    }
}
