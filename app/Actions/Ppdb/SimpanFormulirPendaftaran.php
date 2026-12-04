<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menyimpan isian formulir PPDB sebagai draf atau perbaikan, tanpa mengirimnya (alur 5, Pendaftaran). Dipakai formulir
 * calon wali dan formulir yang diisi Operator atas nama wali (Task 4.4).
 */
class SimpanFormulirPendaftaran
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Pendaftaran baru dibuat pada periode yang sedang Dibuka, untuk `$pendaftar` (bawaan: pelaku sendiri; akun lain
     * hanya dengan izin `ppdb.daftarkan`). Pendaftaran lama hanya dapat diubah saat Draf atau Perlu perbaikan. Hanya nama
     * lengkap anak yang wajib, dan format isian yang terisi tetap diperiksa. Tingkat tujuan diusulkan ulang dari usia
     * selama formulir belum pernah dikirim.
     *
     * @param  array<string, mixed>  $data  isian dengan nama kolom `murid`
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, array $data, ?Pendaftaran $pendaftaran = null, ?Akun $pendaftar = null): Pendaftaran
    {
        if ($pendaftaran === null && $pendaftar !== null && $pendaftar->id !== $pelaku->id) {
            Gate::forUser($pelaku)->authorize('ppdb.daftarkan');
        }

        if ($pendaftaran !== null) {
            Gate::forUser($pelaku)->authorize('update', $pendaftaran);
        }

        $isian = AturanFormulirPpdb::bakukan(Validator::make(
            $data,
            AturanFormulirPpdb::aturan($data),
            AturanFormulirPpdb::pesan(),
            AturanFormulirPpdb::namaIsian(),
        )->validate());

        return DB::transaction(function () use ($pelaku, $isian, $pendaftaran, $pendaftar): Pendaftaran {
            if ($pendaftaran === null) {
                return $this->buat($pelaku, $pendaftar ?? $pelaku, $isian);
            }

            return $this->ubah($pelaku, $isian, $pendaftaran);
        });
    }

    /**
     * Membuat draf baru pada periode yang Dibuka.
     *
     * @param  array<string, mixed>  $isian
     */
    private function buat(Akun $pelaku, Akun $pendaftar, array $isian): Pendaftaran
    {
        $periode = PeriodePpdb::dibuka();

        if ($periode === null) {
            throw ValidationException::withMessages(['formulir' => 'Pendaftaran PPDB belum dibuka.']);
        }

        $pendaftaran = new Pendaftaran([
            'periode_ppdb_id' => $periode->id,
            'akun_id' => $pendaftar->id,
            'diisi_oleh_id' => $pelaku->id,
            'jenis' => JenisPendaftaran::Ppdb,
            'status' => StatusPendaftaran::Draf,
        ]);
        $pendaftaran->setRelation('periode', $periode);
        $this->isi($pendaftaran, $isian);
        $pendaftaran->save();

        $this->catat->handle(
            AksiLog::Tambah,
            "membuat draf formulir PPDB {$pendaftaran->nama_lengkap}",
            $pendaftaran,
            nilaiBaru: array_filter(AturanFormulirPpdb::isianDari($pendaftaran), fn (mixed $nilai): bool => $nilai !== null),
            pelaku: $pelaku,
        );

        return $pendaftaran;
    }

    /**
     * Mengubah pendaftaran yang masih boleh diubah. Barisnya dikunci agar tidak bertabrakan dengan pengiriman.
     *
     * @param  array<string, mixed>  $isian
     */
    private function ubah(Akun $pelaku, array $isian, Pendaftaran $pendaftaran): Pendaftaran
    {
        $pendaftaran = Pendaftaran::query()->with('periode.tahunAjaran')->lockForUpdate()->findOrFail($pendaftaran->id);
        Gate::forUser($pelaku)->authorize('update', $pendaftaran);

        $lama = AturanFormulirPpdb::isianDari($pendaftaran) + ['tingkat_id' => $pendaftaran->tingkat_id];
        $this->isi($pendaftaran, $isian);
        $pendaftaran->save();

        [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan($lama, AturanFormulirPpdb::isianDari($pendaftaran) + ['tingkat_id' => $pendaftaran->tingkat_id]);

        if ($nilaiBaru !== []) {
            $this->catat->handle(AksiLog::Ubah, "mengubah formulir PPDB {$pendaftaran->nama_lengkap}", $pendaftaran, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
        }

        return $pendaftaran;
    }

    /**
     * Mengisi kolom inti dan `data_formulir`, lalu mengusulkan tingkat dari usia jika formulir belum pernah dikirim,
     * kecuali pindahan.
     *
     * @param  array<string, mixed>  $isian
     */
    private function isi(Pendaftaran $pendaftaran, array $isian): void
    {
        foreach (['anak_ke', 'jumlah_saudara'] as $kolom) {
            if (isset($isian[$kolom])) {
                $isian[$kolom] = (int) $isian[$kolom];
            }
        }

        if (isset($isian['sudah_mengaji'])) {
            $isian['sudah_mengaji'] = (bool) $isian['sudah_mengaji'];
        }

        $inti = array_intersect_key($isian, array_flip(AturanFormulirPpdb::KOLOM_INTI));
        $pendaftaran->fill($inti + array_fill_keys(AturanFormulirPpdb::KOLOM_INTI, null));
        $pendaftaran->data_formulir = array_diff_key($isian, array_flip(AturanFormulirPpdb::KOLOM_INTI));

        // Tingkat pindahan dipilih Operator saat pendaftaran dibuat, sehingga tidak diusulkan ulang (spec 4.4 Keputusan 3).
        if ($pendaftaran->dikirim_pada === null && $pendaftaran->jenis !== JenisPendaftaran::Pindahan) {
            $pendaftaran->tingkat_id = SyaratUsiaPpdb::usulanTingkat($pendaftaran->tanggal_lahir, $pendaftaran->periode->tahunAjaran)->id;
        }
    }
}
