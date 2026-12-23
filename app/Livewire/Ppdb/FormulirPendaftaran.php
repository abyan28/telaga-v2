<?php

namespace App\Livewire\Ppdb;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Actions\Ppdb\AturanFormulirPpdb;
use App\Actions\Ppdb\BetulkanIsianPendaftaran;
use App\Actions\Ppdb\HapusDrafPendaftaran;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\PeriksaNikAnak;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Actions\Ppdb\UnggahDokumenPendaftaran;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\TingkatWilayah;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Support\Notifikasi;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use App\Support\Ppdb\TunggakanPendaftar;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Formulir PPDB calon wali (alur 5; spec 4.2). Bagiannya mengikuti formulir kertas sekolah, dengan pilihan sebanyak
 * mungkin agar wali sedikit mengetik. Draf dapat disimpan kapan saja. Dokumen diunggah satu per satu setelah draf
 * pertama tersimpan. Semua aturan diperiksa ulang oleh action PPDB.
 */
class FormulirPendaftaran extends Component
{
    use WithFileUploads;

    /** Pilihan bahasa sehari-hari. Bahasa lain diketik di isian Lainnya. */
    public const BAHASA = ['Indonesia', 'Sunda', 'Jawa', 'Betawi', 'Inggris'];

    /** Pilihan metode mengaji. Metode lain diketik di isian Lainnya. */
    public const METODE = ['Iqro', 'Ummi', 'Qiraati', 'Tilawati', 'Wafa'];

    /** Pilihan jilid mengaji. */
    public const JILID = ['1', '2', '3', '4', '5', '6', "Al-Qur'an"];

    /** Tulisan pilihan Lainnya. */
    public const LAINNYA = 'Lainnya';

    /** Dikunci agar peramban tidak dapat menggantinya dengan pendaftaran milik orang lain. */
    #[Locked]
    public ?int $pendaftaranId = null;

    /**
     * Mode pembetulan oleh Operator (alur 5): formulir yang sudah Dikirim atau Perlu perbaikan diubah langsung dengan
     * alasan, tanpa dokumen, draf, dan kirim. Dikunci agar tidak dapat dinyalakan dari peramban.
     */
    #[Locked]
    public bool $betulkan = false;

    /** Alasan pembetulan, hanya di mode pembetulan. */
    public string $alasan = '';

    /** @var array<string, string> Isian dengan nama kolom `murid`. */
    public array $isian = [];

    /** Peringatan NIK anak yang sudah dipakai, hasil pemeriksaan AJAX. Hanya peringatan (alur 5). */
    public ?string $peringatanNik = null;

    public string $provinsi = '';

    public string $kabupaten = '';

    public string $kecamatan = '';

    /** @var list<string> */
    public array $bahasa = [];

    public string $bahasaLainnya = '';

    public string $metode = '';

    public string $metodeLainnya = '';

    public bool $ayahAlamatSama = true;

    public bool $ibuAlamatSama = true;

    /** @var array<int|string, TemporaryUploadedFile|null> Berkas yang baru dipilih, per id jenis dokumen. */
    public array $unggahan = [];

    /**
     * Membuka pendaftaran yang boleh dilihat, atau formulir baru saat ada periode Dibuka (terisi awal dari kakak).
     */
    public function mount(?Pendaftaran $pendaftaran = null, bool $betulkan = false): void
    {
        $isian = [];

        if ($betulkan) {
            abort_if($pendaftaran === null, 404);
            Gate::authorize('betulkan', $pendaftaran);
            $this->betulkan = true;
        }

        if ($pendaftaran !== null) {
            Gate::authorize('view', $pendaftaran);
            $this->pendaftaranId = $pendaftaran->id;
            $isian = AturanFormulirPpdb::isianDari($pendaftaran);
        } elseif (PeriodePpdb::dibuka() === null) {
            session()->flash('toast', ['pesan' => 'Pendaftaran PPDB belum dibuka.', 'jenis' => 'galat']);
            $this->redirectRoute('portal.pendaftaran');

            return;
        } else {
            $isian = AturanFormulirPpdb::isianAwalDariKakak($this->akun());
        }

        $this->muatIsian($isian);
        $this->periksaNik();
    }

