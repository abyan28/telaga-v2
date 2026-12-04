<?php

namespace App\Livewire\Ppdb;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Portal\KeuanganWali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Rincian satu pendaftaran PPDB di menu Pendaftaran portal (spec 4.6): ringkasan, catatan perbaikan, berkas, tagihan
 * pendaftaran dengan tombol Bayar, riwayat bayar dengan kuitansi, dan riwayat status. Hanya untuk pemilik pendaftaran.
 */
class RincianPendaftaran extends Component
{
    #[Locked]
    public int $pendaftaranId;

    /**
     * Membuka pendaftaran milik akun yang masuk. Pendaftaran akun lain ditolak.
     *
     * @throws AuthorizationException
     */
    public function mount(Pendaftaran $pendaftaran): void
    {
        $this->pastikanMilik($pendaftaran);
        $this->pendaftaranId = $pendaftaran->id;
    }

    /**
     * Menampilkan halaman dengan data terbaru.
     */
    public function render(KeuanganWali $keuangan): View
    {
        $akun = $this->akun();
        $pendaftaran = Pendaftaran::query()
            ->with(['periode.tahunAjaran', 'periode.dokumenWajib', 'tingkat', 'dokumen', 'riwayat' => fn ($kueri) => $kueri->latest('id')])
            ->findOrFail($this->pendaftaranId);
        $this->pastikanMilik($pendaftaran);

        return view('livewire.ppdb.rincian-pendaftaran', [
            'pendaftaran' => $pendaftaran,
            'dapatDiubah' => Gate::forUser($akun)->allows('update', $pendaftaran),
            'catatanPerbaikan' => $pendaftaran->status === StatusPendaftaran::PerluPerbaikan ? $pendaftaran->riwayat->first()?->catatan : null,
            'dokumen' => $pendaftaran->dokumen->keyBy('jenis_dokumen_id'),
            'tagihan' => $keuangan->tagihanPendaftaran($akun, $pendaftaran->id),
            'riwayatBayar' => $keuangan->riwayatPendaftaran($akun, $pendaftaran->id),
        ])->layout('components.layouts.portal', ['judul' => 'Rincian Pendaftaran']);
    }

    /**
     * Menolak pendaftaran yang bukan milik akun ini. Staf memeriksa pendaftaran dari panel staf, bukan dari portal.
     *
     * @throws AuthorizationException
     */
    private function pastikanMilik(Pendaftaran $pendaftaran): void
    {
        if ($pendaftaran->akun_id !== $this->akun()->id) {
            throw new AuthorizationException('Pendaftaran ini bukan milik akun Anda.');
        }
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
