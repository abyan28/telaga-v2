<?php

namespace App\Support\Surat;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\TemplateProcessor;
use Throwable;
use ZipArchive;

/**
 * Berkas Word surat (alur 11, arsi 6): memeriksa keamanan `.docx`, membaca penanda `${…}`, mengisinya, dan menyimpannya
 * privat. Penanda yang dipecah Word menjadi beberapa run disatukan oleh TemplateProcessor PhpWord.
 */
class BerkasWord
{
    /** Ukuran berkas terbesar, sama dengan berkas unggahan lain. */
    public const BATAS_KB = 5120;

    /** Jumlah entri zip terbanyak. */
    private const BATAS_ENTRI = 500;

    /** Jumlah ukuran isi setelah dibuka. */
    private const BATAS_TERBUKA = 40 * 1024 * 1024;

    /** Entri lebih dari 1 MB tidak boleh membengkak lebih dari 100 kali ukuran mampatnya. */
    private const BATAS_RASIO = 100;

    /** Tinggi gambar tanda tangan di Word bila penandanya tidak menyebut ukuran. */
    private const TINGGI_TTD = '2.2cm';

    /** Jenis isi dokumen Word yang memuat makro. */
    private const JENIS_MAKRO = 'macroEnabled';

    /**
     * Isi berkas unggahan yang sudah diperiksa: hanya `.docx`, sampai 5 MB, tanpa makro, dan zip yang wajar.
     */
    public function bacaUnggahan(UploadedFile $berkas, string $kolom = 'berkas'): string
    {
        if (strtolower($berkas->getClientOriginalExtension()) !== 'docx') {
            throw ValidationException::withMessages([$kolom => 'Unggah berkas Word berformat .docx. Berkas .doc dan .docm tidak diterima.']);
        }
        if ($berkas->getSize() > self::BATAS_KB * 1024) {
            throw ValidationException::withMessages([$kolom => 'Berkas Word paling besar 5 MB.']);
        }

        $isi = (string) $berkas->get();
        $this->periksa($isi, $kolom);

        return $isi;
    }

