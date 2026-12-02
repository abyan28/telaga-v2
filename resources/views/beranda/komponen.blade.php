@php
    $anak = [
        ['id' => 1, 'nama' => 'Aisyah Putri', 'kelas' => 'Kelompok B1'],
        ['id' => 2, 'nama' => 'Bilal Ramadhan', 'kelas' => 'Kelompok A2'],
    ];
    $notifikasi = [
        ['judul' => 'Tagihan baru', 'pesan' => 'SPP Januari 2027 sudah terbit.', 'url' => '#', 'waktu' => '2 jam lalu', 'dibaca' => false],
        ['judul' => 'Pembayaran Sah', 'pesan' => 'Pembayaran SPP Desember diterima.', 'url' => '#', 'waktu' => 'Kemarin', 'dibaca' => true],
    ];
    $foto = [
        ['keterangan' => 'Belajar mewarnai'], ['keterangan' => 'Bermain pasir'],
        ['keterangan' => 'Mengaji bersama'], ['keterangan' => 'Menanam kacang'],
    ];
@endphp
{{-- Halaman contoh semua komponen. Hanya tersedia selain di produksi (routes/modul/beranda.php). --}}
<x-layouts.publik judul="Contoh komponen" :tema="request('tema') === 'sekolah' ? 'sekolah' : 'telaga'">
    <div class="space-y-12">
        <header>
            <h1 class="text-3xl font-bold">Contoh Komponen</h1>
            <p class="mt-1 text-redup">
                Semua komponen di ui-ux bagian 10.
                <a class="font-semibold text-utama-teks underline" href="?tema={{ request('tema') === 'sekolah' ? 'telaga' : 'sekolah' }}">
                    Ganti ke warna {{ request('tema') === 'sekolah' ? 'TELAGA' : 'sekolah' }}
                </a>
            </p>
        </header>

        <section class="space-y-4" aria-labelledby="k-tombol">
            <h2 id="k-tombol" class="text-xl font-bold">Tombol dan Label Status</h2>
            <div class="flex flex-wrap gap-3">
                <x-tombol>Utama</x-tombol>
                <x-tombol jenis="kedua">Kedua</x-tombol>
                <x-tombol jenis="teks">Teks</x-tombol>
                <x-tombol jenis="bahaya">Bahaya</x-tombol>
                <x-tombol disabled>Nonaktif</x-tombol>
                <x-tombol href="#">Tautan</x-tombol>
                <x-tombol x-data="{ proses: false }" x-on:click="$dispatch('toast', { pesan: 'Tersimpan.', jenis: 'sukses' })">Tampilkan Pesan</x-tombol>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-label-status warna="bahaya">Belum dibayar</x-label-status>
                <x-label-status warna="peringatan">Menunggu verifikasi</x-label-status>
                <x-label-status warna="sukses">Lunas</x-label-status>
                <x-label-status>Dibatalkan</x-label-status>
            </div>
        </section>

        <section class="space-y-4" aria-labelledby="k-isian">
            <h2 id="k-isian" class="text-xl font-bold">Isian</h2>
            <form class="grid gap-4 sm:grid-cols-2" onsubmit="return false">
                <x-isian nama="nama" label="Nama Lengkap" wajib petunjuk="Sesuai akta kelahiran." />
                <x-isian nama="email" label="Email" jenis="email" galat="Alamat email tidak valid. Periksa penulisannya." />
                <x-isian nama="sandi" label="Kata Sandi" jenis="password" wajib />
                <x-isian nama="tanggal_lahir" label="Tanggal Lahir" jenis="date" />
                <x-isian.nik wajib />
                <x-isian.no-hp nama="no_hp_contoh" />
                <x-isian.pilihan nama="kelas" label="Kelas" kosong="Pilih kelas">
                    <option value="a1">Kelompok A1</option>
                    <option value="b1">Kelompok B1</option>
                </x-isian.pilihan>
                <x-isian.nominal nama="nominal" label="Nominal SPP" value="150000" petunjuk="Ditulis tanpa titik, titik muncul otomatis." />
                <x-unggah-berkas nama="bukti" label="Bukti Transfer" accept="image/jpeg,image/png,image/webp,application/pdf" formatTeks="JPG, PNG, WebP, atau PDF" class="sm:col-span-2" />
            </form>
        </section>

        <section class="space-y-4" aria-labelledby="k-kartu">
            <h2 id="k-kartu" class="text-xl font-bold">Kartu dan Daftar</h2>
            <div class="grid gap-4 md:grid-cols-2">
                <x-kartu-lengkung class="mx-auto w-full max-w-xs">
                    <p class="text-sm text-redup">Yang harus dibayar</p>
                    <p class="angka text-3xl font-bold">Rp 150.000</p>
                    <x-tombol class="mt-4">Unggah Bukti</x-tombol>
                </x-kartu-lengkung>
                <x-kartu judul="Tagihan">
                    <x-daftar-baris class="border-0 rounded-none">
                        <x-daftar-baris.item judul="SPP Januari 2027" keterangan="Jatuh tempo 10 Januari" href="#">
                            Rp 150.000
                            <x-label-status warna="bahaya" class="ml-2">Belum dibayar</x-label-status>
                        </x-daftar-baris.item>
                        <x-daftar-baris.item judul="SPP Desember 2026" keterangan="Dibayar 8 Desember">
                            Rp 150.000
                            <x-label-status warna="sukses" class="ml-2">Lunas</x-label-status>
                        </x-daftar-baris.item>
                    </x-daftar-baris>
                </x-kartu>
            </div>
        </section>

        <section class="space-y-4" aria-labelledby="k-keadaan">
            <h2 id="k-keadaan" class="text-xl font-bold">Keadaan Halaman</h2>
            <div class="grid gap-4 md:grid-cols-3">
                <x-keadaan.memuat :baris="2" />
                <x-keadaan.kosong judul="Belum ada tagihan" keterangan="Tagihan baru akan tampil di sini." />
                <x-keadaan.galat>
                    <x-tombol jenis="kedua">Coba Lagi</x-tombol>
                </x-keadaan.galat>
            </div>
        </section>

        <section class="space-y-4" aria-labelledby="k-interaksi">
            <h2 id="k-interaksi" class="text-xl font-bold">Dialog, Lonceng, Pemilih Anak, Tanya Jawab</h2>
            <div class="flex flex-wrap items-start gap-4">
                <x-tombol jenis="kedua" x-data x-on:click="$dispatch('buka-dialog', 'contoh')">Buka Dialog</x-tombol>
                <x-lonceng-notifikasi :jumlah="1" :daftar="$notifikasi" url-semua="#" />
                <x-pemilih-anak :anak="$anak" :terpilih="1" class="w-full max-w-xs" />
            </div>
            <x-dialog id="contoh" judul="Batalkan pembayaran?">
                Pembayaran yang dibatalkan tidak dapat dikembalikan.
                <x-slot:aksi>
                    <x-tombol jenis="teks" x-data x-on:click="$dispatch('tutup-dialog', 'contoh')">Kembali</x-tombol>
                    <x-tombol jenis="bahaya" x-data x-on:click="$dispatch('tutup-dialog', 'contoh')">Batalkan</x-tombol>
                </x-slot:aksi>
            </x-dialog>
            <div class="divide-y divide-garis rounded-kartu border border-garis bg-permukaan px-5">
                <x-tanya-jawab pertanyaan="Kapan pendaftaran dibuka?" terbuka>Pendaftaran dibuka setiap Oktober.</x-tanya-jawab>
                <x-tanya-jawab pertanyaan="Berapa biaya pendaftaran?">Besarnya tertulis di halaman info PPDB.</x-tanya-jawab>
            </div>
        </section>

        <section class="space-y-6" aria-labelledby="k-landing">
            <h2 id="k-landing" class="text-xl font-bold">Khusus Landing Page</h2>
            <x-landing.kata-berganti class="text-4xl font-bold sm:text-5xl" />
            <x-landing.pola-motif />
            <x-landing.fakta :fakta="[['nilai' => '2002', 'keterangan' => 'mendidik anak usia dini sejak'], ['nilai' => '12', 'keterangan' => 'guru dan staf']]" />
            <x-landing.galeri-polaroid :foto="$foto" />
        </section>
    </div>
</x-layouts.publik>
