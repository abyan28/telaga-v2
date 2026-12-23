<?php

namespace App\Livewire\Keuangan;

use App\Enums\Keuangan\StatusTagihan;
use App\Livewire\Concerns\PilihTahunGrafik;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Grafik\GrafikWali;
use App\Support\Portal\AnakWali;
use App\Support\Portal\KeuanganWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Halaman Tagihan portal wali (alur 6, Yang dilihat wali; ui 8; spec 3.9 dan Task 14.25): ringkasan sisa dan tunggakan
 * anak yang dipilih, tab saringan (Semua, Belum Dibayar, Menunggu Verifikasi, Lunas) beserta jumlahnya, daftar tagihan,
 * tombol unggah bukti, dan riwayat pembayaran dengan kuitansi.
 */
class TagihanWali extends Component
{
    use PilihTahunGrafik;

    /** Tab saringan yang dapat dipilih, urut seperti tampilannya. */
    public const TAB = ['semua' => 'Semua', 'belum' => 'Belum Dibayar', 'menunggu' => 'Menunggu Verifikasi', 'lunas' => 'Lunas'];

    /** Tab yang sedang dibuka. Nilai di luar daftar dianggap Semua. */
    #[Url(as: 'tab', except: 'semua')]
    public string $tab = 'semua';

    /**
     * Membuka satu tab saringan. Nama tab yang tidak dikenal diabaikan.
     */
    public function bukaTab(string $tab): void
    {
        if (array_key_exists($tab, self::TAB)) {
            $this->tab = $tab;
        }
    }

    /**
     * Tab yang berlaku: isian dari peramban yang bukan tab sah menjadi Semua.
     */
    private function tabAktif(): string
    {
        return array_key_exists($this->tab, self::TAB) ? $this->tab : 'semua';
    }

    /**
     * Apakah tagihan masuk ke tab itu. Dibatalkan hanya muncul di Semua.
     */
    private static function masukTab(Tagihan $t, string $tab): bool
    {
        $menunggu = (bool) $t->getAttribute('bukti_menunggu');
        $belumLunas = in_array($t->status, StatusTagihan::belumLunas(), true);

        return match ($tab) {
            'belum' => $belumLunas && ! $menunggu,
            'menunggu' => $menunggu && $belumLunas,
            'lunas' => $t->status === StatusTagihan::Lunas,
            default => true,
        };
    }

    /**
     * Menampilkan halaman.
     */
    public function render(AnakWali $anakWali, KeuanganWali $keuangan, GrafikWali $grafik): View
    {
        $akun = $this->akun();
        $terpilih = $anakWali->terpilih($akun);
        $tagihan = $terpilih === null ? collect() : $keuangan->tagihan($akun, $terpilih['id']);
        [$saringanTahun, $tahun] = $this->tahunGrafik();
        $tab = $this->tabAktif();
        $jumlahTab = [];

        foreach (array_keys(self::TAB) as $kunci) {
            $jumlahTab[$kunci] = $tagihan->filter(fn (Tagihan $t): bool => self::masukTab($t, $kunci))->count();
        }

        return view('livewire.keuangan.tagihan-wali', [
            'terpilih' => $terpilih,
            'namaAnak' => $terpilih === null ? '' : AnakWali::namaDepan($terpilih['nama']),
            'tab' => $tab,
            'jumlahTab' => $jumlahTab,
            'tagihanTab' => $tagihan->filter(fn (Tagihan $t): bool => self::masukTab($t, $tab))->values(),
            'ringkasan' => $terpilih === null ? null : $keuangan->ringkasan($akun, $terpilih['id']),
            'tagihan' => $tagihan,
            'saringanTahun' => $saringanTahun,
            'grafikTagihan' => $tagihan->isEmpty() || $tahun === null ? null : $grafik->tagihan($tagihan->toBase(), $tahun),
            'riwayat' => $terpilih === null ? [] : $keuangan->riwayat($akun, $terpilih['id']),
            'punyaPendaftaran' => $terpilih === null && Pendaftaran::query()->where('akun_id', $akun->id)->exists(),
        ]);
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