    /**
     * Memeriksa isi `.docx`: zip yang terbaca, memuat `word/document.xml`, tanpa makro, dan tidak membengkak saat dibuka.
     */
    public function periksa(string $isi, string $kolom = 'berkas'): void
    {
        $tolak = fn (string $pesan) => throw ValidationException::withMessages([$kolom => $pesan]);
        $sementara = $this->tulisSementara($isi);
        $zip = new ZipArchive;
        $dibuka = false;

        try {
            if ($zip->open($sementara, ZipArchive::RDONLY) !== true) {
                $tolak('Berkas ini bukan berkas Word .docx yang dapat dibaca.');
            }
            $dibuka = true;
            if ($zip->numFiles > self::BATAS_ENTRI) {
                $tolak('Berkas Word ini memuat terlalu banyak bagian. Simpan ulang sebagai .docx biasa.');
            }

            $terbuka = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $entri = $zip->statIndex($i);
                if ($entri === false) {
                    $tolak('Berkas Word ini rusak.');
                }
                $nama = strtolower((string) $entri['name']);
                if (str_ends_with($nama, 'vbaproject.bin') || str_ends_with($nama, 'vbadata.xml')) {
                    $tolak('Berkas Word yang memuat makro tidak diterima. Simpan ulang sebagai .docx biasa.');
                }
                $terbuka += (int) $entri['size'];
                $mampat = max(1, (int) $entri['comp_size']);
                if ($terbuka > self::BATAS_TERBUKA || ($entri['size'] > 1024 * 1024 && $entri['size'] / $mampat > self::BATAS_RASIO)) {
                    $tolak('Isi berkas Word ini terlalu besar setelah dibuka.');
                }
            }

            $jenisIsi = $zip->getFromName('[Content_Types].xml');
            if ($zip->locateName('word/document.xml') === false || $jenisIsi === false) {
                $tolak('Berkas ini bukan berkas Word .docx yang dapat dibaca.');
            }
            if (str_contains((string) $jenisIsi, self::JENIS_MAKRO)) {
                $tolak('Berkas Word yang memuat makro tidak diterima. Simpan ulang sebagai .docx biasa.');
            }
        } finally {
            if ($dibuka) {
                $zip->close();
            }
            @unlink($sementara);
        }
    }

    /**
     * Penanda yang ada di isi, kepala, dan kaki halaman berkas, tanpa pengulangan dan menurut urutan muncul.
     *
     * @return list<string>
     */
    public function penanda(string $isi): array
    {
        return $this->olah($isi, fn (TemplateProcessor $proses): array => array_values(array_unique(array_map(
            fn (string $nama): string => trim(strip_tags($nama)),
            $proses->getVariables(),
        ))), simpan: false);
    }

    /**
     * Mengisi penanda yang nilainya diberikan; penanda lain dibiarkan. Nilai kosong menjadi "-".
     * `$ttd`: null membiarkan `${ttd}`, string kosong menggantinya dengan ruang kosong untuk tanda tangan basah,
     * dan lokasi PNG menggantinya dengan gambar itu.
     *
     * @param  array<string, string|null>  $nilai
     */
    public function isi(string $isi, array $nilai, ?string $ttd = null): string
    {
        return $this->olah($isi, function (TemplateProcessor $proses) use ($nilai, $ttd): void {
            foreach ($proses->getVariables() as $nama) {
                $kunci = PenandaSurat::kunci($nama);
                if ($kunci === PenandaSurat::TTD) {
                    $this->isiTtd($proses, $nama, $ttd);
                } elseif (array_key_exists($kunci, $nilai)) {
                    $teks = trim((string) $nilai[$kunci]);
                    $proses->setValue($nama, $this->aman($teks === '' ? '-' : $teks));
                }
            }
        });
    }

    /**
     * Menyimpan isi berkas Word di disk privat dengan nama acak, lalu mengembalikan lokasinya.
     */
    public function simpan(string $isi, string $folder): string
    {
        $lokasi = 'surat/'.$folder.'/'.now()->format('Y/m').'/'.Str::random(40).'.docx';
        if (! Storage::disk('local')->put($lokasi, $isi)) {
            throw ValidationException::withMessages(['berkas' => 'Berkas Word tidak dapat disimpan. Coba lagi.']);
        }

        return $lokasi;
    }

    /**
     * Membaca berkas Word yang tersimpan.
     */
    public function baca(string $lokasi): string
    {
        $isi = Storage::disk('local')->get($lokasi);
        if ($isi === null) {
            throw ValidationException::withMessages(['berkas' => 'Berkas Word surat ini tidak ditemukan. Unggah ulang berkasnya.']);
        }

        return $isi;
    }

    /**
     * Menghapus berkas Word yang tersimpan, bila ada.
     */
    public function hapus(?string $lokasi): void
    {
        if (filled($lokasi)) {
            Storage::disk('local')->delete($lokasi);
        }
    }

    /**
     * Mengganti satu penanda tanda tangan dengan gambar atau ruang kosong.
     */
    private function isiTtd(TemplateProcessor $proses, string $nama, ?string $ttd): void
    {
        if ($ttd === null) {
            return;
        }
        if ($ttd === '') {
            // Tiga baris kosong untuk tanda tangan basah.
            $proses->setValue($nama, "\n\n");

            return;
        }
        // Penanda tanpa ukuran memakai tinggi bawaan dengan lebar mengikuti perbandingan gambar.
        $gambar = str_contains($nama, ':') ? ['path' => $ttd] : ['path' => $ttd, 'width' => '', 'height' => self::TINGGI_TTD];
        $proses->setImageValue($nama, $gambar);
    }

    /**
     * Nilai teks di-escape untuk XML, kecuali PhpWord sudah diatur meng-escape sendiri.
     */
    private function aman(string $teks): string
    {
        return Settings::isOutputEscapingEnabled() ? $teks : htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Membuka isi berkas dengan TemplateProcessor, menjalankan $kerja, lalu mengembalikan isi berkas hasilnya
     * (atau hasil $kerja bila $simpan false). Berkas sementara selalu dihapus.
     *
     * @template T
     *
     * @param  callable(TemplateProcessor): T  $kerja
     * @return ($simpan is true ? string : T)
     */
    private function olah(string $isi, callable $kerja, bool $simpan = true): mixed
    {
        $masuk = $this->tulisSementara($isi);
        $keluar = $masuk.'-hasil.docx';

        try {
            $proses = new TemplateProcessor($masuk);
            $hasil = $kerja($proses);
            if (! $simpan) {
                return $hasil;
            }
            $proses->saveAs($keluar);

            return (string) file_get_contents($keluar);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            throw ValidationException::withMessages(['berkas' => 'Berkas Word ini tidak dapat diolah. Simpan ulang sebagai .docx lalu unggah lagi.']);
        } finally {
            @unlink($masuk);
            @unlink($keluar);
        }
    }

    /**
     * Menulis isi ke berkas sementara.
     */
    private function tulisSementara(string $isi): string
    {
        $lokasi = (string) tempnam(sys_get_temp_dir(), 'surat');
        file_put_contents($lokasi, $isi);

        return $lokasi;
    }
}
