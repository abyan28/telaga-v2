<?php

namespace App\Support\Portal;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Models\Kesiswaan\Murid;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use BackedEnum;
use Carbon\CarbonInterface;

/**
 * Isi halaman Profil Anak di portal wali (Task 14.26): kartu-kartu baca saja per tab, memakai kolom murid yang sama
 * dengan rincian murid di panel staf. Setiap kartu berisi judul, ikon, dan baris label dan nilai; nilai kosong ditulis "-".
 * Buku Induk tidak ditampilkan ke wali. Pemanggil memastikan murid itu anak tertaut akun yang sedang masuk.
 *
 * @phpstan-type Baris array{label: string, nilai: string, lebar: bool}
 * @phpstan-type Kartu array{judul: string, ikon: string, baris: list<Baris>, lebar: bool}
 * @phpstan-type Bagian array{kunci: string, label: string, kartu: list<Kartu>}
 */
class ProfilAnakWali
{
    /** Kunci tab yang dikenal, urut seperti tampilannya (Dokumen disusun terpisah dari berkas). */
    public const TAB = ['biodata' => 'Biodata', 'orang-tua' => 'Orang Tua/Wali', 'keterangan-lain' => 'Keterangan Lain', 'data-tambahan' => 'Data Tambahan', 'dokumen' => 'Dokumen'];

    /**
     * Empat tab berisi kartu (tanpa Dokumen).
     *
     * @return list<Bagian>
     */
    public function bagian(Murid $murid): array
    {
        $orangTua = [$this->orangTua($murid, 'ayah', 'Ayah'), $this->orangTua($murid, 'ibu', 'Ibu')];

        if (AturanIsianMurid::perluWali(['ayah_status' => $murid->ayah_status?->value, 'ibu_status' => $murid->ibu_status?->value])) {
            $orangTua[] = $this->kartu('Identitas Wali', 'shield-check', [
                ['Nama', $murid->wali_nama], ['NIK', $murid->wali_nik], ['Tempat Lahir', $murid->wali_tempat_lahir],
                ['Tanggal Lahir', $murid->wali_tanggal_lahir], ['Pendidikan Akhir', $murid->wali_pendidikan], ['Pekerjaan', $murid->wali_pekerjaan],
                ['Penghasilan per Bulan', $murid->wali_penghasilan], ['Nomor HP', $murid->wali_no_hp],
            ], true);
        }

        return [
            ['kunci' => 'biodata', 'label' => self::TAB['biodata'], 'kartu' => [
                $this->kartu('Identitas Dasar', 'face-smile', [
                    ['Nama Lengkap', $murid->nama_lengkap], ['Nama Panggilan', $murid->nama_panggilan], ['Jenis Kelamin', $murid->jenis_kelamin],
                    ['Agama', $murid->agama], ['Kewarganegaraan', $murid->kewarganegaraan], ['Bahasa Sehari-hari', $murid->bahasa_sehari_hari],
                ]),
                $this->kartu('Kelahiran', 'cake', [
                    ['Tempat Lahir', $murid->tempat_lahir], ['Tanggal Lahir', $murid->tanggal_lahir],
                    ['Usia', $murid->usiaPada() === null ? null : $murid->usiaPada().' tahun'], ['Anak Ke', $murid->anak_ke], ['Jumlah Saudara Kandung', $murid->jumlah_saudara],
                ]),
                $this->kartu('Identitas Resmi', 'identification', [
                    ['NIS', $murid->nis], ['NISN', filled($murid->nisn) ? $murid->nisn : 'Menunggu EMIS'], ['NIK', $murid->nik], ['Nomor KK', $murid->no_kk],
                ]),
                $this->kartu('Kesehatan', 'heart', [['Kelainan Jasmani atau Penyakit', $murid->riwayat_penyakit]], true),
                $this->kartu('Alamat Anak', 'map-pin', [['Alamat', $murid->alamatLengkap()]], true),
            ]],
            ['kunci' => 'orang-tua', 'label' => self::TAB['orang-tua'], 'kartu' => $orangTua],
            ['kunci' => 'keterangan-lain', 'label' => self::TAB['keterangan-lain'], 'kartu' => [
                $this->kartu('Mengaji', 'book-open', [
                    ['Sudah Mengaji', $murid->sudah_mengaji === null ? null : ($murid->sudah_mengaji ? 'Sudah' : 'Belum')],
                    ['Tempat Mengaji', $murid->tempat_mengaji], ['Metode', $murid->metode_mengaji], ['Jilid', $murid->jilid_mengaji],
                ]),
                $this->kartu('Pendidikan Sebelumnya', 'academic-cap', [['Pernah Belajar di', $murid->riwayat_belajar], ['Tempat Belajar', $murid->tempat_belajar]]),
                $this->kartu('Kebutuhan Anak', 'sparkles', [['Ukuran Baju', $murid->ukuran_baju], ['Kebutuhan Khusus', $murid->kebutuhan_khusus], ['Disabilitas', $murid->disabilitas]]),
            ]],
            ['kunci' => 'data-tambahan', 'label' => self::TAB['data-tambahan'], 'kartu' => [
                $this->kartu('Keluarga dan Biaya', 'home', [
                    ['Yang Membiayai Sekolah', $murid->yang_membiayai], ['Status Tempat Tinggal', $murid->status_tempat_tinggal], ['Nama Kepala Keluarga', $murid->nama_kepala_keluarga],
                ]),
                $this->kartu('Perjalanan ke Sekolah', 'truck', [
                    ['Transportasi', $murid->transportasi], ['Jarak ke Sekolah', $murid->jarak_ke_sekolah], ['Waktu Tempuh', $murid->waktu_tempuh],
                    ['Koordinat Rumah', filled($murid->lintang) && filled($murid->bujur) ? "{$murid->lintang}, {$murid->bujur}" : null],
                ]),
                $this->kartu('Bantuan Sosial', 'hand-raised', [['Nomor KIP', $murid->nomor_kip], ['Nomor KKS', $murid->nomor_kks], ['Nomor PKH', $murid->nomor_pkh]]),
                $this->kartu('Minat dan Imunisasi', 'star', [
                    ['Cita-cita', $murid->cita_cita], ['Hobi', $murid->hobi],
                    ['Imunisasi', $murid->imunisasi === null ? null : implode(', ', array_map(fn (string $kode): string => JenisImunisasi::tryFrom($kode)?->label() ?? $kode, $murid->imunisasi))],
                    ['Dilengkapi Pada', $murid->data_tambahan_lengkap_pada],
                ], true),
            ]],
        ];
    }

