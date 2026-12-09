<?php

namespace App\Support\Ekspor\DataLengkap;

use App\Enums\Kesiswaan\JenisImunisasi;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Support\Ekspor\BukuDataLengkap;
use App\Support\Ekspor\DataLengkap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data lengkap murid: seluruh isi halaman rincian Murid (status, identitas, alamat, ayah, ibu, keterangan lain, data
 * tambahan, buku induk, wali) pada lembar pertama, dan riwayat kelas pada lembar kedua (Task 11.6).
 *
 * @phpstan-import-type Lembar from DataLengkap
 */
class DataLengkapMurid implements DataLengkap
{
    /** Kolom yang ditulis sebagai teks agar nol di depan dan digit panjang tidak berubah. */
    private const KOLOM_TEKS = ['nis', 'nisn', 'nik', 'no_kk', 'ayah_nik', 'ibu_nik', 'wali_nik', 'ayah_no_hp', 'ibu_no_hp', 'wali_no_hp', 'nomor_kip', 'nomor_kks', 'nomor_pkh', 'no_ijazah'];

    /**
     * {@inheritDoc}
     */
    public function berkas(): string
    {
        return 'murid-lengkap';
    }

    /**
     * {@inheritDoc}
     */
    public function nama(): string
    {
        return 'murid';
    }

    /**
     * {@inheritDoc}
     */
    public function siapkan(Builder $kueri): Builder
    {
        return $kueri->with(['penempatan.kelas.tahunAjaran', 'penempatanHariIni.kelas']);
    }

    /**
     * {@inheritDoc}
     */
    public function lembar(Collection $catatan): array
    {
        $kolom = self::kolom();
        $judul = array_column($kolom, 0);
        $kolomTeks = [];

        foreach ($kolom as $i => [, $kunci]) {
            if (is_string($kunci) && in_array($kunci, self::KOLOM_TEKS, true)) {
                $kolomTeks[] = $i;
            }
        }

        $baris = [];
        $riwayat = [];

        foreach ($catatan as $murid) {
            /** @var Murid $murid */
            $baris[] = array_map(fn (array $satu): mixed => BukuDataLengkap::nilai(is_string($satu[1]) ? $murid->{$satu[1]} : ($satu[1])($murid)), $kolom);

            foreach ($murid->penempatan->sortBy('tanggal_mulai') as $penempatan) {
                /** @var PenempatanKelas $penempatan */
                $riwayat[] = [
                    $murid->nis, $murid->nama_lengkap, $penempatan->kelas->nama ?? null, $penempatan->kelas->tahunAjaran->nama ?? null,
                    $penempatan->tanggal_mulai, $penempatan->tanggal_selesai,
                ];
            }
        }

        return [
            ['nama' => 'Murid', 'judul' => $judul, 'baris' => $baris, 'kolomTeks' => $kolomTeks],
            ['nama' => 'Riwayat Kelas', 'judul' => ['NIS', 'Nama Lengkap', 'Kelas', 'Tahun Ajaran', 'Mulai', 'Selesai'], 'baris' => $riwayat, 'kolomTeks' => [0]],
        ];
    }

