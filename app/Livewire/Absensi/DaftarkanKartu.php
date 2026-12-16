<?php

namespace App\Livewire\Absensi;

use App\Actions\Absensi\MintaPendaftaranKartu;
use App\Actions\Sistem\DaftarkanKartuPegawai;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Absensi\PendaftaranKartu;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Isi jendela Daftarkan Kartu di halaman Pegawai (alur 10, Mendaftarkan kartu). Jalur utama: pilih HP absensi, lalu
 * kartu yang ditempel pertama di HP itu menjadi kartu pegawai; jendela ini memeriksa hasilnya tiap 2 detik. Jalur
 * cadangan: mengetik nomor kartu. Semua aturan ada di MintaPendaftaranKartu, CatatAbsenKartu, dan DaftarkanKartuPegawai.
 */
class DaftarkanKartu extends Component
{
    public int $pegawaiId;

    /** `pilih`, `menunggu`, `berhasil`, `gagal`, atau `habis`. */
    public string $keadaan = 'pilih';

    public string $perangkatId = '';

    public string $token = '';

    public string $pesan = '';

    public string $akhiran = '';

    public int $sisa = 0;

    public bool $manual = false;

    public string $nomor = '';

    /**
     * Pegawai harus dapat diubah akun yang membuka jendela ini.
     */
    public function mount(int $pegawaiId): void
    {
        $this->pegawaiId = $pegawaiId;
        Gate::authorize('update', $this->pegawai());
        $siap = $this->perangkat();

        if ($siap->count() === 1) {
            $this->perangkatId = (string) $siap->first()->id;
        }
    }

    /**
     * Meminta HP absensi yang dipilih masuk mode pendaftaran.
     */
    public function mulai(MintaPendaftaranKartu $minta): void
    {
        $this->pesan = '';

        try {
            $perangkat = PerangkatAbsen::query()->with('titik')->aktif()->findOrFail((int) $this->perangkatId);
            $this->token = $minta->handle($this->akun(), $this->pegawai(), $perangkat);
            $this->keadaan = 'menunggu';
            $this->sisa = PendaftaranKartu::LAMA_PERMINTAAN;
        } catch (ValidationException $e) {
            $this->pesan = (string) collect($e->errors())->flatten()->first();
        }
    }

    /**
     * Memeriksa hasil permintaan (dipanggil berkala selama menunggu).
     */
    public function periksa(PendaftaranKartu $pendaftaran): void
    {
        if ($this->keadaan !== 'menunggu') {
            return;
        }

        $status = $pendaftaran->status($this->token);
        $this->sisa = (int) ($status['sisa'] ?? 0);

        if ($status['status'] === 'menunggu') {
            return;
        }

        $this->keadaan = $status['status'];
        $this->pesan = (string) ($status['pesan'] ?? '');
        $this->akhiran = (string) ($status['akhiran'] ?? '');
    }

    /**
     * Membatalkan permintaan yang sedang menunggu, lalu kembali memilih HP.
     */
    public function batalkan(MintaPendaftaranKartu $minta): void
    {
        if ($this->token !== '') {
            try {
                $minta->batalkan($this->akun(), $this->token);
            } catch (AuthorizationException) {
                // Izin dicabut: permintaan habis sendiri dalam 90 detik.
            }
        }

        $this->ulangi();
    }

    /**
     * Kembali ke pilihan HP absensi.
     */
    public function ulangi(): void
    {
        $this->reset('keadaan', 'token', 'pesan', 'akhiran', 'sisa');
    }

    /**
     * Cadangan: menyimpan nomor kartu yang diketik.
     */
    public function simpanManual(DaftarkanKartuPegawai $daftarkan): void
    {
        $this->pesan = '';

        try {
            $pegawai = $daftarkan->handle($this->akun(), $this->pegawai(), $this->nomor);
            $this->keadaan = 'berhasil';
            $this->akhiran = $pegawai->kartu_nfc === null ? '' : substr($pegawai->kartu_nfc, -4);
            $this->pesan = $pegawai->kartu_nfc === null ? 'Kartu dihapus.' : "Kartu …{$this->akhiran} sekarang milik {$pegawai->nama}.";
            $this->nomor = '';
        } catch (ValidationException $e) {
            $this->pesan = (string) collect($e->errors())->flatten()->first();
        }
    }

    /**
     * Menghapus kartu pegawai.
     */
    public function hapusKartu(DaftarkanKartuPegawai $daftarkan): void
    {
        $daftarkan->handle($this->akun(), $this->pegawai(), null);
        $this->keadaan = 'berhasil';
        $this->akhiran = '';
        $this->pesan = 'Kartu dihapus.';
    }

    /**
     * Perangkat aktif yang layarnya sedang terbuka (denyut dalam 2 menit terakhir), bernama dan bertitik.
     *
     * @return Collection<int, PerangkatAbsen>
     */
    private function perangkat(): Collection
    {
        $pendaftaran = app(PendaftaranKartu::class);

        return PerangkatAbsen::query()->with('titik')->aktif()->orderBy('nama')->get()
            ->filter(fn (PerangkatAbsen $p): bool => $p->titik->aktif && $pendaftaran->siap($p))
            ->values();
    }

    /**
     * Pegawai yang kartunya didaftarkan, dimuat ulang tiap permintaan agar nomor terbaru terbaca.
     */
    private function pegawai(): Pegawai
    {
        return Pegawai::query()->findOrFail($this->pegawaiId);
    }

    /**
     * Akun yang sedang masuk.
     */
    private function akun(): Akun
    {
        $akun = Auth::user();
        abort_unless($akun instanceof Akun, 403);

        return $akun;
    }

    public function render(): View
    {
        $pegawai = $this->pegawai();
        Gate::authorize('update', $pegawai);

        return view('livewire.absensi.daftarkan-kartu', [
            'pegawai' => $pegawai,
            'daftarPerangkat' => $this->keadaan === 'pilih' ? $this->perangkat() : collect(),
            'semuaPerangkat' => PerangkatAbsen::query()->aktif()->count(),
            'kartu' => $pegawai->kartuRingkas(),
        ]);
    }
}
