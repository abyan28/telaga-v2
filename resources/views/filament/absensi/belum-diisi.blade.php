{{-- Kalender hari efektif yang absensi kelasnya belum disimpan (spec 6.2 dan 14.19). --}}
<x-filament::section icon="lucide-calendar-clock" data-halaman="belum-diisi">
    <x-slot name="heading">Hari efektif yang belum diisi</x-slot>
    <x-slot name="description">Hanya hari efektif sampai hari ini. Hari yang belum diisi tidak pernah dianggap Hadir.</x-slot>

    <x-kalender-bulan
        :bulan="$bulan"
        :sel="$sel"
        :ket="$ket"
        ket-view="filament.absensi.kalender.ket-belum-diisi"
        :ket-data="['bisaMengisi' => $bisaMengisi]"
        :maks="$maks"
        satuan="kelas"
        judul="Absensi yang belum diisi"
        :legenda="[['huruf' => '2', 'warna' => 'peringatan', 'teks' => 'Jumlah kelas yang belum diisi']]"
    >
        @if ($jumlah === 0)
            <p class="kalbln-redup" data-kosong>Semua absensi bulan ini sudah terisi.</p>
        @else
            <h3 style="margin: 0; font-weight: 700;">{{ $jumlah }} isian belum disimpan bulan ini</h3>
            <p class="kalbln-redup">Ketuk tanggal bernomor untuk melihat kelasnya.</p>
        @endif
    </x-kalender-bulan>
</x-filament::section>
