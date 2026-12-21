{{-- Rekap dan kalender bulanan milik pegawai sendiri di halaman Absen Saya (spec 8.2 dan 14.19). --}}
<x-filament::section icon="lucide-history" data-halaman="absensi-saya">
    <x-slot name="heading">Absensi Saya per Bulan</x-slot>
    <x-slot name="afterHeader"><x-aksi-kartu /></x-slot>

    <div style="display: flex; flex-direction: column; gap: 1rem;">
        <dl class="text-sm" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(8rem, 1fr)); gap: 0.75rem;" data-rekap-saya>
            @foreach ($angka as $label => $nilai)
                <div>
                    <dt class="text-gray-500 dark:text-gray-400">{{ $label }}</dt>
                    <dd class="text-lg font-bold tabular-nums">{{ $nilai }}</dd>
                </div>
            @endforeach
        </dl>

        <x-kalender-bulan
            :bulan="$bulan"
            :sel="$sel"
            :ket="$ket"
            ket-view="filament.absensi.kalender.ket-pegawai"
            :maks="$maks"
            judul="Absensi saya"
            :legenda="\App\Support\Kalender\KalenderPegawai::legenda($jenis)"
        >
            <h3 style="margin: 0; font-weight: 700;">Pilih tanggal</h3>
            <p class="kalbln-redup" data-kosong>Ketuk tanggal untuk melihat jam masuk, jam pulang, dan tandanya.</p>
        </x-kalender-bulan>
    </div>
</x-filament::section>
