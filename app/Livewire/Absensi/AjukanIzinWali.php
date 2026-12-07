<?php

namespace App\Livewire\Absensi;

use App\Actions\Absensi\AjukanIzin;
use App\Enums\Absensi\JenisPengajuanIzin;
use App\Enums\Kesiswaan\StatusMurid;
use App\Models\Sistem\Akun;
use App\Support\Portal\AnakWali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Formulir pengajuan izin atau sakit di portal wali (alur 8, Pengajuan izin dan sakit dari wali). Wali memilih anak
 * (hanya yang berstatus Aktif), jenis, rentang tanggal, keterangan, dan boleh melampirkan foto. Semua aturan diperiksa
 * ulang oleh `AjukanIzin`; komponen ini hanya meneruskan isian dan menampilkan galatnya.
 */
class AjukanIzinWali extends Component
{
    use WithFileUploads;

    public string $murid_id = '';

    public string $jenis = '';

    public string $tanggal_mulai = '';

    public string $tanggal_selesai = '';

    public string $keterangan = '';

    public ?TemporaryUploadedFile $lampiran = null;

    /**
     * Mengisi anak yang sedang dipilih di portal, dan tanggal hari ini.
     */
    public function mount(AnakWali $anakWali): void
    {
        $terpilih = $anakWali->terpilih($this->akun());
        $this->murid_id = $terpilih === null ? '' : (string) $terpilih['id'];
        $this->tanggal_mulai = today()->toDateString();
        $this->tanggal_selesai = today()->toDateString();
    }

    /**
     * Tanggal selesai ikut maju jika tanggal mulai dipilih setelahnya, agar rentang tidak terbalik.
     */
    public function updatedTanggalMulai(): void
    {
        if ($this->tanggal_mulai !== '' && ($this->tanggal_selesai === '' || $this->tanggal_selesai < $this->tanggal_mulai)) {
            $this->tanggal_selesai = $this->tanggal_mulai;
        }
    }

    /**
     * Mengirim pengajuan. Jika berhasil, wali kembali ke halaman Absensi dengan pesan.
     */
    public function kirim(AjukanIzin $ajukan): void
    {
        $this->resetErrorBag();

        try {
            $ajukan->handle($this->akun(), [
                'murid_id' => $this->murid_id,
                'jenis' => $this->jenis,
                'tanggal_mulai' => $this->tanggal_mulai,
                'tanggal_selesai' => $this->tanggal_selesai,
                'keterangan' => $this->keterangan,
            ], $this->lampiran);
        } catch (ValidationException $galat) {
            foreach ($galat->errors() as $kunci => $pesan) {
                $this->addError($kunci, (string) $pesan[0]);
            }

            return;
        } catch (AuthorizationException $galat) {
            $this->addError('murid_id', $galat->getMessage());

            return;
        }

        session()->flash('toast', ['pesan' => 'Pengajuan terkirim. Wali kelas akan memprosesnya.', 'jenis' => 'sukses']);
        $this->redirect(route('portal.absensi'));
    }

    /**
     * Menampilkan formulir. Hanya anak berstatus Aktif yang dapat dipilih.
     */
    public function render(): View
    {
        $anak = $this->akun()->anak()->where('murid.status', StatusMurid::Aktif)->orderBy('murid.nama_lengkap')->get(['murid.id', 'murid.nama_lengkap']);

        return view('livewire.absensi.ajukan-izin-wali', [
            'anak' => $anak,
            'jenisPilihan' => JenisPengajuanIzin::cases(),
            'paling_awal' => today()->subDays(AjukanIzin::BATAS_MUNDUR)->toDateString(),
        ])->layout('components.layouts.portal', ['judul' => 'Ajukan Izin atau Sakit']);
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
