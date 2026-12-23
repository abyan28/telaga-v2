<?php

namespace App\Livewire\Portal;

use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\BerkasIdentitasMurid;
use App\Support\Portal\AnakWali;
use App\Support\Portal\ProfilAnakWali;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Halaman Profil Anak di portal wali (Task 14.26, keputusan 135): biodata anak baca saja dalam lima tab (Biodata,
 * Orang Tua/Wali, Keterangan Lain, Data Tambahan, Dokumen). Hanya anak yang tertaut ke akun yang masuk dapat dibuka;
 * selain itu 404. Data Tambahan tetap diubah wali di halamannya sendiri, dan perbaikan data lain lewat sekolah.
 */
class ProfilAnak extends Component
{
    /** Id murid yang dibuka, tidak dapat diubah dari peramban. */
    #[Locked]
    public int $muridId = 0;

    /**
     * Mencari anak lewat slug di alamat, hanya di antara anak yang tertaut ke akun ini, lalu menyimpan id-nya.
     */
    public function mount(string $murid): void
    {
        $ditemukan = $this->akun()->anak()->where('murid.slug', $murid)->first();
        abort_if($ditemukan === null, 404);

        $this->muridId = $ditemukan->id;
    }

    /**
     * Menampilkan halaman.
     */
    public function render(ProfilAnakWali $profil): View
    {
        $murid = $this->murid();
        $nama = AnakWali::namaDepan($murid->nama_lengkap);

        return view('livewire.portal.profil-anak', [
            'murid' => $murid,
            'kelas' => $murid->kelasSaatIni()?->nama,
            'bagian' => $profil->bagian($murid),
            'kosongDataTambahan' => $profil->kosongDataTambahan($murid),
            'bolehIsiDataTambahan' => Gate::forUser($this->akun())->allows('isiDataTambahan', $murid),
            'dokumen' => array_map(fn ($jenis): array => ['jenis' => $jenis, 'berkas' => BerkasIdentitasMurid::berlaku($murid, $jenis)], BerkasIdentitasMurid::JENIS),
            'fotoUrl' => filled($murid->foto) ? route('berkas', ['jenis' => 'foto-murid', 'id' => $murid->slug, 'v' => md5((string) $murid->foto)]) : null,
            'tabAwal' => array_key_exists((string) request()->query('tab'), ProfilAnakWali::TAB) ? (string) request()->query('tab') : 'biodata',
        ])->layout('components.layouts.portal', [
            'judul' => 'Profil '.$nama,
            'lebar' => 'penuh',
            'remahJudul' => true,
            'induk' => ['nama' => 'Akun', 'url' => route('portal.akun')],
        ]);
    }

    /**
     * Murid yang dibuka, dibaca lewat anak tertaut akun ini sehingga anak orang lain tidak pernah ditemukan.
     */
    private function murid(): Murid
    {
        $murid = $this->akun()->anak()->whereKey($this->muridId)->first();
        abort_if($murid === null, 404);

        return $murid;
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
