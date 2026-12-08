<?php

namespace App\Livewire\Rapor;

use App\Enums\Rapor\JenisRapor;
use App\Models\Kesiswaan\Murid;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Grafik\GrafikTumbuhKembang;
use App\Support\Portal\AnakWali;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Halaman Rapor portal wali (alur 9, Yang dilihat wali dan Pengukuran tumbuh kembang; ui 8; spec 7.7): rapor anak yang
 * dipilih mulai tanggal pembagian beserta unduhan PDF-nya, dan riwayat pengukuran. Tunggakan tidak menahan rapor.
 */
class RaporWali extends Component
{
    /**
     * Notifikasi membawa `?anak=`, agar wali dengan beberapa anak langsung melihat anak yang dimaksud. Id yang bukan
     * anak akun ini diabaikan.
     */
    public function mount(AnakWali $anakWali): void
    {
        $id = (int) request()->query('anak');

        if ($id > 0 && $this->akun()->anak()->whereKey($id)->exists()) {
            $anakWali->pilih($this->akun(), $id);
        }
    }

    /**
     * Memilih anak yang ditampilkan.
     */
    public function pilihAnak(int $id, AnakWali $anakWali): void
    {
        $anakWali->pilih($this->akun(), $id);
    }

    /**
     * Rapor seorang anak yang boleh dilihat wali, dari semester terbaru.
     *
     * @return Collection<int, Rapor>
     */
    public static function daftarRapor(Murid $murid): Collection
    {
        return Rapor::query()->dilihatWali()->where('murid_id', $murid->id)
            ->with(['semester.tahunAjaran', 'kelas'])->get()
            // Semester terbaru di atas; di dalam satu semester rapor utama lebih dulu daripada rapor hafalan.
            ->sortByDesc(fn (Rapor $rapor): string => $rapor->semester->tanggal_mulai->toDateString().($rapor->jenis === JenisRapor::Utama ? '1' : '0'))->values();
    }

    /**
     * Menampilkan halaman.
     */
    public function render(AnakWali $anakWali): View
    {
        $akun = $this->akun();
        $murid = $anakWali->murid($akun);

        return view('livewire.rapor.rapor-wali', [
            'daftarAnak' => $anakWali->daftar($akun),
            'terpilih' => $anakWali->terpilih($akun),
            'rapor' => $murid === null ? new Collection : self::daftarRapor($murid),
            'pengukuran' => $murid === null ? new Collection : Pengukuran::query()->riwayat($murid)->get(),
            'grafikTumbuh' => $murid === null ? [] : app(GrafikTumbuhKembang::class)->susun($murid),
        ])->layout('components.layouts.portal', ['judul' => 'Rapor']);
    }

    /**
     * Akun yang sedang masuk.
     */
    private function akun(): Akun
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);

        return $akun;
    }
}
