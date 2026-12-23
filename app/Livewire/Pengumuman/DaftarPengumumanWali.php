<?php

namespace App\Livewire\Pengumuman;

use App\Actions\Pengumuman\BacaPengumuman;
use App\Livewire\Sistem\DaftarNotifikasi;
use App\Livewire\Sistem\LoncengNotifikasi;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use App\Support\Pengumuman\PengumumanWali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Pengumuman di portal wali (alur 8, Task 14.27): di PC daftar di kiri dan isi di kanan, di ponsel daftar lalu
 * isi. Tab Semua, Belum Dibaca, dan Sudah Dibaca; tanda Baru dan Diperbarui. Daftar hanya memuat cuplikan, sedangkan isi
 * penuh dan lampiran diambil saat pengumuman dipilih, dan memilihnya menandai pengumuman beserta notifikasinya terbaca.
 */
class DaftarPengumumanWali extends Component
{
    /** Jumlah pengumuman yang tampil per tahap. */
    public const PER_TAHAP = 15;

    /** Tab yang tersedia: kunci dan namanya. */
    public const TAB = ['semua' => 'Semua', 'belum' => 'Belum Dibaca', 'sudah' => 'Sudah Dibaca'];

    /** Jumlah pengumuman yang sedang ditampilkan. */
    public int $batas = self::PER_TAHAP;

    /** Tab aktif. */
    #[Url(as: 'tab', except: 'semua')]
    public string $tab = 'semua';

    /** Slug pengumuman yang sedang dibuka, atau null bila hanya daftar. */
    #[Url(as: 'baca', except: null)]
    public ?string $baca = null;

    /**
     * Merapikan tab dari alamat dan menandai terbaca pengumuman yang dibuka lewat alamat (misalnya dari notifikasi).
     */
    public function mount(BacaPengumuman $tandai, PengumumanWali $pembaca): void
    {
        if (! array_key_exists($this->tab, self::TAB)) {
            $this->tab = 'semua';
        }

        if ($this->baca !== null) {
            $this->tandaiTerbaca($tandai, $pembaca, $this->baca);
        }
    }

    /**
     * Berpindah tab dan kembali ke daftar tahap pertama.
     */
    public function bukaTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TAB) ? $tab : 'semua';
        $this->batas = self::PER_TAHAP;
    }

    /**
     * Membuka satu pengumuman: isinya tampil dan pengumuman beserta notifikasinya ditandai terbaca.
     */
    public function pilih(string $slug, BacaPengumuman $tandai, PengumumanWali $pembaca): void
    {
        $this->tandaiTerbaca($tandai, $pembaca, $slug);
        $this->baca = $slug;
    }

    /**
     * Menutup isi dan kembali ke daftar (ponsel).
     */
    public function tutup(): void
    {
        $this->baca = null;
    }

    /**
     * Menampilkan tahap berikutnya.
     */
    public function muatLagi(): void
    {
        $this->batas += self::PER_TAHAP;
    }

    /**
     * Menandai terbaca bila akun penerimanya; selain itu halaman tidak ditemukan. Lonceng diminta menghitung ulang.
     */
    private function tandaiTerbaca(BacaPengumuman $tandai, PengumumanWali $pembaca, string $slug): void
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);
        $pengumuman = Pengumuman::query()->where('slug', $slug)->first();

        try {
            if ($pengumuman === null) {
                throw new AuthorizationException('Pengumuman tidak ditemukan.');
            }

            $tandai->handle($akun, $pengumuman);
        } catch (AuthorizationException) {
            abort(404);
        }

        $this->dispatch(DaftarNotifikasi::PERISTIWA_DIBACA)->to(LoncengNotifikasi::class);
    }

    /**
     * Menampilkan halaman.
     */
    public function render(PengumumanWali $pembaca): View
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);
        $daftar = $pembaca->ringkas($akun, $this->tab)->limit($this->batas + 1)->get();
        $terbuka = $this->baca === null ? null : $pembaca->lengkap($akun, $this->baca);

        if ($this->baca !== null && $terbuka === null) {
            abort(404);
        }

        return view('livewire.pengumuman.daftar-pengumuman-wali', [
            'daftar' => $daftar->take($this->batas),
            'adaLagi' => $daftar->count() > $this->batas,
            'jumlahTab' => $pembaca->jumlahPerTab($akun),
            'terbuka' => $terbuka,
        ])->layout('components.layouts.portal', ['judul' => 'Pengumuman', 'lebar' => 'penuh']);
    }
}
