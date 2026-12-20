<?php

namespace Tests\Feature\Beranda;

use Tests\TestCase;

/**
 * Memeriksa komponen buatan sendiri (ui-ux bagian 10): label, pesan galat, keadaan memuat,
 * aksesibilitas dasar, dan komponen yang tidak tampil jika kosong.
 */
class KomponenTest extends TestCase
{
    public function test_halaman_contoh_komponen_terbuka_dan_memuat_semua_komponen(): void
    {
        $this->get('/komponen')
            ->assertOk()
            ->assertSee('Contoh komponen')
            ->assertSee('Belum dibayar')
            ->assertSee('Belum ada tagihan')
            ->assertSee('Terjadi masalah')
            ->assertSee('Deretan foto kegiatan')
            ->assertSee('Notifikasi');
    }

    public function test_tombol_berganti_tulisan_dan_terkunci_saat_memuat(): void
    {
        $this->blade('<x-tombol target="simpan" teks-memuat="Menyimpan...">Simpan</x-tombol>')
            ->assertSee('Simpan')
            ->assertSee('Menyimpan...')
            ->assertSee('wire:loading.attr="disabled"', false)
            ->assertSee('wire:target="simpan"', false);
    }

    public function test_ikon_di_dalam_tombol_sejajar_dengan_tulisan(): void
    {
        // Isi tombol dibungkus span agar dapat diganti tulisan memuat. Span itu harus flex, agar ikon tidak turun ke atas tulisan.
        $this->blade('<x-tombol><svg></svg> Simpan</x-tombol>')
            ->assertSee('<span wire:loading.remove class="inline-flex items-center gap-2"', false);
    }

    public function test_ikon_putar_saat_memuat_sejajar_dengan_tulisannya(): void
    {
        // Tanpa pengubah, wire:loading menampilkan elemen sebagai inline-block, sehingga ikon putar naik ke atas tulisan.
        $this->blade('<x-tombol target="masuk" teks-memuat="Memeriksa...">Masuk</x-tombol>')
            ->assertSee('<span wire:loading.inline-flex', false)
            ->assertDontSee('<span wire:loading ', false);
    }

    public function test_tombol_memiliki_empat_jenis_dan_dapat_menjadi_tautan(): void
    {
        $this->blade('<x-tombol jenis="bahaya">Hapus</x-tombol>')->assertSee('bg-bahaya', false);
        $this->blade('<x-tombol jenis="kedua">Batal</x-tombol>')->assertSee('border-garis', false);
        $this->blade('<x-tombol jenis="teks">Lihat</x-tombol>')->assertSee('text-utama-teks', false);
        $this->blade('<x-tombol>Kirim</x-tombol>')->assertSee('bg-utama', false);
        $this->blade('<x-tombol href="/portal">Buka</x-tombol>')->assertSee('<a href="/portal"', false);
    }

    public function test_label_status_selalu_berisi_teks(): void
    {
        $this->blade('<x-label-status warna="sukses">Lunas</x-label-status>')
            ->assertSee('Lunas')
            ->assertSee('bg-sukses-muda', false);
        $this->blade('<x-label-status>Dibatalkan</x-label-status>')->assertSee('bg-permukaan-2', false);
    }

    public function test_isian_memiliki_label_dan_menghubungkannya_dengan_isian(): void
    {
        $this->blade('<x-isian nama="nama" label="Nama lengkap" wajib petunjuk="Sesuai akta." />')
            ->assertSee('<label for="isian-nama"', false)
            ->assertSee('id="isian-nama"', false)
            ->assertSee('Nama lengkap')
            ->assertSee('(wajib diisi)')
            ->assertSee('Sesuai akta.')
            ->assertSee('aria-describedby="isian-nama-petunjuk isian-nama-klien"', false);
    }

