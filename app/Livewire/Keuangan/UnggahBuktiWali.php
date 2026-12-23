<?php

namespace App\Livewire\Keuangan;

use App\Actions\Keuangan\UnggahBuktiPembayaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Bank;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Portal\KeuanganWali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Formulir unggah bukti transfer di portal wali (alur 6, cara 1; spec 3.9). Wali mencentang tagihan anak-anaknya yang
 * belum lunas, termasuk biaya pendaftaran PPDB yang belum punya murid (spec 4.6), lalu mengisi jumlah, tanggal transfer, bank asal, rekening tujuan, dan foto bukti. Semua aturan diperiksa
 * ulang oleh `UnggahBuktiPembayaran`.
 */
class UnggahBuktiWali extends Component
{
    use WithFileUploads;

    /** Slug tagihan yang langsung dicentang saat halaman dibuka dari tombol Bayar satu tagihan. */
    #[Url(as: 'tagihan', except: null)]
    public ?string $awal = null;

    /** @var list<int|string> Id tagihan yang dicentang. */
    public array $pilihan = [];

    public string $jumlah = '';

    public string $tanggal_bayar = '';

    public string $bank_asal = '';

    public string $akun_kas_id = '';

    public ?TemporaryUploadedFile $bukti = null;

    /**
     * Mencentang tagihan awal (jika milik anak sendiri dan dapat dipilih), mengisi jumlah dengan sisanya, tanggal
     * transfer dengan hari ini, dan rekening tujuan jika hanya ada satu.
     */
    public function mount(KeuanganWali $keuangan): void
    {
        $dapatDipilih = $this->dapatDipilih($keuangan);

        $awal = $this->awal === null ? null : $dapatDipilih->firstWhere('slug', $this->awal);

        if ($awal !== null) {
            $this->pilihan = [$awal->id];
        }

        $this->jumlah = $this->pilihan === [] ? '' : (string) $this->totalSisa($dapatDipilih);
        $this->tanggal_bayar = today()->toDateString();
        $rekening = AkunKas::query()->tujuanWali()->pluck('id');
        $this->akun_kas_id = $rekening->count() === 1 ? (string) $rekening->first() : '';
    }

    /**
     * Jumlah transfer mengikuti total sisa tagihan yang dicentang. Wali masih dapat mengubahnya untuk cicilan.
     */
    public function updatedPilihan(KeuanganWali $keuangan): void
    {
        $total = $this->totalSisa($this->dapatDipilih($keuangan));
        $this->jumlah = $total > 0 ? (string) $total : '';
    }

    /**
     * Mengirim bukti. Jika berhasil, wali kembali ke halaman asal tagihannya dengan pesan (lihat `halamanKembali`).
     */
    public function kirim(UnggahBuktiPembayaran $unggah, KeuanganWali $keuangan): void
    {
        $dipilih = array_map('intval', $this->pilihan);
        $tujuan = $this->halamanKembali($keuangan->belumLunasKeluarga($this->akun())->filter(fn (Tagihan $t): bool => in_array($t->id, $dipilih, true))->toBase());

        $this->resetErrorBag();

        try {
            $unggah->handle($this->akun(), [
                'tagihan' => array_map('intval', $this->pilihan),
                'jumlah' => $this->jumlah,
                'tanggal_bayar' => $this->tanggal_bayar,
                'bank_asal' => $this->bank_asal,
                'akun_kas_id' => $this->akun_kas_id,
            ], $this->bukti);
        } catch (ValidationException $galat) {
            foreach ($galat->errors() as $kunci => $pesan) {
                $this->addError(str_starts_with($kunci, 'tagihan') ? 'pilihan' : $kunci, (string) $pesan[0]);
            }

            return;
        } catch (AuthorizationException $galat) {
            $this->addError('pilihan', $galat->getMessage());

            return;
        }

        session()->flash('toast', ['pesan' => 'Bukti transfer terkirim. Bendahara akan memeriksanya.', 'jenis' => 'sukses']);
        $this->redirect($tujuan);
    }

    /**
     * Menampilkan formulir.
     */
    public function render(KeuanganWali $keuangan): View
    {
        $tagihan = $keuangan->belumLunasKeluarga($this->akun());

        $awal = $this->awal === null ? collect() : $tagihan->where('slug', $this->awal)->toBase();

        return view('livewire.keuangan.unggah-bukti-wali', [
            'kelompok' => $tagihan->groupBy(fn (Tagihan $t): string => $t->namaAnak()),
            'kembali' => $kembali = $this->halamanKembali($awal),
            'labelKembali' => $kembali === route('portal.tagihan') ? 'Kembali ke Tagihan' : 'Kembali ke PPDB',
            'rekening' => AkunKas::query()->tujuanWali()->orderBy('nama')->get(),
            'daftarBank' => Bank::pilihanBertingkat(denganDompet: true),
            'totalDipilih' => $this->totalSisa($tagihan->reject(fn (Tagihan $t): bool => (bool) $t->getAttribute('bukti_menunggu'))),
        ]);
    }

    /**
     * Tagihan belum lunas semua anak yang tidak sedang menunggu verifikasi.
     *
     * @return Collection<int, Tagihan>
     */
    private function dapatDipilih(KeuanganWali $keuangan): Collection
    {
        return $keuangan->belumLunasKeluarga($this->akun())->reject(fn (Tagihan $t): bool => (bool) $t->getAttribute('bukti_menunggu'))->values()->toBase();
    }

    /**
     * Total sisa tagihan yang sedang dicentang.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     */
    private function totalSisa(Collection $tagihan): int
    {
        $dipilih = array_map('intval', $this->pilihan);

        return (int) $tagihan->filter(fn (Tagihan $t): bool => in_array($t->id, $dipilih, true))->sum(fn (Tagihan $t): int => $t->sisa());
    }

    /**
     * Halaman asal (spec 4.6): rincian pendaftaran bila semua tagihan itu biaya pendaftaran satu pendaftaran yang belum
     * punya murid, menu Pendaftaran bila akun belum punya anak tertaut, selain itu halaman Tagihan.
     *
     * @param  Collection<int, Tagihan>  $tagihan
     */
    private function halamanKembali(Collection $tagihan): string
    {
        $idPendaftaran = $tagihan->pluck('pendaftaran_id')->unique();

        if ($tagihan->isNotEmpty() && $tagihan->every(fn (Tagihan $t): bool => $t->murid_id === null) && $idPendaftaran->count() === 1) {
            return route('portal.pendaftaran.rincian', ['pendaftaran' => Pendaftaran::query()->whereKey($idPendaftaran->first())->value('slug')]);
        }

        return $this->akun()->anak()->exists() ? route('portal.tagihan') : route('portal.pendaftaran');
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