    /**
     * Kolom isian murid pada rincian: pasangan label dan nama atribut (atau fungsi yang menghitung nilainya). Dipakai
     * juga oleh data lengkap Pendaftaran PPDB untuk isian formulir (`$denganStatus` false menyisakan isian formulir).
     *
     * @return list<array{0: string, 1: string|callable(Murid): mixed}>
     */
    public static function kolom(bool $denganStatus = true): array
    {
        $kolom = [];

        if ($denganStatus) {
            $kolom = [
                ['Status', 'status'],
                ['Kelas Saat Ini', fn (Murid $m): ?string => $m->penempatanHariIni?->kelas?->nama],
                ['Tanggal Aktif', 'tanggal_aktif'],
                ['Tanggal Keluar', 'tanggal_keluar'],
                ['Sekolah Tujuan', 'sekolah_tujuan'],
                ['Alasan Keluar', 'alasan_keluar'],
                ['Keterangan Keluar', 'keterangan_keluar'],
                ['NIS', 'nis'],
            ];
        }

        $kolom = [
            ...$kolom,
            ['Nama Lengkap', 'nama_lengkap'], ['Nama Panggilan', 'nama_panggilan'], ['Jenis Kelamin', 'jenis_kelamin'],
            ['NISN', 'nisn'], ['NIK', 'nik'], ['Nomor KK', 'no_kk'], ['Agama', 'agama'],
            ['Tempat Lahir', 'tempat_lahir'], ['Tanggal Lahir', 'tanggal_lahir'],
            ['Usia (tahun)', fn (Murid $m): ?int => $m->usiaPada()],
            ['Anak Ke', 'anak_ke'], ['Jumlah Saudara', 'jumlah_saudara'], ['Kewarganegaraan', 'kewarganegaraan'],
            ['Bahasa Sehari-hari', 'bahasa_sehari_hari'], ['Kelainan Jasmani atau Penyakit', 'riwayat_penyakit'],
            ['Alamat Anak', fn (Murid $m): ?string => $m->alamatLengkap()],
        ];

        foreach (['ayah' => 'Ayah', 'ibu' => 'Ibu'] as $awalan => $nama) {
            $kolom = [
                ...$kolom,
                ["{$nama}: Keadaan", "{$awalan}_status"], ["{$nama}: Nama", "{$awalan}_nama"], ["{$nama}: NIK", "{$awalan}_nik"],
                ["{$nama}: Tempat Lahir", "{$awalan}_tempat_lahir"], ["{$nama}: Tanggal Lahir", "{$awalan}_tanggal_lahir"],
                ["{$nama}: Agama", "{$awalan}_agama"], ["{$nama}: Kewarganegaraan", "{$awalan}_kewarganegaraan"],
                ["{$nama}: Domisili", "{$awalan}_domisili"], ["{$nama}: Pendidikan Akhir", "{$awalan}_pendidikan"],
                ["{$nama}: Pekerjaan", fn (Murid $m): ?string => self::pekerjaan($m, $awalan)],
                ["{$nama}: Penghasilan per Bulan", "{$awalan}_penghasilan"], ["{$nama}: Nomor HP", "{$awalan}_no_hp"],
                ["{$nama}: Alamat", "{$awalan}_alamat"],
            ];
        }

        $kolom = [
            ...$kolom,
            ['Sudah Mengaji', 'sudah_mengaji'], ['Tempat Mengaji', 'tempat_mengaji'], ['Metode Mengaji', 'metode_mengaji'],
            ['Jilid Mengaji', 'jilid_mengaji'], ['Pernah Belajar di', 'riwayat_belajar'], ['Tempat Belajar', 'tempat_belajar'],
            ['Ukuran Baju', 'ukuran_baju'], ['Kebutuhan Khusus', 'kebutuhan_khusus'], ['Disabilitas', 'disabilitas'],
        ];

        if ($denganStatus) {
            $kolom = [
                ...$kolom,
                ['Yang Membiayai Sekolah', 'yang_membiayai'], ['Status Tempat Tinggal', 'status_tempat_tinggal'],
                ['Transportasi', 'transportasi'], ['Jarak ke Sekolah', 'jarak_ke_sekolah'], ['Waktu Tempuh', 'waktu_tempuh'],
                ['Nama Kepala Keluarga', 'nama_kepala_keluarga'],
                ['Koordinat Rumah', fn (Murid $m): ?string => filled($m->lintang) && filled($m->bujur) ? "{$m->lintang}, {$m->bujur}" : null],
                ['Nomor KIP', 'nomor_kip'], ['Nomor KKS', 'nomor_kks'], ['Nomor PKH', 'nomor_pkh'],
                ['Cita-cita', 'cita_cita'], ['Hobi', 'hobi'],
                ['Imunisasi', fn (Murid $m): ?string => $m->imunisasi === null ? null : implode(', ', array_map(fn (string $kode): string => JenisImunisasi::tryFrom($kode)?->label() ?? $kode, $m->imunisasi))],
                ['Data Tambahan Dilengkapi Pada', 'data_tambahan_lengkap_pada'],
            ];
        }

        $kolom = [
            ...$kolom,
            ['Golongan Darah', 'golongan_darah'], ['Saudara Kandung', 'saudara_kandung'], ['Saudara Tiri', 'saudara_tiri'],
            ['Saudara Angkat', 'saudara_angkat'], ['Ciri-ciri Khusus', 'ciri_khusus'], ['Berasal dari RA atau TK', 'asal_ra_tk'],
            ['Melanjutkan ke Sekolah', 'sekolah_lanjutan'], ['Nomor Ijazah', 'no_ijazah'], ['Tanggal Ijazah', 'tanggal_ijazah'],
        ];

        if ($denganStatus) {
            $kolom = [
                ...$kolom,
                ['Wali: Nama', 'wali_nama'], ['Wali: NIK', 'wali_nik'], ['Wali: Tempat Lahir', 'wali_tempat_lahir'],
                ['Wali: Tanggal Lahir', 'wali_tanggal_lahir'], ['Wali: Pendidikan Akhir', 'wali_pendidikan'],
                ['Wali: Pekerjaan', 'wali_pekerjaan'], ['Wali: Penghasilan per Bulan', 'wali_penghasilan'], ['Wali: Nomor HP', 'wali_no_hp'],
            ];
        }

        return $kolom;
    }

    /**
     * Pekerjaan ayah atau ibu beserta keterangan "lainnya" bila ada, seperti di halaman rincian.
     */
    private static function pekerjaan(Murid $murid, string $awalan): ?string
    {
        $pekerjaan = $murid->{"{$awalan}_pekerjaan"};
        $lainnya = $murid->{"{$awalan}_pekerjaan_lainnya"};

        return $pekerjaan === null ? null : $pekerjaan->label().(filled($lainnya) ? " ({$lainnya})" : '');
    }
}
