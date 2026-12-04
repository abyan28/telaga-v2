<?php

namespace App\Http\Controllers\Keuangan;

use App\Http\Controllers\Controller;
use App\Models\Keuangan\Pembayaran;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kuitansi PDF satu pembayaran (alur 6, Kuitansi; arsi 6, PDF lain): A5 mendatar, huruf Arimo. Izin diperiksa lewat
 * middleware `can:kuitansi,pembayaran` (PembayaranPolicy::kuitansi).
 */
class UnduhKuitansi extends Controller
{
    /**
     * Menampilkan PDF di peramban, atau mengunduhnya jika `?unduh=1`.
     */
    public function __invoke(Request $request, Pembayaran $pembayaran): Response
    {
        $pdf = self::buat($pembayaran);
        $nama = 'kuitansi-'.$pembayaran->nomor_kuitansi.'.pdf';

        return $request->boolean('unduh') ? $pdf->download($nama) : $pdf->stream($nama);
    }

    /**
     * Menyusun PDF kuitansi dari tampilan `cetak.kuitansi`.
     */
    public static function buat(Pembayaran $pembayaran): \Barryvdh\DomPDF\PDF
    {
        // Cache huruf dompdf ditulis ke storage/fonts, yang belum tentu ada di pemasangan baru.
        File::ensureDirectoryExists(storage_path('fonts'));

        return Pdf::loadView('cetak.kuitansi', self::data($pembayaran))
            ->setPaper('a5', 'landscape')
            // Hanya huruf yang dipakai yang disertakan, agar PDF tetap kecil untuk diunduh wali dari ponsel.
            ->setOption('isFontSubsettingEnabled', true);
    }

    /**
     * Data tampilan kuitansi: pembayaran beserta tagihan, akun kas, dan pengesahnya.
     *
     * @return array<string, mixed>
     */
    public static function data(Pembayaran $pembayaran): array
    {
        $pembayaran->loadMissing(['tagihan.murid', 'tagihan.pendaftaran', 'akunKas', 'diverifikasiOleh', 'dicatatOleh']);

        return ['pembayaran' => $pembayaran];
    }
}