    public function test_isian_menulis_pesan_galat_di_bawahnya_dan_bergetar(): void
    {
        $this->blade('<x-isian nama="email" label="Email" galat="Alamat email tidak valid." />')
            ->assertSee('Alamat email tidak valid.')
            ->assertSee('role="alert"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertSee('animate-getar', false);
    }

    public function test_isian_mengambil_galat_dari_validasi_jika_tidak_diberikan(): void
    {
        $this->withViewErrors(['email' => 'Email sudah dipakai.'])
            ->blade('<x-isian nama="email" label="Email" />')
            ->assertSee('Email sudah dipakai.');
    }

    public function test_isian_tanpa_galat_tidak_menampilkan_pesan_atau_getar(): void
    {
        $this->blade('<x-isian nama="email" label="Email" />')
            ->assertDontSee('role="alert"', false)
            ->assertDontSee('animate-getar', false);
    }

    public function test_isian_dengan_aturan_memeriksa_di_peramban_dan_menyediakan_tempat_pesan(): void
    {
        $this->blade('<x-isian nama="kode" label="Kode" angka :panjang-min="4" :panjang-max="6" wajib />')
            ->assertSee('id="isian-kode-klien"', false)
            ->assertSee('x-ref="isian"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('maxlength="6"', false)
            ->assertSee('required', false)
            ->assertSee('x-on:input="saatDiketik()"', false)
            ->assertSee('x-on:blur="if (diubah) disentuh = true; periksa()"', false)
            ->assertSee('x-init="$nextTick(() => periksa())"', false)
            ->assertSee('x-on:periksa-ulang="periksa()"', false);
    }

    public function test_isian_pilihan_wajib_diperiksa_setelah_nilai_dari_livewire_terpasang(): void
    {
        // wire:model baru mengisi nilai setelah komponen dipasang (laporan 4.7 T1): pemeriksaan wajib ditunda satu langkah
        // di init() komponen pilihanTelaga, dan dapat dipicu ulang lewat peristiwa periksa-ulang.
        $this->blade('<x-isian.pilihan nama="kelas" label="Kelas" kosong="Pilih kelas" wajib><option value="1">A1</option></x-isian.pilihan>')
            ->assertSee('x-data="pilihanTelaga(', false)
            ->assertSee('x-on:periksa-ulang="periksa()"', false);

        $this->assertStringContainsString('this.$nextTick(() => this.periksa())', file_get_contents(resource_path('js/isian.js')));
    }

    public function test_formulir_meminta_setiap_isian_memeriksa_ulang_sebelum_peramban_memeriksa(): void
    {
        $js = file_get_contents(resource_path('js/validasi.js'));

        $this->assertStringContainsString("document.addEventListener('click'", $js);
        $this->assertStringContainsString("new CustomEvent('periksa-ulang')", $js);
    }

    public function test_isian_tanpa_pesan_sendiri_mendapat_pesan_indonesia_saat_ditolak(): void
    {
        // Pilihan wajib Filament tanpa ValidasiPeramban memakai pesan bawaan peramban ("Please select an item in the list.").
        $js = file_get_contents(resource_path('js/validasi.js'));

        $this->assertStringContainsString("document.addEventListener('invalid'", $js);
        $this->assertStringContainsString('validity.customError', $js);
    }

    public function test_isian_tanpa_aturan_tidak_memasang_pemeriksaan_peramban(): void
    {
        $this->blade('<x-isian nama="catatan" label="Catatan" />')
            ->assertDontSee('x-on:input="saatDiketik()"', false)
            ->assertDontSee('periksa())"', false)
            ->assertDontSee('inputmode', false)
            ->assertDontSee('maxlength', false);
    }

    public function test_isian_yang_harus_sama_dengan_isian_lain_memeriksa_ulang_saat_isian_itu_berubah(): void
    {
        $this->blade('<x-isian nama="ulang" label="Ulangi" sama-dengan="isian-asal" pesan-sama="Belum sama." />')
            ->assertSee('x-on:input.window', false)
            ->assertSee('x-on:input="saatDiketik()"', false);
    }

    public function test_isian_nik_hanya_angka_dan_tepat_16_digit(): void
    {
        $this->blade('<x-isian.nik wajib />')
            ->assertSee('<label for="isian-nik"', false)
            ->assertSee('NIK')
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('maxlength="16"', false)
            ->assertSee('Tepat 16 digit angka')
            ->assertSee('required', false)
            ->assertSee('x-on:input="saatDiketik()"', false);
    }

    public function test_isian_nomor_hp_hanya_angka_9_sampai_14_digit(): void
    {
        $this->blade('<x-isian.no-hp />')
            ->assertSee('<label for="isian-no_hp"', false)
            ->assertSee('Nomor HP')
            ->assertSee('type="tel"', false)
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('maxlength="14"', false)
            ->assertSee('9 sampai 14 digit angka')
            ->assertSee('x-on:input="saatDiketik()"', false);
    }

    public function test_halaman_contoh_memuat_isian_nik_dan_nomor_hp(): void
    {
        $this->get('/komponen')->assertOk()->assertSee('id="isian-nik"', false)->assertSee('id="isian-no_hp_contoh"', false);
    }

    public function test_isian_email_tanggal_dan_batas_diperiksa_di_peramban_tanpa_aturan_tambahan(): void
    {
        foreach (['<x-isian nama="e" label="E" jenis="email" />', '<x-isian nama="n" label="N" jenis="number" min="1" max="9" />', '<x-isian nama="x" label="X" min="2" />'] as $templat) {
            $this->blade($templat)->assertSee('x-on:input="saatDiketik()"', false)->assertSee('window.pesanBawaanPeramban', false);
        }

        // Tanggal memakai Kalender Telaga (Task 14.3): batas dikirim ke komponen kalender, bukan atribut min bawaan peramban.
        $this->blade('<x-isian nama="t" label="T" jenis="date" min="2027-01-01" />')->assertSee('telaga-kal-teks', false)->assertSee('min: &#039;2027-01-01&#039;', false);
    }

    public function test_isian_pilihan_wajib_memeriksa_di_peramban(): void
    {
        $this->blade('<x-isian.pilihan nama="kelas" label="Kelas" kosong="Pilih kelas" wajib><option value="1">A1</option></x-isian.pilihan>')
            ->assertSee('required', false)
            ->assertSee('id="isian-kelas-klien"', false)
            ->assertSee('x-on:change="diubah = true; periksa()"', false)
            ->assertSee('x-on:blur="if (diubah && ! buka) { disentuh = true; periksa() }"', false)
            ->assertSee('aria-describedby="isian-kelas-klien"', false);

        $this->blade('<x-isian.pilihan nama="kelas" label="Kelas"><option value="1">A1</option></x-isian.pilihan>')
            ->assertDontSee('x-on:change=', false);
    }

    public function test_isian_nominal_membawa_batas_minimal_dan_maksimal(): void
    {
        $this->blade('<x-isian.nominal nama="nominal" label="Nominal" wajib :minimal="10000" :maksimal="5000000" />')
            ->assertSee('id="isian-nominal-klien"', false)
            ->assertSee('x-on:blur="if (diubah) disentuh = true; periksa()"', false)
            ->assertSee('\\u0022min\\u0022:10000', false)
            ->assertSee('\\u0022max\\u0022:5000000', false)
            ->assertSee('\\u0022wajib\\u0022:true', false);
    }

    public function test_pesan_nominal_ditulis_tanpa_spasi_dan_pesan_server_tidak_ganda(): void
    {
        $this->blade('<x-isian.nominal nama="nominal" label="Nominal" wajib :minimal="1" galat="Jumlah bayar minimal Rp1." />')
            ->assertSee("'Nominal minimal Rp' + this.format", false)
            ->assertDontSee("'Nominal minimal Rp ' + this.format", false)
            ->assertSee("x-show=\"!(disentuh && pesanKlien !== '')\"", false);
    }

    public function test_unggah_berkas_membawa_daftar_format_dan_pesan_wajib(): void
    {
        $this->blade('<x-unggah-berkas nama="bukti" label="Bukti" wajib accept="image/png,.pdf" format-teks="PNG atau PDF" :batas-mb="2" />')
            ->assertSee('Format berkas tidak didukung. Gunakan', false)
            ->assertSee('\\u0022.pdf\\u0022', false)
            ->assertSee('PNG atau PDF', false)
            ->assertSee('paling besar 2 MB', false)
            ->assertSee('x-on:invalid', false)
            ->assertSee('required', false);
    }

    public function test_unggah_berkas_membuang_pratinjau_rusak_dan_tidak_menampilkan_dua_pesan(): void
    {
        $this->blade('<x-unggah-berkas nama="bukti" label="Bukti" galat="Dokumen tidak boleh lebih dari 5 MB." />')
            ->assertSee('x-on:error="URL.revokeObjectURL(pratinjau); pratinjau = null; nama = null"', false)
            ->assertSee('x-show="! galatLokal"', false)
            ->assertSee('Dokumen tidak boleh lebih dari 5 MB.');
    }

    public function test_isian_kata_sandi_punya_tombol_lihat(): void
    {
        $this->blade('<x-isian nama="password" label="Kata sandi" jenis="password" />')
            ->assertSee('aria-label="Tampilkan kata sandi"', false);
        $this->blade('<x-isian nama="email" label="Email" jenis="email" />')
            ->assertDontSee('Tampilkan kata sandi');
    }

    public function test_isian_meneruskan_atribut_livewire(): void
    {
        $this->blade('<x-isian nama="nama" label="Nama" wire:model="nama" />')
            ->assertSee('wire:model="nama"', false);
    }

    public function test_isian_pilihan_memiliki_label_pilihan_awal_dan_galat(): void
    {
        $this->blade('<x-isian.pilihan nama="kelas" label="Kelas" kosong="Pilih kelas" galat="Kelas wajib dipilih."><option value="1">A1</option></x-isian.pilihan>')
            ->assertSee('for="isian-kelas"', false)
            ->assertSee('Pilih kelas')
            ->assertSee('A1')
            ->assertSee('Kelas wajib dipilih.');
    }

    public function test_isian_nominal_mengirim_angka_mentah_dan_menampilkan_awalan_rupiah(): void
    {
        $this->blade('<x-isian.nominal nama="nominal" label="Nominal" wire:model="nominal" />')
            ->assertSee('Rp')
            ->assertSee('inputmode="numeric"', false)
            ->assertSee('type="hidden" name="nominal"', false)
            ->assertSee('wire:model="nominal"', false);
    }

    public function test_unggah_berkas_menampilkan_batas_ukuran_dan_format(): void
    {
        $this->blade('<x-unggah-berkas nama="bukti" label="Bukti transfer" :batas-mb="5" format-teks="JPG, PNG, atau PDF" />')
            ->assertSee('Bukti transfer')
            ->assertSee('JPG, PNG, atau PDF, paling besar 5 MB')
            ->assertSee('type="file"', false)
            ->assertSee('accept="image/jpeg,image/png,image/webp"', false);
    }

    public function test_kartu_lengkung_dan_daftar_baris_menampilkan_isinya(): void
    {
        $this->blade('<x-kartu-lengkung>Yang harus dibayar</x-kartu-lengkung>')
            ->assertSee('Yang harus dibayar')
            ->assertSee('lengkung', false);

        $this->blade('<x-daftar-baris><x-daftar-baris.item judul="SPP Januari" keterangan="Jatuh tempo 10 Jan">Rp 150.000</x-daftar-baris.item></x-daftar-baris>')
            ->assertSee('SPP Januari')
            ->assertSee('Jatuh tempo 10 Jan')
            ->assertSee('Rp 150.000');
    }

    public function test_keadaan_kosong_galat_dan_memuat(): void
    {
        $this->blade('<x-keadaan.kosong judul="Belum ada tagihan" keterangan="Akan tampil di sini." />')
            ->assertSee('Belum ada tagihan')
            ->assertSee('Akan tampil di sini.');

        $this->blade('<x-keadaan.galat />')
            ->assertSee('Terjadi masalah')
            ->assertSee('role="alert"', false);

        $this->blade('<x-keadaan.memuat />')
            ->assertSee('Memuat...')
            ->assertSee('role="status"', false)
            ->assertSee('motion-reduce:animate-none', false);
    }

    public function test_dialog_memakai_elemen_dialog_dengan_judul_terhubung(): void
    {
        $this->blade('<x-dialog id="hapus" judul="Hapus data?">Isi dialog</x-dialog>')
            ->assertSee('<dialog', false)
            ->assertSee('aria-labelledby="dialog-hapus-judul"', false)
            ->assertSee('Hapus data?')
            ->assertSee('Isi dialog');
    }

    public function test_dialog_menerima_nama_dari_livewire_maupun_dari_tombol(): void
    {
        // Livewire mengirim parameter bernama sebagai objek ({id: ...}), tombol Alpine mengirim teks biasa.
        $this->blade('<x-dialog id="hapus" judul="Hapus data?">Isi</x-dialog>')
            ->assertSee("(\$event.detail?.id ?? \$event.detail) === 'hapus'", false);
    }

    public function test_toast_menunggu_kejadian_toast(): void
    {
        $this->blade('<x-toast />')
            ->assertSee('x-on:toast.window', false)
            ->assertSee('role', false)
            ->assertSee('Tutup pesan');
    }

    public function test_toast_galat_menggulir_ke_isian_pertama_yang_bermasalah(): void
    {
        $this->blade('<x-toast />')
            ->assertSee('keIsianBermasalah()', false)
            ->assertSee("document.querySelector('[aria-invalid=true]')", false)
            ->assertSee('scrollIntoView', false);
    }

    public function test_turnstile_mengikuti_mode_gelap_aplikasi(): void
    {
        $this->withViewErrors([])->blade('<x-turnstile />')
            ->assertSee("theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light'", false)
            ->assertSee('x-on:theme-changed.window="gantiTema()"', false);
    }

    public function test_lonceng_menampilkan_jumlah_belum_dibaca_dan_membatasinya_9_plus(): void
    {
        $daftar = [['judul' => 'Tagihan baru', 'pesan' => 'SPP terbit.', 'url' => '/portal/tagihan', 'dibaca' => false]];

        $this->blade('<x-lonceng-notifikasi :jumlah="3" :daftar="$daftar" aksi-tandai="tandaiSemua" />', ['daftar' => $daftar])
            ->assertSee('aria-label="Notifikasi, 3 belum dibaca"', false)
            ->assertSee('Tagihan baru')
            ->assertSee('(belum dibaca)')
            ->assertSee('Tandai Semua Dibaca')
            ->assertSee('wire:click="tandaiSemua"', false);

        $this->blade('<x-lonceng-notifikasi :jumlah="25" />')->assertSee('9+');
    }

    public function test_panel_lonceng_di_layar_ponsel_menempel_ke_kedua_tepi_layar(): void
    {
        // Lonceng tidak berada di tepi kanan layar (ada tombol mode dan keluar), jadi panel selebar 20rem yang
        // ditambatkan ke kanan lonceng terpotong di tepi kiri layar ponsel.
        $this->blade('<x-lonceng-notifikasi :jumlah="0" />')
            ->assertSee('max-sm:fixed max-sm:inset-x-4', false);
    }

    public function test_lonceng_tanpa_notifikasi_menampilkan_keadaan_kosong(): void
    {
        $this->blade('<x-lonceng-notifikasi :jumlah="0" />')
            ->assertSee('Belum ada notifikasi.')
            ->assertDontSee('Tandai Semua Dibaca')
            ->assertDontSee('belum dibaca');
    }

    public function test_pemilih_anak_satu_anak_tanpa_pilihan_dan_beberapa_anak_dengan_pilihan(): void
    {
        $satu = [['id' => 1, 'nama' => 'Aisyah', 'kelas' => 'B1']];
        $dua = [...$satu, ['id' => 2, 'nama' => 'Bilal', 'kelas' => 'A2']];

        $this->blade('<x-pemilih-anak :anak="$anak" :terpilih="1" />', ['anak' => $satu])
            ->assertSee('Aisyah')
            ->assertDontSee('role="listbox"', false);

        $this->blade('<x-pemilih-anak :anak="$anak" :terpilih="2" />', ['anak' => $dua])
            ->assertSee('role="listbox"', false)
            ->assertSee('wire:click="pilihAnak(1)"', false)
            ->assertSee('wire:click="pilihAnak(2)"', false)
            ->assertSee('Bilal');
    }

    public function test_tanya_jawab_memakai_tombol_dengan_status_terbuka(): void
    {
        $this->blade('<x-tanya-jawab pertanyaan="Kapan dibuka?">Oktober.</x-tanya-jawab>')
            ->assertSee('Kapan dibuka?')
            ->assertSee('x-bind:aria-expanded="buka"', false)
            ->assertSee('Oktober.');
    }

    public function test_kata_berganti_membacakan_satu_kalimat_tetap_untuk_pembaca_layar(): void
    {
        $this->blade('<x-landing.kata-berganti />')
            ->assertSee('Tempat anak belajar, bermain, mengaji, bertumbuh dengan gembira')
            ->assertSee('sr-only', false)
            ->assertSee('aria-hidden="true"', false);
    }

    public function test_fakta_tidak_tampil_jika_kosong_dan_dibatasi_tiga(): void
    {
        $this->assertSame('', trim($this->blade('<x-landing.fakta :fakta="[]" />')->__toString()));
        $this->assertSame('', trim($this->blade('<x-landing.fakta :fakta="[[\'nilai\' => \'\', \'keterangan\' => \'x\']]" />')->__toString()));

        $fakta = [
            ['nilai' => '2002', 'keterangan' => 'berdiri sejak'], ['nilai' => '12', 'keterangan' => 'guru'],
            ['nilai' => '6', 'keterangan' => 'ruang kelas'], ['nilai' => '99', 'keterangan' => 'tidak tampil'],
        ];

        $this->blade('<x-landing.fakta :fakta="$fakta" />', ['fakta' => $fakta])
            ->assertSee('berdiri sejak')
            ->assertSee('ruang kelas')
            ->assertDontSee('tidak tampil');
    }

    public function test_galeri_polaroid_menyembunyikan_salinan_dari_pembaca_layar_tanpa_tombol_jeda(): void
    {
        $foto = [['keterangan' => 'Belajar mewarnai'], ['keterangan' => 'Bermain pasir']];

        $respons = $this->blade('<x-landing.galeri-polaroid :foto="$foto" />', ['foto' => $foto]);

        $respons->assertDontSee('Jeda galeri')
            ->assertSee('galeri-salinan', false)
            ->assertSee('aria-hidden="true" inert', false);

        // Dua foto diulang empat kali per separuh jalur agar tidak bercelah. Hanya dua kartu asli yang terbaca.
        $html = $respons->__toString();
        $this->assertSame(8, substr_count($html, 'Belajar mewarnai</figcaption>'));
        $this->assertSame(16 - 2, substr_count($html, 'class="galeri-salinan" aria-hidden="true" inert'));
        $this->assertSame('', trim($this->blade('<x-landing.galeri-polaroid :foto="[]" />')->__toString()));
    }

    public function test_ombak_dan_maskot_hanya_hiasan(): void
    {
        $this->blade('<x-landing.ombak atas="latar" bawah="hijau" />')->assertSee('aria-hidden="true"', false)->assertSee('--bawah: var(--s-hijau-isi)', false);
        $this->blade('<x-landing.maskot jenis="peci" pose="lambai" />')->assertSee('aria-hidden="true"', false)->assertDontSee('role="img"', false);
    }

    public function test_layout_memasang_toast_dan_mode_gelap_di_semua_halaman(): void
    {
        $this->get('/')->assertSee('x-on:toast.window', false);
    }
}
