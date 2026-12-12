<?php

namespace App\Actions\Keuangan;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\SifatTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Impor\PembacaExcel;
use App\Support\Impor\PilihanMuridImpor;
use App\Support\Keuangan\BukuKas;
use App\Support\Rupiah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Throwable;

/**
 * Memeriksa baris impor tunggakan lama tanpa menyimpan (alur 6, Saldo awal saat sistem mulai dipakai; spec 3.8).
 * Setiap baris menghasilkan isian tagihan siap simpan, kesalahan (memblokir), dan peringatan (tidak memblokir).
 * Pesan diawali "Baris N: ".
 */
class PeriksaImporTunggakan
{
    /** Nominal terbesar satu tagihan. */
    private const MAKS_NOMINAL = 999_999_999;

    public function __construct(private BukuKas $buku) {}

    /**
     * Memeriksa semua baris keluaran PembacaTunggakan.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris
     * @return array{baris: list<array{nomor: int, murid: string, rincian: string, isian: array<string, mixed>|null, kesalahan: list<string>, peringatan: list<string>}>, jumlah_kesalahan: int}
     */
    public function handle(Akun $pelaku, array $baris): array
    {
        Gate::forUser($pelaku)->authorize('tagihan.impor_saldo_awal');

        $mulai = $this->buku->tanggalMulai()?->copy()->startOfMonth();
        $jenis = JenisTagihan::query()->get()->keyBy(fn (JenisTagihan $j): string => mb_strtolower($j->nama));
        $terlihat = [];
        $hasil = [];
        $jumlah = 0;

        foreach ($baris as $satu) {
            $periksa = $this->periksaBaris($satu['nomor'], $satu['nilai'], $mulai, $jenis, $terlihat);
            $jumlah += count($periksa['kesalahan']);
            $hasil[] = $periksa;
        }

        return ['baris' => $hasil, 'jumlah_kesalahan' => $jumlah];
    }

