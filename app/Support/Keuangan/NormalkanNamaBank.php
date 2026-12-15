<?php

namespace App\Support\Keuangan;

use App\Models\Keuangan\Bank;
use Illuminate\Support\Facades\DB;

/**
 * Menyeragamkan teks nama bank lama ke nama baku di tabel `bank` (spec 13.1). Hanya teks `akun_kas.nama_bank` dan
 * `pembayaran.bank_asal` yang berubah, bukan nominal atau status. Yang tidak cocok dibiarkan. Aman diulang.
 */
class NormalkanNamaBank
{
    /**
     * Kunci perbandingan: huruf kecil, spasi dirapatkan, tanpa awalan "bank".
     */
    public static function kunci(string $teks): string
    {
        $teks = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $teks) ?? ''));

        return trim(preg_replace('/^bank\s+/u', '', $teks) ?? $teks);
    }

    /**
     * Peta kunci ke nama baku. Singkatan di dalam kurung ikut dikenali ("BSI" untuk "Bank Syariah Indonesia (BSI)"),
     * begitu pula nama lama setelah kata "dulu". Kunci yang menunjuk lebih dari satu nama dibuang agar tidak salah tebak.
     *
     * @return array<string, string>
     */
    public function peta(): array
    {
        $peta = [];
        $rancu = [];

        foreach (Bank::query()->pluck('nama') as $nama) {
            $kunciNama = [self::kunci($nama)];

            if (preg_match('/^(.*?)\s*\((?:dulu\s+)?([^)]+)\)$/u', $nama, $cocok) === 1) {
                $kunciNama = [self::kunci($cocok[1]), self::kunci($cocok[2]), self::kunci($nama)];
            }

            foreach (array_unique($kunciNama) as $kunci) {
                if (isset($peta[$kunci]) && $peta[$kunci] !== $nama) {
                    $rancu[$kunci] = true;
                }
                $peta[$kunci] = $nama;
            }
        }

        return array_diff_key($peta, $rancu);
    }

    /**
     * Mengganti nilai yang cocok. Mengembalikan jumlah baris yang berubah per kolom dan nilai yang tidak cocok.
     *
     * @return array{akun_kas: int, pembayaran: int, tidak_cocok: list<string>}
     */
    public function handle(): array
    {
        $peta = $this->peta();
        $hasil = ['akun_kas' => 0, 'pembayaran' => 0, 'tidak_cocok' => []];

        foreach (['akun_kas' => ['akun_kas', 'nama_bank'], 'pembayaran' => ['pembayaran', 'bank_asal']] as $kunciHasil => [$tabel, $kolom]) {
            // DISTINCT BINARY: kolasi database tidak membedakan huruf, padahal "bca" dan "BCA" harus diperiksa sendiri-sendiri.
            foreach (DB::table($tabel)->whereNotNull($kolom)->selectRaw("DISTINCT BINARY {$kolom} AS nilai")->pluck('nilai') as $nilai) {
                $baku = $peta[self::kunci($nilai)] ?? null;

                if ($baku === null) {
                    $hasil['tidak_cocok'][] = $nilai;

                    continue;
                }

                if ($baku !== $nilai) {
                    // Pembanding biner: "bca" dan "BCA" dianggap sama oleh kolasi database, jadi dicocokkan persis.
                    $hasil[$kunciHasil] += DB::table($tabel)->whereRaw("BINARY {$kolom} = ?", [$nilai])->update([$kolom => $baku]);
                }
            }
        }

        $hasil['tidak_cocok'] = array_values(array_unique($hasil['tidak_cocok']));

        return $hasil;
    }
}
