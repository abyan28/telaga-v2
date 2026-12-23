<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Ppdb\AturanFormulirPpdb;
use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Menambah atau mengubah biodata murid (alur 4). Wali kelas boleh mengubah biodata murid kelasnya, tanpa NIS (Task 14.23). Murid yang ditambah dari sini adalah murid lama, jadi
 * langsung Aktif dengan tanggal aktif. Calon dibuat oleh PPDB. Status diubah lewat UbahStatusMurid.
 */
class SimpanMurid
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan murid dari isian biodata. Saat menambah, `tanggal_aktif` wajib. NIS yang sudah terisi tidak dapat
     * diubah (NIS yang sudah terbit tidak berubah, alur 5), dan isian status diabaikan.
     *
     * @param  array<string, mixed>  $data
     */
    public function handle(Akun $pelaku, array $data, ?Murid $murid = null): Murid
    {
        // Menambah murid hanya pemegang murid.ubah; mengubah biodata juga boleh wali kelas untuk murid kelasnya (Task 14.23).
        $murid === null
            ? Gate::forUser($pelaku)->authorize('murid.ubah')
            : Gate::forUser($pelaku)->authorize('update', $murid);

        // Saat mengubah, isian yang tidak dikirim tetap memakai nilai yang tersimpan.
        $isian = AturanIsianMurid::bersihkanWali(array_merge($murid?->ringkasan() ?? [], AturanIsianMurid::bakukan($data)));
        $nis = array_key_exists('nis', $data) ? $this->bersihkan($data['nis']) : $murid?->nis;

        // NIS tetap urusan pemegang murid.ubah: wali kelas tidak dapat mengisi atau menggantinya.
        if ($murid !== null && $nis !== $murid->nis && $nis !== null && ! Gate::forUser($pelaku)->allows('kelola', $murid)) {
            throw ValidationException::withMessages(['nis' => 'NIS hanya dapat diisi oleh petugas yang mengelola data murid.']);
        }

        if ($murid !== null && filled($murid->nis) && $nis !== null && $nis !== $murid->nis) {
            throw ValidationException::withMessages(['nis' => 'NIS yang sudah terbit tidak dapat diubah.']);
        }

        // NIS yang sudah terbit tetap, juga jika isiannya dikosongkan pada formulir ubah.
        $isian['nis'] = filled($murid?->nis) ? $murid->nis : $nis;

        $aturan = AturanIsianMurid::aturan($murid, $isian);

        foreach (self::wajib($murid, $isian) as $kolom) {
            $aturan[$kolom] = ['required', ...array_values(array_filter($aturan[$kolom], fn (mixed $satu): bool => $satu !== 'nullable' && $satu !== 'required'))];
        }

        if ($murid === null) {
            $aturan['tanggal_aktif'] = ['required', 'date'];
            $isian['tanggal_aktif'] = $this->bersihkan($data['tanggal_aktif'] ?? null);
        }

        $sah = Validator::make($isian, $aturan, AturanFormulirPpdb::pesan() + ['tanggal_aktif.required' => 'Tanggal aktif wajib diisi.'], AturanFormulirPpdb::namaIsian() + ['tanggal_aktif' => 'tanggal aktif'])->validate();

        // "Belum mengaji" pada formulir sama artinya dengan kosong, jadi data lama yang kosong tidak berubah menjadi tidak.
        if ($murid !== null && $murid->sudah_mengaji === null && ($sah['sudah_mengaji'] ?? null) === false) {
            $sah['sudah_mengaji'] = null;
        }

        return DB::transaction(function () use ($pelaku, $sah, $murid) {
            if ($murid === null) {
                return $this->buat($pelaku, $sah);
            }

            $lama = $murid->ringkasan();
            $murid->fill($sah)->save();
            KelengkapanDataTambahan::perbarui($murid);
            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan(KelengkapanDataTambahan::tanpaKoordinat($lama), KelengkapanDataTambahan::tanpaKoordinat($murid->ringkasan()));

            if ($nilaiLama !== [] || $nilaiBaru !== []) {
                $this->catat->handle(AksiLog::Ubah, "mengubah biodata murid {$murid->nama_lengkap}", $murid, $nilaiLama, $nilaiBaru, pelaku: $pelaku);
            }

            return $murid;
        });
    }

    /**
     * Kolom yang wajib diisi staf (Task 12.5, diubah Task 14.15). Saat menambah, hanya isian minimum yang sama dengan
     * impor Excel (Nama Lengkap dan Jenis Kelamin; Tanggal Aktif ditambahkan terpisah), karena isian wajib lain tidak
     * menghalangi simpan dan langsung dihitung merah di Kelengkapan Data. Saat mengubah, isian wajib (formulir PPDB dan
     * data tambahan) yang sudah terisi tidak boleh dikosongkan, dan yang masih kosong tidak menghalangi simpan.
     *
     * @param  array<string, mixed>  $isian  isian yang akan disimpan
     * @return list<string>
     */
    public static function wajib(?Murid $murid, array $isian): array
    {
        $formulir = AturanFormulirPpdb::wajibSaatDikirim($isian);

        if ($murid === null) {
            return ['nama_lengkap', 'jenis_kelamin'];
        }

        $tambahan = array_keys(KelengkapanDataTambahan::wajib($isian));
        $tambahan = array_merge(array_diff($tambahan, ['koordinat']), ['lintang', 'bujur']);
        $lama = $murid->ringkasan();

        return array_values(array_filter(
            array_unique([...$formulir, ...$tambahan]),
            fn (string $kolom): bool => filled($lama[$kolom] ?? null),
        ));
    }

    /**
     * Membuat murid Aktif dari isian yang sudah diperiksa dan mencatatnya di log. Dipakai juga impor Excel
     * (ImporMurid), yang memeriksa izin dan isiannya sendiri, dan memberi `$kodeKelompok` yang sama untuk semua log impor.
     *
     * @param  array<string, mixed>  $sah  isian biodata yang lolos validasi, termasuk tanggal_aktif
     */
    public function buat(Akun $pelaku, array $sah, ?string $kodeKelompok = null): Murid
    {
        // Dimuat ulang agar nilai bawaan kolom (misalnya WNI dan Dalam Negeri) ikut dinilai kelengkapannya.
        $murid = Murid::query()->create($sah + ['status' => StatusMurid::Aktif])->refresh();
        KelengkapanDataTambahan::perbarui($murid);

        $this->catat->handle(
            AksiLog::Tambah,
            "menambah murid {$murid->nama_lengkap}",
            $murid,
            nilaiBaru: array_filter(KelengkapanDataTambahan::tanpaKoordinat($murid->ringkasan()) + ['tanggal_aktif' => $murid->tanggal_aktif?->toDateString()], fn ($nilai) => $nilai !== null),
            pelaku: $pelaku,
            kodeKelompok: $kodeKelompok,
        );

        return $murid;
    }

    /**
     * Teks dipangkas, dan teks kosong menjadi null.
     */
    private function bersihkan(mixed $nilai): mixed
    {
        $nilai = is_string($nilai) ? trim($nilai) : $nilai;

        return $nilai === '' ? null : $nilai;
    }
}