    /**
     * Memeriksa satu baris. `$terlihat` mencatat kunci tagihan di baris sebelumnya agar baris ganda tertangkap.
     *
     * @param  array<string, string|null>  $nilai
     * @param  Collection<string, JenisTagihan>  $semuaJenis
     * @param  array<string, int>  $terlihat
     * @return array{nomor: int, murid: string, rincian: string, isian: array<string, mixed>|null, kesalahan: list<string>, peringatan: list<string>}
     */
    private function periksaBaris(int $nomor, array $nilai, ?Carbon $mulai, Collection $semuaJenis, array &$terlihat): array
    {
        $kesalahan = [];
        $peringatan = [];

        $murid = PilihanMuridImpor::cari($nilai['murid'] ?? null);

        if (is_string($murid)) {
            $kesalahan[] = $murid;
            $murid = null;
        } elseif ($murid->status !== StatusMurid::Aktif) {
            $peringatan[] = "{$murid->nama_lengkap} berstatus {$murid->status->label()}. Tagihannya tetap diimpor.";
        }

        $namaJenis = trim((string) ($nilai['jenis'] ?? ''));
        $jenis = $namaJenis === '' ? null : $semuaJenis->get(mb_strtolower($namaJenis));

        if ($namaJenis === '') {
            $kesalahan[] = 'Jenis Tagihan wajib diisi.';
        } elseif ($jenis === null) {
            $kesalahan[] = "Jenis tagihan \"{$namaJenis}\" tidak dikenal. Pilih dari daftar.";
        }

        $sisa = PembacaExcel::rupiah($nilai['sisa'] ?? null);

        if (($nilai['sisa'] ?? null) === null) {
            $kesalahan[] = 'Sisa Tagihan wajib diisi.';
        } elseif ($sisa === null || $sisa < 1 || $sisa > self::MAKS_NOMINAL) {
            $kesalahan[] = 'Sisa Tagihan harus angka bulat Rp1 sampai Rp'.number_format(self::MAKS_NOMINAL, 0, ',', '.').'.';
            $sisa = null;
        }

        $nama = trim((string) ($nilai['nama'] ?? ''));
        $keterangan = trim((string) ($nilai['keterangan'] ?? ''));

        if (mb_strlen($nama) > 150) {
            $kesalahan[] = 'Nama Tagihan paling banyak 150 huruf.';
        }

        if (mb_strlen($keterangan) > 255) {
            $kesalahan[] = 'Keterangan paling banyak 255 huruf.';
        }

        $isian = null;

        if ($jenis !== null) {
            [$bulan, $jatuhTempo, $nama] = $jenis->sifat === SifatTagihan::Bulanan
                ? $this->periksaBulanan($jenis, $nilai, $nama, $mulai, $kesalahan, $peringatan)
                : $this->periksaSekali($jenis, $nilai, $nama, $kesalahan, $peringatan);

            if ($murid !== null && $nama !== null && $jatuhTempo !== null) {
                $kunci = $bulan !== null ? "{$murid->id}|{$jenis->id}|{$bulan->toDateString()}" : "{$murid->id}|{$jenis->id}|".mb_strtolower($nama);

                if (isset($terlihat[$kunci])) {
                    $kesalahan[] = "{$nama} untuk {$murid->nama_lengkap} sama dengan baris {$terlihat[$kunci]}.";
                } else {
                    $terlihat[$kunci] = $nomor;
                }

                if ($this->sudahAda($murid, $jenis, $bulan, $nama)) {
                    $kesalahan[] = "{$nama} untuk {$murid->nama_lengkap} sudah ada di sistem.";
                }

                $isian = [
                    'murid_id' => $murid->id,
                    'jenis_tagihan_id' => $jenis->id,
                    'nama' => $nama,
                    'bulan' => $bulan?->toDateString(),
                    'nominal' => $sisa,
                    'jatuh_tempo' => $jatuhTempo->toDateString(),
                    'keterangan' => $keterangan === '' ? null : $keterangan,
                ];
            }
        }

        return [
            'nomor' => $nomor,
            'murid' => $murid->nama_lengkap ?? (string) ($nilai['murid'] ?? '-'),
            'rincian' => trim(($isian['nama'] ?? $namaJenis).' · '.Rupiah::format($sisa).(isset($isian['jatuh_tempo']) ? ' · jatuh tempo '.Carbon::parse($isian['jatuh_tempo'])->format('d/m/Y') : '')),
            'isian' => $kesalahan === [] ? $isian : null,
            'kesalahan' => array_map(fn (string $pesan): string => "Baris {$nomor}: {$pesan}", array_values(array_unique($kesalahan))),
            'peringatan' => array_map(fn (string $pesan): string => "Baris {$nomor}: {$pesan}", $peringatan),
        ];
    }

    /**
     * Jenis bulanan: bulan wajib dan sebelum bulan tanggal mulai (SPP sejak tanggal mulai dibuat sistem), jatuh tempo
     * hari terakhir bulan itu (alur 6), nama bawaan seperti SPP otomatis.
     *
     * @param  array<string, string|null>  $nilai
     * @param  list<string>  $kesalahan
     * @param  list<string>  $peringatan
     * @return array{0: Carbon|null, 1: Carbon|null, 2: string|null}
     */
    private function periksaBulanan(JenisTagihan $jenis, array $nilai, string $nama, ?Carbon $mulai, array &$kesalahan, array &$peringatan): array
    {
        $bulan = $this->bacaBulan($nilai['bulan'] ?? null);

        if (($nilai['bulan'] ?? null) === null) {
            $kesalahan[] = "Bulan SPP wajib diisi untuk {$jenis->nama}, misalnya 10/2026.";

            return [null, null, null];
        }

        if ($bulan === null) {
            $kesalahan[] = "Bulan SPP \"{$nilai['bulan']}\" tidak dikenal. Tulis bulan/tahun, misalnya 10/2026.";

            return [null, null, null];
        }

        if ($mulai === null) {
            $kesalahan[] = 'Tanggal mulai pembukuan belum ada. Buat akun kas dengan saldo awal per tanggal itu lebih dulu.';
        } elseif (! $bulan->lt($mulai)) {
            $kesalahan[] = "{$jenis->nama} ".$bulan->translatedFormat('F Y').' tidak diimpor, karena sejak '.$mulai->translatedFormat('F Y').' dibuat sistem.';
        }

        if (($nilai['jatuh_tempo'] ?? null) !== null) {
            $peringatan[] = "Jatuh Tempo diabaikan. Jatuh tempo {$jenis->nama} adalah hari terakhir bulannya.";
        }

        return [$bulan, $bulan->copy()->endOfMonth()->startOfDay(), $nama !== '' ? $nama : BuatTagihan::namaBulanan($jenis, $bulan)];
    }

