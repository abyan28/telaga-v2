<?php

namespace App\Livewire\Ppdb;

use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Menu Pendaftaran di portal (spec 4.2, 4.6): daftar pendaftaran PPDB milik akun yang masuk, masing-masing menuju
 * rinciannya.
 */
class PendaftaranSaya extends Component
{
    /**
     * Menampilkan pendaftaran akun ini, terbaru di atas, dan tombol mendaftarkan anak saat periode Dibuka.
     */
    public function render(): View
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);

        $periode = PeriodePpdb::dibuka();
        $periode?->load('tahunAjaran');

        return view('livewire.ppdb.pendaftaran-saya', [
            'pendaftaran' => Pendaftaran::query()
                ->with(['periode.tahunAjaran', 'tingkat'])
                ->where('akun_id', $akun->id)
                ->latest('id')
                ->get(),
            'periode' => $periode,
            'kuotaPenuh' => $periode?->kuotaPenuh() ?? false,
            'syaratUsia' => $periode === null ? null : SyaratUsiaPpdb::kalimat($periode->tahunAjaran),
        ])->layout('components.layouts.portal', ['judul' => 'Pendaftaran']);
    }
}
