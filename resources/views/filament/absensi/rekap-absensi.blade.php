{{-- Rekap absensi satu kelas per bulan atau semester (spec 6.2). --}}
@if ($laporan === null)
    <x-filament::section icon="lucide-chart-no-axes-column" data-halaman="rekap-absensi">
        <x-slot name="heading">Rekap Absensi</x-slot>
        <p class="text-sm text-gray-600 dark:text-gray-400" data-kosong>Pilih kelas untuk melihat rekapnya.</p>
    </x-filament::section>
@else
    @php $bagian = $laporan['bagian'][0]; @endphp
    <x-filament::section icon="lucide-chart-no-axes-column" data-halaman="rekap-absensi">
        <x-slot name="heading">{{ $laporan['judul'] }} · {{ $bagian['judul'] }}</x-slot>
        <x-slot name="afterHeader"><x-aksi-kartu /></x-slot>
        <x-slot name="description">{{ $laporan['saringan'][1] }}. Hari yang absensinya belum disimpan dihitung Belum diisi.</x-slot>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 dark:border-white/10 dark:text-gray-400">
                        @foreach ($bagian['kolom'] as $i => $kolom)
                            <th class="py-2 {{ $i === 0 ? 'pe-3 text-start' : 'px-2 text-end' }}">{{ $kolom }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bagian['baris'] as $baris)
                        <tr class="border-b border-gray-100 dark:border-white/5" data-baris="murid">
                            @foreach ($baris as $i => $nilai)
                                <td class="py-2 {{ $i === 0 ? 'pe-3 font-medium' : 'px-2 text-end tabular-nums' }}">{{ $nilai }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td class="py-2 text-gray-500 dark:text-gray-400" colspan="6" data-kosong>Belum ada murid atau hari efektif pada periode ini.</td></tr>
                    @endforelse
                </tbody>
                @if ($bagian['jumlah'])
                    <tfoot>
                        <tr class="border-t border-gray-200 font-semibold dark:border-white/10" data-baris="jumlah">
                            @foreach ($bagian['jumlah'] as $i => $nilai)
                                <td class="py-2 {{ $i === 0 ? 'pe-3' : 'px-2 text-end tabular-nums' }}">{{ $nilai }}</td>
                            @endforeach
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </x-filament::section>
@endif