    /**
     * Provinsi berganti: pilihan di bawahnya dikosongkan.
     */
    public function updatedProvinsi(): void
    {
        $this->kabupaten = '';
        $this->kecamatan = '';
        $this->isian['kode_wilayah'] = '';
    }

    /**
     * Kabupaten/kota berganti: pilihan di bawahnya dikosongkan.
     */
    public function updatedKabupaten(): void
    {
        $this->kecamatan = '';
        $this->isian['kode_wilayah'] = '';
    }

    /**
     * Kecamatan berganti: desa dikosongkan.
     */
    public function updatedKecamatan(): void
    {
        $this->isian['kode_wilayah'] = '';
    }

    /**
     * Isian berubah: kode pos terisi dari desa, NIK anak diperiksa, dan tanggal lahir diperiksa batas usianya.
     */
    public function updatedIsian(mixed $nilai, string $kunci): void
    {
        if ($kunci === 'kode_wilayah' && is_string($nilai) && $nilai !== '') {
            $this->isian['kode_pos'] = (string) Wilayah::query()->whereKey($nilai)->value('kode_pos');
        }

        if ($kunci === 'nik') {
            $this->periksaNik();
        }

        if ($kunci === 'tanggal_lahir') {
            $this->periksaUsia();
        }
    }

    /**
     * Batas usia langsung ditandai di bawah isian tanggal lahir. Server tetap memeriksa ulang saat dikirim.
     */
    private function periksaUsia(): void
    {
        $this->resetErrorBag('isian.tanggal_lahir');
        $tahun = ($this->pendaftaran()->periode ?? PeriodePpdb::dibuka())?->tahunAjaran;
        $lahir = $this->isian['tanggal_lahir'] ?? null;

        if ($tahun === null || ! is_string($lahir) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $lahir) !== 1) {
            return;
        }

