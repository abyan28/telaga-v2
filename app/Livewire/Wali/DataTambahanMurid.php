<?php

namespace App\Livewire\Wali;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Actions\Kesiswaan\UnggahDokumenMurid;
use App\Actions\Wali\SimpanDataTambahanMurid;
use App\Enums\Kesiswaan\DomisiliOrangTua;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\BerkasIdentitasMurid;
use App\Support\Kesiswaan\KelengkapanDataTambahan;
use App\Support\Pengaturan;
use App\Support\Peta\HitungJarakSekolah;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Halaman Data Tambahan di portal wali (alur 5, spec 4A.3): wali mengisi data tambahan untuk EMIS bagi anaknya, termasuk
 * titik rumah di peta. Boleh disimpan sebagian. Isian wajib yang masih kosong hanya membuat banner di Beranda tetap tampil.
 * Anak milik akun lain dijawab 404 agar keberadaannya tidak bocor.
 */
class DataTambahanMurid extends Component
{
    use WithFileUploads;

    #[Locked]
    public int $muridId;

    /**
     * Isian halaman, kuncinya nama kolom murid. `imunisasi` berupa daftar kode, selebihnya teks ('' jika kosong).
     *
     * @var array<string, mixed>
     */
    public array $isian = [];

    /** Pesan hasil tombol Hitung Jarak dan Waktu, berhasil atau gagal. Kosong sebelum tombol ditekan. */
    public ?string $pesanJarak = null;

    /** Apakah pilihan jarak dan waktu tempuh terakhir diisi oleh perhitungan otomatis, untuk label "perkiraan". */
    public bool $jarakOtomatis = false;

    /**
     * Berkas yang sedang diunggah, kuncinya kode jenis dokumen.
     *
     * @var array<string, mixed>
     */
    public array $unggahan = [];

    /**
     * Berkas dipilih: langsung disimpan lewat action, yang menolak jika dokumennya sudah ada.
     */
    public function updatedUnggahan(mixed $berkas, string $kunci): void
    {
        $this->resetErrorBag("unggahan.{$kunci}");
        $jenis = KodeJenisDokumen::tryFrom($kunci);

        if (! $berkas instanceof TemporaryUploadedFile || $jenis === null) {
            return;
        }

        try {
            app(UnggahDokumenMurid::class)->handle($this->akun(), $this->murid(), $jenis, $berkas);
            $this->dispatch('toast', pesan: "{$jenis->nama()} terunggah.", jenis: 'sukses');
        } catch (ValidationException $galat) {
            $this->addError("unggahan.{$kunci}", (string) collect($galat->errors())->flatten()->first());
        } catch (AuthorizationException) {
            abort(404);
        } finally {
            $this->unggahan[$kunci] = null;
        }
    }

    /**
     * Membuka halaman untuk anak yang tertaut ke akun ini, dicari lewat slug di alamat. Selain itu 404.
     */
    public function mount(string $murid): void
    {
        $murid = Murid::query()->where('slug', $murid)->first();
        abort_unless($murid !== null && Gate::forUser($this->akun())->allows('isiDataTambahan', $murid), 404);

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
        $this->jarakOtomatis = false;
        $this->dispatch('toast', pesan: $kosong === []
            ? 'Data tambahan lengkap dan tersimpan. Terima kasih.'
            : 'Tersimpan. Masih perlu diisi: '.implode(', ', $kosong).'.', jenis: 'sukses');
    }

    /**
     * Mengisi pilihan jarak dan waktu tempuh dari titik rumah yang sedang diisi (spec 5.9). Hanya mengisi dua pilihan di
     * halaman, tidak menyimpan apa pun. Jika gagal, pilihan tidak diubah dan wali memilih sendiri.
     */
    public function hitungJarak(HitungJarakSekolah $hitung): void
    {
        $this->murid();

        $hasil = $hitung->usulkan(
            $this->akun(),
            $this->isian['lintang'] ?? null,
            $this->isian['bujur'] ?? null,
            Transportasi::tryFrom((string) ($this->isian['transportasi'] ?? '')),
        );

        if (! $hasil->berhasilDihitung()) {
            $this->jarakOtomatis = false;
            $this->pesanJarak = $hasil->pesan;

            return;
        }

        $this->isian['jarak_ke_sekolah'] = $hasil->jarak?->value;
        $this->isian['waktu_tempuh'] = $hasil->waktu?->value;
        $this->jarakOtomatis = true;
        $this->pesanJarak = 'Jarak dan waktu tempuh terisi sebagai perkiraan. Periksa, lalu ubah jika perlu.';
    }

    /**
     * Menampilkan halaman. Pusat awal peta adalah titik sekolah dari pengaturan.
     */
    public function render(Pengaturan $pengaturan): View
    {
        $murid = $this->murid();

        return view('livewire.wali.data-tambahan-murid', [
            'murid' => $murid,
            'dokumen' => array_map(fn (KodeJenisDokumen $jenis): array => [
                'jenis' => $jenis,
                'berkas' => BerkasIdentitasMurid::berlaku($murid, $jenis),
            ], BerkasIdentitasMurid::JENIS),
            'perluWali' => AturanIsianMurid::perluWali(['ayah_status' => $murid->ayah_status?->value, 'ibu_status' => $murid->ibu_status?->value]),
            'kosong' => KelengkapanDataTambahan::yangKosong($murid),
            'orangTuaAda' => [
                'ayah' => KelengkapanDataTambahan::orangTuaAda($murid->ayah_status),
                'ibu' => KelengkapanDataTambahan::orangTuaAda($murid->ibu_status),
            ],
            'titikSekolah' => $pengaturan->ambil(KunciPengaturan::TitikPeta),
            'jarakOtomatisTersedia' => app(HitungJarakSekolah::class)->tersedia(),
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

        foreach ([...Murid::KOLOM_DATA_TAMBAHAN, ...Murid::KOLOM_ORANG_TUA_TAMBAHAN, ...Murid::KOLOM_WALI, ...Murid::KOLOM_BUKU_INDUK_WALI] as $kolom) {
            $nilai = $tersimpan[$kolom] ?? null;
            $this->isian[$kolom] = $kolom === 'imunisasi' ? (is_array($nilai) ? $nilai : []) : (string) ($nilai ?? '');
        }

        // Bawaan WNI dan Dalam Negeri untuk orang tua yang masih ada. Baru tersimpan saat wali menekan Simpan.
        foreach (['ayah' => $murid->ayah_status, 'ibu' => $murid->ibu_status] as $orangTua => $status) {
            if (KelengkapanDataTambahan::orangTuaAda($status)) {
                $this->isian["{$orangTua}_kewarganegaraan"] = $this->isian["{$orangTua}_kewarganegaraan"] ?: Kewarganegaraan::Wni->value;
                $this->isian["{$orangTua}_domisili"] = $this->isian["{$orangTua}_domisili"] ?: DomisiliOrangTua::DalamNegeri->value;
            }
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
