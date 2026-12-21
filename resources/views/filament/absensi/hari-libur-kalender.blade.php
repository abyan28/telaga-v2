{{-- Kalender bulanan Hari Libur (Task 14.19). Penanda telaga-dt-mode menyembunyikan tombol di kartu judul. --}}
<x-filament::section icon="lucide-calendar-days" data-halaman="hari-libur-kalender">
    <span class="telaga-dt-mode" data-mode="kalender"></span>
    <x-slot name="heading">Kalender Hari Libur</x-slot>
    @if ($bisaTambah)
        <x-slot name="afterHeader">
            <x-filament::button size="sm" icon="lucide-plus" wire:click="mountAction('create')">Tambah Hari Libur</x-filament::button>
        </x-slot>
    @endif

    <x-kalender-bulan
        :bulan="$bulan"
        :sel="$sel"
        :ket="$ket"
        ket-view="filament.absensi.kalender.ket-libur"
        :ket-data="['bisaTambah' => $bisaTambah, 'bisaUbah' => $bisaUbah, 'bisaHapus' => $bisaHapus]"
        judul="Hari libur"
        :legenda="[
            ['huruf' => 'L', 'warna' => 'libur', 'teks' => 'Libur sekolah'],
            ['warna' => 'garis', 'teks' => 'Murid libur, pegawai tetap masuk'],
        ]"
    >
        <h3 class="kalbln-kartu-judul" style="margin: 0; font-weight: 700;">Pilih tanggal</h3>
        <p class="kalbln-redup">Ketuk tanggal kosong untuk menambah hari libur, atau ketuk pita libur untuk melihat, mengubah, dan menghapusnya.</p>
    </x-kalender-bulan>
</x-filament::section>
{{-- Halaman bertabel menyerahkan jendela aksi kepada tabel; di tampilan Kalender tabel tidak digambar, jadi jendelanya dipasang di sini. --}}
<x-filament-actions::modals />