    /**
     * Isian data tambahan yang masih kosong, untuk lencana di tab Data Tambahan.
     *
     * @return list<string>
     */
    public function kosongDataTambahan(Murid $murid): array
    {
        return KelengkapanDataTambahan::yangKosong($murid);
    }

    /**
     * Kartu identitas ayah atau ibu.
     *
     * @return Kartu
     */
    private function orangTua(Murid $murid, string $awalan, string $nama): array
    {
        $pekerjaan = $murid->{"{$awalan}_pekerjaan"};
        $lainnya = $murid->{"{$awalan}_pekerjaan_lainnya"};

        return $this->kartu("Identitas {$nama}", 'user', [
            ['Keadaan', $murid->{"{$awalan}_status"}], ['Nama', $murid->{"{$awalan}_nama"}], ['NIK', $murid->{"{$awalan}_nik"}],
            ['Tempat Lahir', $murid->{"{$awalan}_tempat_lahir"}], ['Tanggal Lahir', $murid->{"{$awalan}_tanggal_lahir"}], ['Agama', $murid->{"{$awalan}_agama"}],
            ['Kewarganegaraan', $murid->{"{$awalan}_kewarganegaraan"}], ['Domisili', $murid->{"{$awalan}_domisili"}], ['Pendidikan Akhir', $murid->{"{$awalan}_pendidikan"}],
            ['Pekerjaan', $pekerjaan instanceof BackedEnum && method_exists($pekerjaan, 'label') ? $pekerjaan->label().(filled($lainnya) ? " ({$lainnya})" : '') : null],
            ['Penghasilan per Bulan', $murid->{"{$awalan}_penghasilan"}], ['Nomor HP', $murid->{"{$awalan}_no_hp"}], ['Alamat', $murid->{"{$awalan}_alamat"}],
        ]);
    }

    /**
     * Satu kartu dari daftar pasangan label dan nilai mentah.
     *
     * @param  list<array{0: string, 1: mixed}>  $baris
     * @return Kartu
     */
    private function kartu(string $judul, string $ikon, array $baris, bool $lebar = false): array
    {
        return [
            'judul' => $judul,
            'ikon' => $ikon,
            'lebar' => $lebar,
            'baris' => array_map(fn (array $b): array => ['label' => $b[0], 'nilai' => self::teks($b[1]), 'lebar' => in_array($b[0], ['Alamat', 'Kelainan Jasmani atau Penyakit', 'Imunisasi'], true)], $baris),
        ];
    }

    /**
     * Nilai mentah menjadi teks tampilan: enum memakai labelnya, tanggal dd/mm/yyyy, kosong "-".
     */
    private static function teks(mixed $nilai): string
    {
        return match (true) {
            $nilai instanceof BackedEnum => method_exists($nilai, 'label') ? (string) $nilai->label() : (string) $nilai->value,
            $nilai instanceof CarbonInterface => $nilai->format('d/m/Y'),
            $nilai === null || $nilai === '' => '-',
            default => (string) $nilai,
        };
    }
}
