<?php

namespace Database\Seeders;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Data contoh: satu pembayaran tunai yang langsung Sah untuk murid tanpa wali contoh, dan satu bukti transfer dari
 * akun `wali` yang Menunggu verifikasi. Dijalankan lewat action agar kuitansi, log, dan notifikasi ikut terbentuk.
 */
class PembayaranContohSeeder extends Seeder
{
    /**
     * Membuat pembayaran contoh jika belum ada pembayaran dan data yang dibutuhkan sudah ada.
     */
    public function run(): void
    {
        $bendahara = Akun::query()->where('username', 'bendahara')->first();
        $wali = Akun::query()->where('username', 'wali')->first();
        $bank = AkunKas::query()->tujuanWali()->first();

        if (Pembayaran::query()->exists() || $bendahara === null || $wali === null || $bank === null) {
            return;
        }

        $idAnak = $wali->anak()->pluck('murid.id')->all();
        $belumLunas = fn () => Tagihan::query()->where('status', StatusTagihan::BelumDibayar)->orderBy('id');

        $tunai = $belumLunas()->whereNotIn('murid_id', $idAnak)->first();

        if ($tunai !== null) {
            app(CatatPembayaran::class)->handle($bendahara, [
                'tagihan' => [$tunai->id],
                'jumlah' => $tunai->sisa(),
                'metode' => 'tunai',
                'tanggal_bayar' => today()->toDateString(),
                'keterangan' => 'Contoh pembayaran tunai di sekolah.',
            ]);
        }

        $transfer = $belumLunas()->whereIn('murid_id', $idAnak)->first();

        if ($transfer !== null) {
            app(UnggahBuktiPembayaran::class)->handle($wali, [
                'tagihan' => [$transfer->id],
                'jumlah' => $transfer->sisa(),
                'tanggal_bayar' => today()->toDateString(),
                'bank_asal' => 'Bank Contoh Wali',
                'akun_kas_id' => $bank->id,
            ], $this->buktiContoh());
        }
    }

    /**
     * Gambar JPG polos sebagai bukti transfer contoh, dibuat dengan GD.
     */
    private function buktiContoh(): UploadedFile
    {
        $gd = imagecreatetruecolor(600, 800);
        imagefill($gd, 0, 0, (int) imagecolorallocate($gd, 245, 245, 245));
        imagefilledrectangle($gd, 40, 40, 560, 140, (int) imagecolorallocate($gd, 30, 64, 175));
        imagestring($gd, 5, 60, 80, 'BUKTI TRANSFER CONTOH', (int) imagecolorallocate($gd, 255, 255, 255));
        $jalur = (string) tempnam(sys_get_temp_dir(), 'bukti');
        imagejpeg($gd, $jalur, 85);

        return new UploadedFile($jalur, 'bukti-contoh.jpg', 'image/jpeg', null, true);
    }
}
