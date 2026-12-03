<?php

namespace App\Http\Controllers\Keuangan;

use App\Filament\Pages\Keuangan\PembagianAkhirTahun;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Http\Controllers\Controller;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\Tagihan;
use App\Support\Keuangan\PembagianTabungan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Tanda terima pembagian tabungan akhir tahun per kelas (alur 7, Pembagian akhir tahun): saldo, potongan beserta
 * tagihannya, uang yang diterima, dan kolom tanda tangan. Potongan yang diubah di halaman ikut lewat parameter, tetapi
 * tetap dibatasi tagihan milik anak itu.
 */
class CetakPembagianTabungan extends Controller
{
    /**
     * Menampilkan halaman siap cetak untuk saringan kelas `kelas` dan potongan `potongan[id murid]` (id tagihan dipisah
     * koma).
     */
    public function __invoke(Request $request): View
    {
        $kelas = $request->query('kelas');
        $ubahan = (array) $request->query('potongan', []);

        $murid = PembagianAkhirTahun::saringKelas(
            Murid::query()
                ->whereRaw(SaldoTabunganResource::RUMUS_SALDO.' > 0')
                ->select('murid.*')
                ->selectRaw(SaldoTabunganResource::RUMUS_SALDO.' AS saldo_tabungan')
                ->with('penempatanHariIni.kelas'),
            is_string($kelas) ? $kelas : null,
        )->orderBy('nama_lengkap')->get();

        $baris = $murid->map(function (Murid $satu) use ($ubahan): array {
            $saldo = (int) $satu->getAttribute('saldo_tabungan');
            $pilihan = isset($ubahan[$satu->id]) && is_string($ubahan[$satu->id])
                ? array_values(array_filter(array_map('intval', explode(',', $ubahan[$satu->id]))))
                : PembagianTabungan::usulanTagihan($satu);
            $potongan = PembagianTabungan::potongan($satu, $pilihan, $saldo);

            return [
                'nama' => $satu->nama_lengkap,
                'kelas' => $satu->penempatanHariIni->kelas->nama ?? $satu->status->label(),
                'saldo' => $saldo,
                'potongan' => array_sum($potongan),
                'tagihan' => Tagihan::query()->whereKey(array_keys($potongan))->orderBy('jatuh_tempo')->get()->map(fn (Tagihan $t): string => $t->label())->implode(', '),
                'diterima' => $saldo - array_sum($potongan),
            ];
        })->all();

        $judul = match (true) {
            $kelas === PembagianAkhirTahun::TIDAK_AKTIF => 'Murid yang sudah tidak aktif',
            is_numeric($kelas) => 'Kelas '.(Kelas::query()->find($kelas)->nama ?? '-'),
            default => 'Semua kelas',
        };

        return view('cetak.pembagian-tabungan', ['baris' => $baris, 'judul' => $judul]);
    }
}
