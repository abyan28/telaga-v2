{{-- Rekap absensi pegawai satu bulan (spec 8.2). --}}
@php $bagian = $laporan['bagian'][0]; @endphp
<x-filament::section icon="lucide-chart-no-axes-column" data-halaman="rekap-pegawai">
    <x-slot name="heading">{{ $laporan['judul'] }} · {{ $bagian['judul'] }}</x-slot>
    <x-slot name="afterHeader"><x-aksi-kartu /></x-slot>
    <x-slot name="description">{{ $laporan['saringan'][1] }}</x-slot>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                    @foreach ($bagian['kolom'] as $i => $kolom)
                        <th class="py-2 {{ $i === 0 ? 'pe-3 text-start' : 'px-2 text-end' }}">{{ $kolom }}</th>
                    @endforeach
                    <th class="py-2 ps-2 text-end">Rincian</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bagian['baris'] as $urutan => $baris)
                    <tr class="border-b border-gray-100 dark:border-white/5" data-baris="pegawai">
                        @foreach ($baris as $i => $nilai)
                            <td class="py-2 {{ $i === 0 ? 'pe-3 font-medium whitespace-nowrap' : 'px-2 text-end tabular-nums' }}">{{ $nilai }}</td>
                        @endforeach
                        <td class="py-2 ps-2 text-end">
                            <x-filament::button size="xs" color="gray" icon="lucide-calendar-days" wire:click="mountAction('kalenderPegawai', { pegawai: {{ $idPegawai[$urutan] }} })" data-aksi="kalender-pegawai">Kalender</x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr><td class="py-2 text-gray-500 dark:text-gray-400" colspan="{{ count($bagian['kolom']) + 1 }}" data-kosong>Belum ada pegawai wajib absen.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-filament::section>
