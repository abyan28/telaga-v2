<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Models\Sistem\Peran;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Pengaturan;
use App\Support\Surat\PenandaTangan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Mengunggah atau menghapus gambar tanda tangan Kepala RA dan stempel sekolah (alur 11): oleh Operator (`surat.kelola`)
 * atau Kepala RA. Berkas PNG disimpan privat, dan gambar tanda tangan dicatat sebagai milik penanda tangan saat diunggah.
 */
class SimpanGambarSurat
{
    public const TANDA_TANGAN = 'tanda_tangan';

    public const STEMPEL = 'stempel';

    public function __construct(private SimpanBerkas $simpan, private CatatLog $catat, private Pengaturan $pengaturan, private PenandaTangan $penanda) {}

    /**
     * Apakah akun boleh mengurus kedua gambar ini.
     */
    public static function boleh(Akun $akun): bool
    {
        return $akun->can('surat.kelola') || $akun->peran->contains(fn (Peran $peran): bool => $peran->kode === PeranBawaan::KepalaRa);
    }

    /**
     * Mengganti gambar `$jenis` dengan `$berkas`, atau menghapusnya jika `$berkas` kosong.
     */
    public function handle(Akun $pelaku, string $jenis, ?UploadedFile $berkas): void
    {
        if (! self::boleh($pelaku)) {
            throw new AuthorizationException('Hanya Operator atau Kepala RA yang mengurus tanda tangan dan stempel.');
        }

        [$kunci, $jenisBerkas] = match ($jenis) {
            self::TANDA_TANGAN => [KunciPengaturan::GambarTandaTangan, JenisBerkas::TandaTangan],
            self::STEMPEL => [KunciPengaturan::GambarStempel, JenisBerkas::Stempel],
            default => throw ValidationException::withMessages(['jenis' => 'Jenis gambar tidak dikenal.']),
        };

        $nilai = $this->pengaturan->tersimpan($kunci);
        $lama = is_array($nilai) ? ($nilai['lokasi'] ?? null) : (is_string($nilai) && $nilai !== '' ? $nilai : null);
        $nama = mb_strtolower($kunci->label());

        if ($berkas === null) {
            if ($lama === null) {
                return;
            }

            BarisPengaturan::query()->where('kunci', $kunci->value)->delete();
            $this->pengaturan->lupakan();
            Storage::disk('local')->delete($lama);
            $this->catat->handle(AksiLog::GambarSuratSimpan, "menghapus {$nama}", pelaku: $pelaku);

            return;
        }

        $pemilik = $this->penanda->sekarang()['id'] ?? null;

        if ($jenis === self::TANDA_TANGAN && $pemilik === null) {
            throw ValidationException::withMessages(['berkas' => 'Pilih dulu akun Kepala RA penanda tangan di Pengaturan.']);
        }

        $this->simpan->handle($berkas, $jenisBerkas, function (BerkasTersimpan $tersimpan) use ($kunci, $jenis, $pemilik, $nama, $pelaku): void {
            $isi = $jenis === self::TANDA_TANGAN ? ['lokasi' => $tersimpan->lokasi, 'akun_id' => $pemilik] : $tersimpan->lokasi;
            $baris = BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $isi]);
            $this->catat->handle(AksiLog::GambarSuratSimpan, "mengganti {$nama}", $baris, pelaku: $pelaku);
        }, $lama);

        $this->pengaturan->lupakan();
    }
}
