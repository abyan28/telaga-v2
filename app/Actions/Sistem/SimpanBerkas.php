<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\JenisBerkas;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Berkas\OrientasiExif;
use Closure;
use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;
use Throwable;

/**
 * Satu-satunya jalan menyimpan berkas unggahan (arsi 5): jenis diperiksa dari isinya, gambar diputar tegak, dikecilkan,
 * dan disimpan ulang tanpa data tambahan (termasuk lokasi GPS), lalu diberi nama acak. PDF disimpan apa adanya.
 * Berkas dan baris database dijaga selaras: berkas baru dihapus jika baris gagal disimpan, dan berkas lama
 * baru dihapus setelah baris baru pasti tersimpan.
 */
class SimpanBerkas
{
    /** Batas piksel gambar yang diolah, agar memori server aman. */
    private const BATAS_PIKSEL = 40_000_000;

    /**
     * Menyimpan berkas, lalu menjalankan $simpanBaris di dalam transaksi untuk mencatat lokasinya.
     *
     * @template TNilai
     *
     * @param  Closure(BerkasTersimpan): TNilai  $simpanBaris  menyimpan baris database yang merujuk berkas baru
     * @param  string|null  $berkasLama  lokasi berkas yang digantikan (disk yang sama), dihapus setelah transaksi berhasil
     * @return TNilai
     *
     * @throws ValidationException jika ukuran atau jenis isi berkas tidak sesuai profil jenisnya
     */
    public function handle(UploadedFile $berkas, JenisBerkas $jenis, Closure $simpanBaris, ?string $berkasLama = null): mixed
    {
        $tersimpan = $this->tulis($berkas, $jenis);
        $disk = Storage::disk($tersimpan->disk);

        try {
            return DB::transaction(function () use ($simpanBaris, $tersimpan, $disk, $berkasLama, $jenis) {
                // Jika transaksi ini atau transaksi yang membungkusnya dibatalkan, berkas baru tidak boleh tertinggal.
                DB::afterRollBack(fn () => $disk->delete($tersimpan->lokasi));

                $hasil = $simpanBaris($tersimpan);

                if ($berkasLama !== null && $berkasLama !== $tersimpan->lokasi) {
                    DB::afterCommit(fn () => Storage::disk($jenis->disk())->delete($berkasLama));
                }

                return $hasil;
            });
        } catch (Throwable $e) {
            $disk->delete($tersimpan->lokasi);

            throw $e;
        }
    }

    /**
     * Memeriksa, mengolah, dan menulis berkas ke disk dengan nama acak.
     */
    private function tulis(UploadedFile $berkas, JenisBerkas $jenis): BerkasTersimpan
    {
        $isi = $berkas->get();
        $this->periksaUkuran($berkas, $isi, $jenis);

        $jenisIsi = (new finfo(FILEINFO_MIME_TYPE))->buffer($isi) ?: '';
        $namaAsli = $this->bersihkanNama($berkas->getClientOriginalName());

        if ($jenisIsi === 'application/pdf' && $jenis->menerimaPdf() && str_starts_with($isi, '%PDF')) {
            $hasil = $isi;
            $ekstensi = 'pdf';
        } elseif (in_array($jenisIsi, $jenis->gambarDiterima(), true)) {
            [$hasil, $jenisIsi, $ekstensi] = $this->olahGambar($isi, $jenisIsi, $jenis);
        } else {
            throw ValidationException::withMessages([
                'berkas' => "{$jenis->label()} harus berformat {$jenis->formatDiterima()}.",
            ]);
        }

        $lokasi = $jenis->folder().'/'.now()->format('Y/m').'/'.Str::random(40).'.'.$ekstensi;
        $disk = Storage::disk($jenis->disk());

        if (! $disk->put($lokasi, $hasil)) {
            throw ValidationException::withMessages(['berkas' => 'Berkas tidak dapat disimpan. Coba lagi.']);
        }

        return new BerkasTersimpan($jenis, $jenis->disk(), $lokasi, $namaAsli, strlen($hasil), $jenisIsi);
    }

    /**
     * Menolak berkas kosong atau melebihi batas ukuran jenisnya.
     */
    private function periksaUkuran(UploadedFile $berkas, string $isi, JenisBerkas $jenis): void
    {
        if ($isi === '') {
            throw ValidationException::withMessages(['berkas' => 'Berkas kosong.']);
        }

        if (strlen($isi) > $jenis->batasKb() * 1024) {
            $batas = $jenis->batasKb() / 1024;

            throw ValidationException::withMessages([
                'berkas' => "{$jenis->label()} tidak boleh lebih dari {$batas} MB.",
            ]);
        }
    }

    /**
     * Memutar gambar tegak, mengecilkannya, dan menyimpan ulang sebagai JPG (atau PNG untuk karya anak dan logo),
     * yang sekaligus membuang semua data tambahan.
     *
     * @return array{0: string, 1: string, 2: string} isi baru, jenis isi, ekstensi
     */
    private function olahGambar(string $isi, string $jenisIsi, JenisBerkas $jenis): array
    {
        $ukuran = @getimagesizefromstring($isi);

        if ($ukuran === false || $ukuran[0] < 1 || $ukuran[1] < 1) {
            throw ValidationException::withMessages(['berkas' => "{$jenis->label()} bukan gambar yang sah."]);
        }

        if ($ukuran[0] * $ukuran[1] > self::BATAS_PIKSEL) {
            throw ValidationException::withMessages(['berkas' => 'Gambar terlalu besar untuk diolah. Kecilkan dulu resolusinya.']);
        }

        $orientasi = $jenisIsi === 'image/jpeg' ? OrientasiExif::dari($isi) : 1;

        try {
            // Orientasi diputar sendiri di bawah, jadi putar otomatis milik pustaka dimatikan agar tidak berputar dua kali.
            $gambar = (new ImageManager(new Driver, autoOrientation: false))->read($isi);
        } catch (Throwable) {
            throw ValidationException::withMessages(['berkas' => "{$jenis->label()} bukan gambar yang sah."]);
        }

        $gambar = $this->tegakkan($gambar, $orientasi)->scaleDown($jenis->sisiTerpanjang(), $jenis->sisiTerpanjang());

        if ($jenis->pertahankanPng() && $jenisIsi === 'image/png') {
            return [(string) $gambar->toPng(), 'image/png', 'png'];
        }

        return [(string) $gambar->toJpeg($jenis->mutu()), 'image/jpeg', 'jpg'];
    }

    /**
     * Memutar atau membalik gambar sesuai tanda orientasi EXIF (1 sampai 8).
     */
    private function tegakkan(ImageInterface $gambar, int $orientasi): ImageInterface
    {
        return match ($orientasi) {
            2 => $gambar->flip(),
            3 => $gambar->rotate(180),
            4 => $gambar->flop(),
            5 => $gambar->flip()->rotate(90),
            6 => $gambar->rotate(-90),
            7 => $gambar->flip()->rotate(-90),
            8 => $gambar->rotate(90),
            default => $gambar,
        };
    }

    /**
     * Nama asli tanpa jalur direktori dan karakter kendali, dipotong 150 karakter.
     */
    private function bersihkanNama(string $nama): string
    {
        $nama = basename(str_replace('\\', '/', $nama));
        $nama = preg_replace('/[\x00-\x1F\x7F]/u', '', $nama) ?? '';
        $nama = trim($nama);

        return $nama === '' ? 'berkas' : Str::limit($nama, 150, '');
    }
}
