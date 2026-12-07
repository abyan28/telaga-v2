<?php

namespace App\Jobs\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Models\Rapor\Rapor;
use App\Support\Rapor\GabungPdf;
use App\Support\Rapor\IsiCetakRapor;
use App\Support\Rapor\PdfKelas;
use App\Support\Rapor\RaporPdf;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Membuat PDF rapor satu kelas pada satu semester (arsi 6, PDF rapor; spec 7.5): versi terbaru rapor setiap murid,
 * berurut nama, digabung menjadi satu berkas yang disimpan sementara.
 */
class BuatPdfRaporKelas implements ShouldQueue
{
    use Queueable;

    /** Batas waktu pekerjaan dalam detik; `retry_after` antrean harus lebih besar (config/queue.php). */
    public int $timeout = 600;

    /** Tidak dicoba ulang otomatis: pengguna menekan tombol buat lagi. */
    public int $tries = 1;

    public function __construct(public int $kelasId, public int $semesterId, public string $token, public JenisRapor $jenis = JenisRapor::Utama)
    {
        $this->onQueue('cetak');
    }

    /**
     * Merender dan menggabungkan rapor, lalu mencatat berkasnya siap.
     */
    public function handle(IsiCetakRapor $isiCetak, PdfKelas $pdfKelas): void
    {
        $daftar = Rapor::query()->jenis($this->jenis)->versiTerbaru()->with('murid')
            ->where('kelas_id', $this->kelasId)->where('semester_id', $this->semesterId)->get()
            ->sortBy(fn (Rapor $rapor): string => $rapor->murid->nama_lengkap)->values();

        $gabung = new GabungPdf;
        $pratinjau = 0;

        foreach ($daftar as $nomor => $rapor) {
            $gabung->tambah((string) RaporPdf::buat($isiCetak->untuk($rapor))->output());
            $pratinjau += $rapor->status === StatusRapor::Terbit ? 0 : 1;
            $pdfKelas->maju(PdfKelas::kunci($this->kelasId, $this->semesterId, $this->jenis), $this->token, $nomor + 1);
        }

        $berkas = PdfKelas::FOLDER.'/'.Str::random(40).'.pdf';
        Storage::disk('local')->put($berkas, $gabung->hasil());

        if (! $pdfKelas->selesai($this->kelasId, $this->semesterId, $this->token, $berkas, $daftar->count(), $pratinjau, $this->jenis)) {
            Storage::disk('local')->delete($berkas);
        }
    }

    /**
     * Mencatat kegagalan agar halaman tidak terus menampilkan "sedang dibuat".
     */
    public function failed(?Throwable $galat): void
    {
        app(PdfKelas::class)->gagal($this->kelasId, $this->semesterId, $this->token, $this->jenis);
    }
}
