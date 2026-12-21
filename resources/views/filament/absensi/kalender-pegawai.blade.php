{{-- Isi jendela Kalender per pegawai di Rekap Bulanan (Task 14.19). --}}
<div data-halaman="kalender-pegawai">
    <x-kalender-bulan
        :bulan="$bulan"
        :sel="$sel"
        :ket="$ket"
        ket-view="filament.absensi.kalender.ket-pegawai"
        properti="bulanRincian"
        :maks="$maks"
        judul="Absensi pegawai"
        :legenda="\App\Support\Kalender\KalenderPegawai::legenda($jenis)"
    >
        <h3 style="margin: 0; font-weight: 700;">Pilih tanggal</h3>
        <p class="kalbln-redup" data-kosong>Ketuk tanggal untuk melihat jam masuk, jam pulang, dan tandanya.</p>
    </x-kalender-bulan>
</div>
