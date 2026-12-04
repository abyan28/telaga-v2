<?php

namespace App\Support\Beranda;

use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\VerifikasiPembayaran;
use App\Filament\Resources\Keuangan\Pembayaran\PembayaranResource;
use App\Filament\Resources\Keuangan\SetoranTabungan\SetoranTabunganResource;
use App\Filament\Resources\Keuangan\TutupBuku\TutupBukuResource;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\TutupBukuBulanan;

/**
 * Beranda Bendahara (ui 7): bukti transfer yang menunggu verifikasi, setoran tabungan yang belum diposting, dan
 * keadaan tutup buku bulan lalu.
 */
class BerandaBendahara implements PenyediaBeranda
{
    public function __construct(private TutupBukuBulanan $tutupBuku) {}

    /**
     * Beranda ini untuk peran Bendahara.
     */
    public function peran(): PeranBawaan
    {
        return PeranBawaan::Bendahara;
    }

    /**
     * Tiga butir untuk Bendahara. Butir yang izinnya tidak dipegang akun disembunyikan.
     */
    public function bagian(Akun $akun): ?BagianBeranda
    {
        $butir = array_values(array_filter([
            $akun->can('pembayaran.verifikasi') ? $this->buktiMenunggu() : null,
            $akun->can('tabungan.posting') ? $this->setoranBelumDiposting() : null,
            $akun->can('kas.tutup_buku') ? $this->keadaanTutupBuku() : null,
        ]));

        return $butir === [] ? null : new BagianBeranda('Bendahara', $butir);
    }

    /**
     * Jumlah bukti transfer yang menunggu. Butir langsung membuka panel periksa bukti yang paling lama menunggu.
     */
    private function buktiMenunggu(): ButirBeranda
    {
        $menunggu = Pembayaran::query()->where('status', StatusPembayaran::MenungguVerifikasi);
        $jumlah = (clone $menunggu)->count();
        // Paling lama menunggu = paling awal diunggah, bukan tanggal transfer yang diisi wali.
        $terlama = (clone $menunggu)->orderBy('created_at')->orderBy('id')->first();

        return new ButirBeranda(
            'Bukti transfer menunggu verifikasi',
            $jumlah,
            $terlama === null
                ? PembayaranResource::getUrl(parameters: ['tab' => StatusPembayaran::MenungguVerifikasi->value])
                : VerifikasiPembayaran::getUrl(['record' => $terlama]),
            $terlama === null
                ? 'Belum ada bukti transfer dari wali.'
                : 'Buka untuk memeriksa bukti yang paling lama menunggu.',
        );
    }

    /**
     * Jumlah setoran tabungan yang masih Dicatat, dengan tautan ke daftar yang sudah tersaring.
     */
    private function setoranBelumDiposting(): ButirBeranda
    {
        return new ButirBeranda(
            'Setoran tabungan belum diposting',
            SetoranTabungan::query()->where('status', StatusSetoran::Dicatat)->count(),
            SetoranTabunganResource::getUrl(parameters: ['tab' => StatusSetoran::Dicatat->value]),
            'Setoran yang sudah dicatat dan menunggu diposting ke saldo tabungan.',
        );
    }

    /**
     * Keadaan tutup buku: bulan yang sudah berakhir tetapi belum ditutup, atau bulan terakhir yang sudah ditutup.
     */
    private function keadaanTutupBuku(): ButirBeranda
    {
        $menunggu = $this->tutupBuku->bulanDapatDitutup();
        $terakhir = $this->tutupBuku->terakhirDitutup();

        $keterangan = match (true) {
            $menunggu !== null => 'Buku '.$menunggu->translatedFormat('F Y').' belum ditutup.',
            $terakhir !== null => 'Buku '.$terakhir->translatedFormat('F Y').' sudah ditutup.',
            default => 'Belum ada bulan yang dapat ditutup.',
        };

        return new ButirBeranda('Tutup buku bulanan', null, TutupBukuResource::getUrl(), $keterangan);
    }
}