    /**
     * Jenis sekali: jatuh tempo wajib (alur 6, diisi saat tagihan dibuat), Bulan SPP diabaikan, nama bawaan nama jenis.
     *
     * @param  array<string, string|null>  $nilai
     * @param  list<string>  $kesalahan
     * @param  list<string>  $peringatan
     * @return array{0: null, 1: Carbon|null, 2: string}
     */
    private function periksaSekali(JenisTagihan $jenis, array $nilai, string $nama, array &$kesalahan, array &$peringatan): array
    {
        if (($nilai['bulan'] ?? null) !== null) {
            $peringatan[] = "Bulan SPP diabaikan, karena {$jenis->nama} bukan tagihan bulanan.";
        }

        $jatuhTempo = $this->bacaTanggal($nilai['jatuh_tempo'] ?? null);

        if (($nilai['jatuh_tempo'] ?? null) === null) {
            $kesalahan[] = "Jatuh Tempo wajib diisi untuk {$jenis->nama}.";
        } elseif ($jatuhTempo === null) {
            $kesalahan[] = "Jatuh Tempo \"{$nilai['jatuh_tempo']}\" bukan tanggal. Tulis hari/bulan/tahun, misalnya 31/12/2026.";
        }

        return [null, $jatuhTempo, $nama !== '' ? $nama : $jenis->nama];
    }

    /**
     * Apakah tagihan yang sama sudah ada: bulanan per murid, jenis, dan bulan (kunci unik db); sekali per murid, jenis,
     * dan nama di antara tagihan saldo awal yang tidak Dibatalkan.
     */
    private function sudahAda(Murid $murid, JenisTagihan $jenis, ?Carbon $bulan, string $nama): bool
    {
        $kueri = Tagihan::query()->where('murid_id', $murid->id)->where('jenis_tagihan_id', $jenis->id);

        return $bulan !== null
            ? $kueri->whereDate('bulan', $bulan->toDateString())->exists()
            : $kueri->where('saldo_awal', true)->where('status', '!=', StatusTagihan::Dibatalkan)->where('nama', $nama)->exists();
    }

    /**
     * Bulan dari "10/2026", "10-2026", "2026-10", atau sel tanggal (Y-m-d). Hasilnya tanggal 1 bulan itu.
     */
    private function bacaBulan(?string $teks): ?Carbon
    {
        $teks = trim((string) $teks);

        if (preg_match('/^(\d{1,2})[\/\-](\d{4})$/', $teks, $c) === 1) {
            [$bulan, $tahun] = [(int) $c[1], (int) $c[2]];
        } elseif (preg_match('/^(\d{4})-(\d{1,2})(-\d{1,2})?$/', $teks, $c) === 1) {
            [$bulan, $tahun] = [(int) $c[2], (int) $c[1]];
        } else {
            return null;
        }

        return $bulan >= 1 && $bulan <= 12 && $tahun >= 2000 ? Carbon::create($tahun, $bulan, 1)?->startOfDay() : null;
    }

    /**
     * Tanggal dari sel tanggal (Y-m-d) atau teks hari/bulan/tahun.
     */
    private function bacaTanggal(?string $teks): ?Carbon
    {
        $teks = trim((string) $teks);

        try {
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks) === 1) {
                return Carbon::createFromFormat('!Y-m-d', $teks) ?: null;
            }

            if (preg_match('/^\d{1,2}\/\d{1,2}\/\d{4}$/', $teks) === 1) {
                $tanggal = Carbon::createFromFormat('!d/m/Y', $teks);

                return $tanggal !== null && $tanggal->format('j/n/Y') === implode('/', array_map('intval', explode('/', $teks))) ? $tanggal : null;
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