        if (! SyaratUsiaPpdb::memenuhi(Carbon::parse($lahir), $tahun)) {
            $this->addError('isian.tanggal_lahir', SyaratUsiaPpdb::kalimat($tahun));
        }
    }

    /**
     * Memeriksa NIK anak yang sedang diisi lewat PeriksaNikAnak. Staf melihat nama anak yang bentrok, wali hanya
     * pesan untuk anaknya sendiri (alur 5). Hasilnya peringatan, tidak menghalangi simpan.
     */
    private function periksaNik(): void
    {
        $this->peringatanNik = app(PeriksaNikAnak::class)->handle($this->akun(), $this->isian['nik'] ?? null, null, $this->pendaftaranId);
    }

    /**
     * Berkas dokumen dipilih: langsung diunggah lewat action, lalu isian unggah dikosongkan.
     */
    public function updatedUnggahan(mixed $berkas, int|string $kunci): void
    {
        $this->resetErrorBag("unggahan.{$kunci}");
        $pendaftaran = $this->pendaftaran();
        $jenis = JenisDokumen::query()->find((int) $kunci);

        if (! $berkas instanceof TemporaryUploadedFile || $pendaftaran === null || $jenis === null) {
            return;
        }

        try {
            app(UnggahDokumenPendaftaran::class)->handle($this->akun(), $pendaftaran, $jenis, $berkas);
            $this->dispatch('toast', pesan: "{$jenis->nama} terunggah.", jenis: 'sukses');
        } catch (ValidationException $galat) {
            $this->addError("unggahan.{$kunci}", (string) collect($galat->errors())->flatten()->first());
        } catch (AuthorizationException) {
            $this->addError("unggahan.{$kunci}", 'Formulir ini tidak dapat diubah lagi.');
        } finally {
            $this->unggahan[$kunci] = null;
        }
    }

    /**
     * Menyimpan pembetulan Operator lewat action, lalu kembali ke halaman Periksa Pendaftaran. Galat ditampilkan di
     * bawah isiannya.
     */
    public function simpanPembetulan(): void
    {
        $pendaftaran = $this->pendaftaran();

        if (! $this->betulkan || $pendaftaran === null) {
            return;
        }

        $this->resetErrorBag();

        try {
            app(BetulkanIsianPendaftaran::class)->handle($this->akun(), $pendaftaran, $this->data(), $this->alasan);
        } catch (ValidationException $galat) {
            $this->tampilkanGalat($galat);

            return;
        } catch (AuthorizationException) {
            $this->kembaliDenganPesan($pendaftaran, 'Pendaftaran ini sudah tidak dapat dibetulkan.', 'galat');

            return;
        }

        $this->kembaliDenganPesan($pendaftaran, 'Isian dibetulkan. Wali dikabari lewat notifikasi portal.', 'sukses');
    }

    /**
     * Menyimpan draf. Formulir baru pindah ke alamatnya sendiri agar dokumen dapat diunggah.
     */
    public function simpanDraf(): void
    {
        $pendaftaran = $this->simpan();

        if ($pendaftaran === null) {
            return;
        }

        $this->dispatch('formulir-tersimpan');

        if ($this->pendaftaranId === null) {
            session()->flash('toast', ['pesan' => 'Draf tersimpan. Sekarang unggah dokumennya.', 'jenis' => 'sukses']);
            $this->redirectRoute('ppdb.formulir.ubah', ['pendaftaran' => $pendaftaran->id]);

            return;
        }

        $this->dispatch('toast', pesan: 'Draf tersimpan.', jenis: 'sukses');
    }

    /**
     * Menyimpan draf lalu pindah ke halaman yang tadi dituju (pilihan "Simpan Draf dan Lanjutkan" pada dialog
     * meninggalkan formulir). Bila isian belum dapat disimpan, wali tetap di formulir dan galatnya tampil. Tujuan
     * hanya diterima bila berada di situs ini.
     */
    public function simpanDrafLalu(string $tujuan): void
    {
        $pendaftaran = $this->simpan();

        if ($pendaftaran === null) {
            return;
        }

        $this->dispatch('formulir-tersimpan');
        session()->flash('toast', ['pesan' => 'Draf tersimpan.', 'jenis' => 'sukses']);
        $this->redirect($this->alamatDalamSitus($tujuan) ?? route('portal.pendaftaran'));
    }

    /**
     * Alamat tujuan bila berada di situs ini (diawali satu garis miring, atau memakai host aplikasi), selain itu null.
     */
    private function alamatDalamSitus(string $alamat): ?string
    {
        if (str_starts_with($alamat, '//') || preg_match('/[\\\\\r\n]/', $alamat) === 1) {
            return null;
        }

        if (str_starts_with($alamat, '/')) {
            return $alamat;
        }

        $host = parse_url($alamat, PHP_URL_HOST);

        return is_string($host) && in_array(parse_url($alamat, PHP_URL_SCHEME), ['http', 'https'], true)
            && strcasecmp($host, (string) parse_url((string) config('app.url'), PHP_URL_HOST)) === 0 ? $alamat : null;
    }

    /**
     * Menyimpan isian, lalu mengirim formulir. Jika berhasil, kembali ke daftar pendaftaran dengan nomornya.
     */
    public function kirim(KirimPendaftaran $kirim): void
    {
        $pendaftaran = $this->simpan();

        if ($pendaftaran === null) {
            return;
        }

        if ($this->pendaftaranId === null) {
            $this->pendaftaranId = $pendaftaran->id;
        }

        try {
            $pendaftaran = $kirim->handle($this->akun(), $pendaftaran);
        } catch (ValidationException $galat) {
            $this->tampilkanGalat($galat);

            return;
        }

        $this->dispatch('formulir-tersimpan');
        $pesan = $pendaftaran->status === StatusPendaftaran::DaftarTunggu
            ? "Formulir terkirim dengan nomor {$pendaftaran->nomor}. Kuota sudah penuh, jadi pendaftaran masuk daftar tunggu."
            : "Formulir terkirim dengan nomor {$pendaftaran->nomor}. Sekolah akan memeriksanya.";

        $this->kembaliDenganPesan($pendaftaran, $pesan, 'sukses');
    }

    /**
     * Menghapus draf yang belum pernah dikirim.
     */
    public function hapus(HapusDrafPendaftaran $hapus): void
    {
        $pendaftaran = $this->pendaftaran();

        if ($pendaftaran === null) {
            return;
        }

        $hapus->handle($this->akun(), $pendaftaran);

        $this->dispatch('formulir-tersimpan');
        session()->flash('toast', ['pesan' => 'Draf dihapus.', 'jenis' => 'sukses']);
        $this->redirectRoute('portal.pendaftaran');
    }

    /**
     * Menampilkan formulir.
     */
    public function render(): View
    {
        $pendaftaran = $this->pendaftaran();

        if ($pendaftaran !== null) {
            Gate::authorize('view', $pendaftaran);
        }

        if ($this->betulkan && $pendaftaran !== null) {
            Gate::authorize('betulkan', $pendaftaran);
        }

        $pendaftaran?->load(['periode.tahunAjaran', 'periode.dokumenWajib', 'tingkat', 'dokumen']);
        $periode = $pendaftaran->periode ?? PeriodePpdb::dibuka()?->load(['tahunAjaran', 'dokumenWajib']);

        $atasNama = $pendaftaran !== null && $pendaftaran->akun_id !== $this->akun()->id ? $pendaftaran->akun : null;
        // Wali pemilik formulir memakai kerangka portal; staf yang mengisi atas nama wali atau membetulkan tetap di tampilan publik.
        $pakaiPortal = ! $this->betulkan && $atasNama === null;

        return view('livewire.ppdb.formulir-pendaftaran', [
            'pakaiPortal' => $pakaiPortal,
            'bagianFormulir' => $this->bagianFormulir(),
            'pendaftaran' => $pendaftaran,
            'periode' => $periode,
            'dapatDiubah' => $this->betulkan || $pendaftaran === null || Gate::allows('update', $pendaftaran),
            'dapatDihapus' => ! $this->betulkan && $pendaftaran !== null && Gate::allows('delete', $pendaftaran),
            'syaratUsia' => $periode === null ? null : SyaratUsiaPpdb::kalimat($periode->tahunAjaran),
            'dokumen' => $pendaftaran?->dokumen->keyBy('jenis_dokumen_id') ?? collect(),
            'catatanPerbaikan' => $pendaftaran?->catatanPerbaikan(),
            'masukDaftarTunggu' => ! $this->betulkan && $this->masukDaftarTunggu($pendaftaran, $periode),
            'pesanTunggakan' => $this->betulkan ? null : $this->pesanTunggakan($pendaftaran, $periode),
            'pilihanProvinsi' => Wilayah::pilihan(TingkatWilayah::Provinsi),
            'pilihanKabupaten' => Wilayah::pilihan(TingkatWilayah::Kabupaten, $this->provinsi ?: null),
            'pilihanKecamatan' => Wilayah::pilihan(TingkatWilayah::Kecamatan, $this->kabupaten ?: null),
            'pilihanDesa' => Wilayah::pilihan(TingkatWilayah::Desa, $this->kecamatan ?: null),
            'halamanKembali' => $this->halamanKembali($pendaftaran),
            'atasNama' => $atasNama,
        ])->layout(
            $pakaiPortal ? 'components.layouts.portal' : 'components.layouts.publik',
            $pakaiPortal ? ['judul' => 'Formulir Pendaftaran', 'lebar' => 'penuh', 'judulTampil' => false] : ['judul' => 'Formulir PPDB'],
        );
    }

    /**
     * Formulir PPDB yang belum pernah dikirim akan masuk daftar tunggu jika dikirim sekarang, karena kuota periodenya
     * penuh (alur 5). Dipakai untuk peringatan dan label tombol Kirim. Penentu sebenarnya tetap KirimPendaftaran.
     */
    private function masukDaftarTunggu(?Pendaftaran $pendaftaran, ?PeriodePpdb $periode): bool
    {
        return $periode !== null
            && $periode->status === StatusPeriodePpdb::Dibuka
            && ($pendaftaran === null || ($pendaftaran->dikirim_pada === null && $pendaftaran->jenis === JenisPendaftaran::Ppdb))
            && $periode->kuotaPenuh();
    }

    /**
     * Peringatan tunggakan untuk formulir PPDB yang belum pernah dikirim (spec 11.14 bagian C). Penentu sebenarnya tetap
     * KirimPendaftaran. Null jika formulir boleh dikirim.
     */
    private function pesanTunggakan(?Pendaftaran $pendaftaran, ?PeriodePpdb $periode): ?string
    {
        if ($periode === null || ($pendaftaran !== null && ($pendaftaran->dikirim_pada !== null || $pendaftaran->jenis !== JenisPendaftaran::Ppdb))) {
            return null;
        }

        return TunggakanPendaftar::pesan($pendaftaran->akun ?? $this->akun(), $periode);
    }

    /**
     * Apakah jenis dokumen ini foto anak (hanya gambar).
     */
    public static function fotoAnak(JenisDokumen $jenis): bool
    {
        return $jenis->kodeBawaan() === KodeJenisDokumen::FotoAnak;
    }

    /**
     * Menyimpan isian lewat action. Galat ditampilkan di bawah isiannya dan hasilnya null.
     */
    private function simpan(): ?Pendaftaran
    {
        $this->resetErrorBag();

        try {
            return app(SimpanFormulirPendaftaran::class)->handle($this->akun(), $this->data(), $this->pendaftaran());
        } catch (ValidationException $galat) {
            $this->tampilkanGalat($galat);

            return null;
        }
    }

    /**
     * Memindahkan galat action ke isian formulir (`isian.<kolom>`). Galat umum tetap pada kuncinya.
     */
    private function tampilkanGalat(ValidationException $galat): void
    {
        $kolom = AturanFormulirPpdb::kolom();

        foreach ($galat->errors() as $kunci => $pesan) {
            $this->addError(in_array($kunci, $kolom, true) ? "isian.{$kunci}" : $kunci, (string) $pesan[0]);
        }

        // Galat umum (misalnya "Tidak ada isian yang berubah.") ditampilkan apa adanya, karena tidak ada isian yang ditandai merah.
        $umum = $galat->errors()['formulir'][0] ?? null;
        $this->dispatch('toast', pesan: $umum ?? 'Formulir belum dapat disimpan. Periksa isian yang ditandai merah.', jenis: 'galat');
    }

    /**
     * Isian untuk action: pilihan bahasa dan metode dirakit menjadi teks, alamat orang tua yang sama dengan anak
     * dikosongkan, dan isian yang bergantung jawaban dikosongkan jika jawabannya tidak memerlukannya.
     *
     * @return array<string, mixed>
     */
    private function data(): array
    {
        $data = $this->isian;

        $bahasa = array_values(array_intersect(self::BAHASA, $this->bahasa));

        if (in_array(self::LAINNYA, $this->bahasa, true) && trim($this->bahasaLainnya) !== '') {
            $bahasa[] = trim($this->bahasaLainnya);
        }

        $data['bahasa_sehari_hari'] = implode(', ', $bahasa);
        $data['metode_mengaji'] = $this->metode === self::LAINNYA ? $this->metodeLainnya : $this->metode;

        if (($data['sudah_mengaji'] ?? '') !== '1') {
            $data['tempat_mengaji'] = $data['metode_mengaji'] = $data['jilid_mengaji'] = '';
        }

        if (($data['riwayat_belajar'] ?? '') === RiwayatBelajar::Belum->value) {
            $data['tempat_belajar'] = '';
        }

        foreach (['ayah' => $this->ayahAlamatSama, 'ibu' => $this->ibuAlamatSama] as $orangTua => $sama) {
            $status = $data["{$orangTua}_status"] ?? '';

            if ($sama || $status !== StatusOrangTua::Hidup->value) {
                $data["{$orangTua}_alamat"] = '';
            }

            if (($data["{$orangTua}_pekerjaan"] ?? '') !== PekerjaanOrangTua::Lainnya->value) {
                $data["{$orangTua}_pekerjaan_lainnya"] = '';
            }
        }

        return $data;
    }

    /**
     * Mengisi properti formulir dari isian tersimpan: nilai kosong menjadi teks kosong, pilihan bahasa dan metode
     * dipecah, dan pilihan wilayah diisi dari desa (atau dari wilayah sekolah untuk formulir baru).
     *
     * @param  array<string, mixed>  $isian
     */
    private function muatIsian(array $isian): void
    {
        foreach (AturanFormulirPpdb::kolom() as $kolom) {
            $nilai = $isian[$kolom] ?? null;
            $this->isian[$kolom] = match (true) {
                is_bool($nilai) => $nilai ? '1' : '0',
                $nilai === null => '',
                default => (string) $nilai,
            };
        }

        // Kebutuhan khusus dan disabilitas bawaannya Tidak Ada.
        foreach (['kebutuhan_khusus', 'disabilitas'] as $kolom) {
            $this->isian[$kolom] = $this->isian[$kolom] === '' ? 'tidak_ada' : $this->isian[$kolom];
        }

        $bahasa = array_filter(array_map('trim', explode(',', $this->isian['bahasa_sehari_hari'])));
        $this->bahasa = array_values(array_intersect($bahasa, self::BAHASA));
        $lain = array_values(array_diff($bahasa, self::BAHASA));

        if ($lain !== []) {
            $this->bahasa[] = self::LAINNYA;
            $this->bahasaLainnya = implode(', ', $lain);
        }

        $metode = $this->isian['metode_mengaji'];
        $this->metode = in_array($metode, self::METODE, true) || $metode === '' ? $metode : self::LAINNYA;
        $this->metodeLainnya = $this->metode === self::LAINNYA ? $metode : '';

        $this->ayahAlamatSama = $this->isian['ayah_alamat'] === '';
        $this->ibuAlamatSama = $this->isian['ibu_alamat'] === '';

        $kode = $this->isian['kode_wilayah'] !== ''
            ? $this->isian['kode_wilayah']
            : app(Pengaturan::class)->tersimpan(KunciPengaturan::KodeWilayahSekolah);
        $induk = Wilayah::indukDari(is_string($kode) && $kode !== '' ? $kode : null);
        $this->provinsi = (string) $induk['provinsi'];
        $this->kabupaten = (string) $induk['kabupaten'];
        $this->kecamatan = $this->isian['kode_wilayah'] !== '' ? (string) $induk['kecamatan'] : '';
    }

    /**
     * Tujuan tombol Kembali dan halaman setelah formulir terkirim: halaman Periksa Pendaftaran bagi staf yang mengisi
     * atas nama wali (spec 4.4), rincian pendaftaran di portal bagi pemiliknya, atau menu Pendaftaran untuk formulir
     * yang belum tersimpan (spec 4.6).
     */
    private function halamanKembali(?Pendaftaran $pendaftaran): string
    {
        if ($pendaftaran !== null && $pendaftaran->akun_id !== $this->akun()->id) {
            return route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $pendaftaran->id]);
        }

        return $pendaftaran === null ? route('portal.pendaftaran') : route('portal.pendaftaran.rincian', $pendaftaran);
    }

    /**
     * Pindah ke halaman tujuan dengan satu pesan. Halaman Periksa Pendaftaran milik panel staf membaca notifikasi
     * Filament, sedangkan portal membaca toast sesi, sehingga pesannya dikirim lewat saluran yang sesuai tujuan.
     */
    private function kembaliDenganPesan(Pendaftaran $pendaftaran, string $pesan, string $jenis): void
    {
        $tujuan = $this->halamanKembali($pendaftaran);

        if ($pendaftaran->akun_id !== $this->akun()->id) {
            $notifikasi = Notification::make()->title($pesan);
            ($jenis === 'sukses' ? $notifikasi->success() : Notifikasi::lama($notifikasi->danger()))->send();
        } else {
            session()->flash('toast', ['pesan' => $pesan, 'jenis' => $jenis]);
        }

        $this->redirect($tujuan);
    }

    /**
     * Bagian formulir untuk pil lompat: kunci jangkar dan namanya, sesuai judul kartu. Kartu Wali hanya ada bila ayah
     * dan ibu sama-sama tiada.
     *
     * @return array<string, string>
     */
    private function bagianFormulir(): array
    {
        $bagian = ['identitas' => 'A. Identitas Anak', 'alamat' => 'Alamat Anak', 'ayah' => 'B. Ayah', 'ibu' => 'C. Ibu'];

        if (AturanIsianMurid::perluWali($this->isian)) {
            $bagian['wali'] = 'Wali';
        }

        return $bagian + ['keterangan' => 'D. Keterangan Lain', 'dokumen' => 'E. Dokumen'];
    }

    /**
     * Pendaftaran yang sedang dibuka, jika sudah tersimpan.
     */
    private function pendaftaran(): ?Pendaftaran
    {
        return $this->pendaftaranId === null ? null : Pendaftaran::query()->find($this->pendaftaranId);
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
