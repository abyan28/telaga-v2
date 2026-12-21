<?php

namespace App\Support\Beranda;

use App\Actions\Keuangan\BuatSppBulanan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\VerifikasiPembayaran;
use App\Filament\Resources\Keuangan\Pembayaran\PembayaranResource;
use App\Filament\Resources\Keuangan\Penagihan\PenagihanResource;
use App\Filament\Resources\Keuangan\SetoranTabungan\SetoranTabunganResource;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;

/**
 * Beranda Bendahara (ui 7): bukti transfer yang menunggu verifikasi, setoran tabungan yang belum diposting,
 * dan murid yang belum ditagih SPP bulan ini.
 */
class BerandaBendahara implements PenyediaBeranda
{
    public function __construct(private BuatSppBulanan $spp) {}

    /**
     * Beranda ini untuk peran Bendahara.
     */
    public function peran(): PeranBawaan
    {
        return PeranBawaan::Bendahara;
    }

    /**
     * Butir untuk Bendahara. Butir yang izinnya tidak dipegang akun disembunyikan.
     */
    public function bagian(Akun $akun): ?BagianBeranda
    {
        $butir = array_values(array_filter([
            $akun->can('pembayaran.verifikasi') ? $this->buktiMenunggu() : null,
            $akun->can('tabungan.posting') ? $this->setoranBelumDiposting() : null,
            $akun->can('tagihan.kelola') ? $this->sppBelumDitagih() : null,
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
            'Setoran tabungan belum diterima',
            SetoranTabungan::query()->where('status', StatusSetoran::Dicatat)->count(),
            SetoranTabunganResource::getUrl(parameters: ['tab' => StatusSetoran::Dicatat->value]),
            'Setoran yang sudah dicatat dan menunggu diterima ke saldo tabungan.',
        );
    }

    /**
     * SPP bulan berjalan yang belum ditagih ke sebagian murid wajib (Task 14.10, catatan 175): jumlah dan nama murid,
     * dan saat diklik membuka jendela Buat SPP dengan bulan itu terpilih. Bila semua sudah ditagih, butir menunjukkan
     * "Lengkap". Dihitung setelah tanggal pembuatan SPP di Pengaturan lewat (sebelum itu bulan lalu). Satu kali baca
     * daftar murid, tanpa kueri per murid.
     */
    private function sppBelumDitagih(): ?ButirBeranda
    {
        $bulan = $this->spp->bulanDiperiksa();
        $ringkasan = $this->spp->ringkasan($bulan);

        if ($ringkasan['nominal'] === null) {
            return null;
        }

        $nama = $ringkasan['murid']->pluck('nama');

        if ($nama->isEmpty()) {
            return new ButirBeranda($ringkasan['nama'], null, null, 'Semua murid wajib SPP sudah ditagih.', 'Lengkap');
        }

        $sebut = $nama->take(3)->all();
        $sisa = $nama->count() - count($sebut);
        $daftar = $sisa > 0
            ? implode(', ', $sebut)." dan {$sisa} lainnya."
            : (count($sebut) > 1 ? implode(', ', array_slice($sebut, 0, -1)).' dan '.end($sebut).'.' : $sebut[0].'.');

        return new ButirBeranda(
            "{$ringkasan['nama']} belum ditagih",
            null,
            PenagihanResource::getUrl(parameters: ['action' => 'buatSpp', 'actionArguments' => ['bulan' => $bulan->format('Y-m')]]),
            $daftar,
            $nama->count().' murid',
            peringatan: true,
        );
    }
}
