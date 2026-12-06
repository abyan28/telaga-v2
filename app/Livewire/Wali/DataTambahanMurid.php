<?php

namespace App\Livewire\Wali;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Actions\Wali\SimpanDataTambahanMurid;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use App\Support\Pengaturan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman Data Tambahan di portal wali (alur 5, spec 4A.3): wali mengisi data tambahan untuk EMIS bagi anaknya, termasuk
 * titik rumah di peta. Boleh disimpan sebagian. Isian wajib yang masih kosong hanya membuat banner di Beranda tetap tampil.
 * Anak milik akun lain dijawab 404 agar keberadaannya tidak bocor.
 */
class DataTambahanMurid extends Component
{
    #[Locked]
    public int $muridId;

    /**
     * Isian halaman, kuncinya nama kolom murid. `imunisasi` berupa daftar kode, selebihnya teks ('' jika kosong).
     *
     * @var array<string, mixed>
     */
    public array $isian = [];

    /**
     * Membuka halaman untuk anak yang tertaut ke akun ini. Selain itu 404.
     */
    public function mount(Murid $murid): void
    {
        abort_unless(Gate::forUser($this->akun())->allows('isiDataTambahan', $murid), 404);

        $this->muridId = $murid->id;
        $this->muatIsian($murid);
    }

    /**
     * Menyimpan isian lewat action. Galat ditampilkan di bawah isiannya, dan pesan sukses menyebut isian wajib yang masih kosong.
     */
    public function simpan(SimpanDataTambahanMurid $simpan): void
    {
        $this->resetErrorBag();

        try {
            $kosong = $simpan->handle($this->akun(), $this->murid(), $this->isian);
        } catch (ValidationException $galat) {
            foreach ($galat->errors() as $kunci => $pesan) {
                $this->addError("isian.{$kunci}", (string) $pesan[0]);
            }

            $this->dispatch('toast', pesan: 'Data belum dapat disimpan. Periksa isian yang ditandai merah.', jenis: 'galat');

            return;
        } catch (AuthorizationException) {
            abort(404);
        }

        $this->muatIsian($this->murid());
        $this->dispatch('toast', pesan: $kosong === []
            ? 'Data tambahan lengkap dan tersimpan. Terima kasih.'
            : 'Tersimpan. Masih perlu diisi: '.implode(', ', $kosong).'.', jenis: 'sukses');
    }

    /**
     * Menampilkan halaman. Pusat awal peta adalah titik sekolah dari pengaturan.
     */
    public function render(Pengaturan $pengaturan): View
    {
        $murid = $this->murid();

        return view('livewire.wali.data-tambahan-murid', [
            'murid' => $murid,
            'perluWali' => AturanIsianMurid::perluWali(['ayah_status' => $murid->ayah_status?->value, 'ibu_status' => $murid->ibu_status?->value]),
            'kosong' => KelengkapanDataTambahan::yangKosong($murid),
            'titikSekolah' => $pengaturan->ambil(KunciPengaturan::TitikPeta),
        ])->layout('components.layouts.portal', ['judul' => 'Data Tambahan']);
    }

    /**
     * Murid yang dibuka. Izin diperiksa ulang di setiap permintaan, karena statusnya dapat berubah.
     */
    private function murid(): Murid
    {
        $murid = Murid::query()->findOrFail($this->muridId);
        abort_unless(Gate::forUser($this->akun())->allows('isiDataTambahan', $murid), 404);

        return $murid;
    }

    /**
     * Mengisi properti halaman dari data tersimpan: nilai kosong menjadi teks kosong, enum menjadi kodenya, tanggal menjadi Y-m-d.
     */
    private function muatIsian(Murid $murid): void
    {
        $tersimpan = $murid->ringkasan();

        foreach ([...Murid::KOLOM_DATA_TAMBAHAN, ...Murid::KOLOM_ORANG_TUA_TAMBAHAN, ...Murid::KOLOM_WALI] as $kolom) {
            $nilai = $tersimpan[$kolom] ?? null;
            $this->isian[$kolom] = $kolom === 'imunisasi' ? (is_array($nilai) ? $nilai : []) : (string) ($nilai ?? '');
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
