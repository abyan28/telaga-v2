<?php

namespace App\Jobs\Rapor;

use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Support\Rapor\BerkasBukuInduk;
use App\Support\Rapor\GabungPdf;
use App\Support\Rapor\SusunBukuInduk;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Membuat buku induk secara bertahap (spec 7.9): setiap pekerjaan menyusun beberapa anak menjadi satu berkas bagian,
 * lalu mengantrekan pekerjaan berikutnya. Pekerjaan terakhir menggabungkan semua bagian. Dengan begitu tidak ada
 * pekerjaan yang melewati batas waktu, dan kemajuannya dapat ditampilkan.
 */
class BuatBukuInduk implements ShouldQueue
{
    use Queueable;

    /** Jumlah anak per pekerjaan. */
    public const ANAK_PER_BAGIAN = 10;

    /** Batas waktu pekerjaan dalam detik; `retry_after` antrean harus lebih besar (config/queue.php). */
    public int $timeout = 600;

    /** Tidak dicoba ulang otomatis: pengguna menekan tombol buat lagi. */
    public int $tries = 1;

    public function __construct(public int $tahunAjaranId, public string $token, public int $mulai = 0)
    {
        $this->onQueue('cetak');
    }

    /**
     * Menyusun satu bagian, lalu meneruskan atau menggabungkan.
     */
    public function handle(SusunBukuInduk $susun, BerkasBukuInduk $berkas): void
    {
        $kunci = (string) $this->tahunAjaranId;
        $keadaan = $berkas->baca($kunci);

        // Permintaan yang sudah diganti atau kedaluwarsa tidak diteruskan.
        if ($keadaan === null || $keadaan['token'] !== $this->token) {
            Storage::disk('local')->deleteDirectory($this->folderKerja());

            return;
        }

        $tahun = TahunAjaran::query()->findOrFail($this->tahunAjaranId);
        /** @var list<int> $semua */
        $semua = $keadaan['tambahan']['murid'];
        $bolakBalik = (bool) $keadaan['tambahan']['bolak_balik'];
        $bagian = new GabungPdf;

        foreach (array_slice($semua, $this->mulai, self::ANAK_PER_BAGIAN, true) as $indeks => $muridId) {
            $murid = Murid::query()->find($muridId);

            if ($murid !== null) {
                $sebelum = $bagian->jumlahHalaman();

                foreach ($susun->dokumen($murid, $tahun, $indeks + 1) as $dokumen) {
                    $bagian->tambah($dokumen);
                }

                // Cetak bolak-balik: anak berikutnya harus mulai di halaman depan.
                if ($bolakBalik && ($bagian->jumlahHalaman() - $sebelum) % 2 === 1) {
                    $bagian->tambahHalamanKosong();
                }
            }

            $berkas->maju($kunci, $this->token, $indeks + 1);
        }

        if ($bagian->jumlahHalaman() > 0) {
            Storage::disk('local')->put(sprintf('%s/%05d.pdf', $this->folderKerja(), $this->mulai), $bagian->hasil());
        }

        $berikutnya = $this->mulai + self::ANAK_PER_BAGIAN;

        if ($berikutnya < count($semua)) {
            self::dispatch($this->tahunAjaranId, $this->token, $berikutnya);

            return;
        }

        $this->gabungkan($berkas, $kunci);
    }

    /**
     * Mencatat kegagalan dan membuang berkas kerja.
     */
    public function failed(?Throwable $galat): void
    {
        app(BerkasBukuInduk::class)->batal((string) $this->tahunAjaranId, $this->token);
        Storage::disk('local')->deleteDirectory($this->folderKerja());
    }

    /**
     * Menggabungkan semua bagian menjadi satu berkas yang ditulis langsung ke disk.
     */
    private function gabungkan(BerkasBukuInduk $berkas, string $kunci): void
    {
        $disk = Storage::disk('local');
        $hasil = BerkasBukuInduk::FOLDER.'/'.Str::random(40).'.pdf';
        $disk->makeDirectory(BerkasBukuInduk::FOLDER);

        $gabung = new GabungPdf($disk->path($hasil));

        foreach (collect($disk->files($this->folderKerja()))->sort()->values() as $bagian) {
            $gabung->tambahBerkas($disk->path($bagian));
        }

        $halaman = $gabung->jumlahHalaman();
        $gabung->simpan();
        // Berkas bagian masih dipegang pembaca PDF; di Windows harus dilepas sebelum dapat dihapus.
        unset($gabung);
        gc_collect_cycles();
        $disk->deleteDirectory($this->folderKerja());

        if (! $berkas->rampung($kunci, $this->token, $hasil, ['halaman' => $halaman])) {
            $disk->delete($hasil);
        }
    }

    /**
     * Folder berkas bagian milik permintaan ini.
     */
    private function folderKerja(): string
    {
        return BerkasBukuInduk::FOLDER.'/kerja-'.$this->token;
    }
}
