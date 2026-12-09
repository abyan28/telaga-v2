<?php

namespace App\Support\Ekspor\DataLengkap;

use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Support\Ekspor\BukuDataLengkap;
use App\Support\Ekspor\DataLengkap;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Data lengkap pendaftaran PPDB: data pendaftaran dan isian formulir anak pada lembar pertama, lalu dokumen, riwayat
 * status, dan tagihan masing-masing satu lembar (Task 11.6).
 *
 * @phpstan-import-type Lembar from DataLengkap
 */
class DataLengkapPendaftaran implements DataLengkap
{
    /**
     * {@inheritDoc}
     */
    public function berkas(): string
    {
        return 'pendaftaran-ppdb-lengkap';
    }

    /**
     * {@inheritDoc}
     */
    public function nama(): string
    {
        return 'pendaftaran PPDB';
    }

    /**
     * {@inheritDoc}
     */
    public function siapkan(Builder $kueri): Builder
    {
        return $kueri->with(['periode.tahunAjaran', 'tingkat', 'akun', 'diisiOleh', 'murid', 'dokumen.jenisDokumen', 'dokumen.diperiksaOleh', 'riwayat.oleh', 'tagihan']);
    }

    /**
     * {@inheritDoc}
     */
    public function lembar(Collection $catatan): array
    {
        $formulir = DataLengkapMurid::kolom(false);
        $judul = [
            'Nomor', 'Jenis', 'Status', 'Periode', 'Tingkat', 'Nama Lengkap', 'NIK', 'Jenis Kelamin', 'Tanggal Lahir',
            'Akun Wali', 'Email Wali', 'Diisi Oleh', 'Dikirim Pada', 'Dikecualikan Pada', 'Alasan Pengecualian',
            'Persen Potongan', 'Nominal Potongan', 'Total Biaya Penerimaan', 'Jatuh Tempo Penerimaan', 'Biaya Pendaftaran',
            ...array_map(fn (array $kolom): string => 'Formulir: '.$kolom[0], $formulir),
        ];

        $utama = [];
        $dokumen = [];
        $riwayat = [];
        $tagihan = [];

        foreach ($catatan as $pendaftaran) {
            /** @var Pendaftaran $pendaftaran */
            $murid = $pendaftaran->murid;
            $isian = array_map(fn (array $kolom): mixed => $murid === null ? null : BukuDataLengkap::nilai(is_string($kolom[1]) ? $murid->{$kolom[1]} : ($kolom[1])($murid)), $formulir);

            $utama[] = [
                $pendaftaran->nomor, $pendaftaran->jenis, $pendaftaran->status, $pendaftaran->periode->nama(), $pendaftaran->tingkat?->nama,
                $pendaftaran->nama_lengkap, $pendaftaran->nik, $pendaftaran->jenis_kelamin, $pendaftaran->tanggal_lahir,
                $pendaftaran->akun?->nama, $pendaftaran->akun?->email, $pendaftaran->diisiOleh?->nama, $pendaftaran->dikirim_pada,
                $pendaftaran->dikecualikan_pada, $pendaftaran->alasan_pengecualian, $pendaftaran->persen_potongan,
                $pendaftaran->nominal_potongan, $pendaftaran->total_biaya_penerimaan, $pendaftaran->jatuh_tempo_penerimaan,
                $pendaftaran->keadaanBiayaPendaftaran(),
                ...$isian,
            ];
            $utama[array_key_last($utama)] = array_map(fn (mixed $nilai): mixed => BukuDataLengkap::nilai($nilai), $utama[array_key_last($utama)]);

            foreach ($pendaftaran->dokumen as $satu) {
                /** @var DokumenPendaftaran $satu */
                $dokumen[] = [$pendaftaran->nomor, $pendaftaran->nama_lengkap, $satu->jenisDokumen?->nama, $satu->status, $satu->nama_berkas_asli, $satu->catatan, $satu->diperiksaOleh?->nama, $satu->diperiksa_pada];
            }

            foreach ($pendaftaran->riwayat->sortBy('created_at') as $satu) {
                /** @var RiwayatPendaftaran $satu */
                $riwayat[] = [$pendaftaran->nomor, $pendaftaran->nama_lengkap, $satu->status_lama, $satu->status_baru, $satu->catatan, $satu->oleh?->nama, $satu->created_at];
            }

            foreach ($pendaftaran->tagihan as $satu) {
                /** @var Tagihan $satu */
                $tagihan[] = [$pendaftaran->nomor, $pendaftaran->nama_lengkap, $satu->nama, $satu->nominal, $satu->terbayar, $satu->jatuh_tempo, $satu->status];
            }
        }

        $normal = fn (array $baris): array => array_map(fn (array $isi): array => array_map(fn (mixed $nilai): mixed => BukuDataLengkap::nilai($nilai), $isi), $baris);

        return [
            ['nama' => 'Pendaftaran', 'judul' => $judul, 'baris' => $utama, 'kolomTeks' => [0, 6]],
            ['nama' => 'Dokumen', 'judul' => ['Nomor', 'Nama Anak', 'Dokumen', 'Status', 'Nama Berkas', 'Catatan', 'Diperiksa Oleh', 'Diperiksa Pada'], 'baris' => $normal($dokumen), 'kolomTeks' => [0]],
            ['nama' => 'Riwayat Status', 'judul' => ['Nomor', 'Nama Anak', 'Dari', 'Ke', 'Catatan', 'Oleh', 'Waktu'], 'baris' => $normal($riwayat), 'kolomTeks' => [0]],
            ['nama' => 'Tagihan', 'judul' => ['Nomor', 'Nama Anak', 'Tagihan', 'Nominal', 'Terbayar', 'Jatuh Tempo', 'Status'], 'baris' => $normal($tagihan), 'kolomTeks' => [0]],
        ];
    }
}
