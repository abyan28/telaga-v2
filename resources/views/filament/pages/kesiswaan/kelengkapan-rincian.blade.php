{{-- Rincian per Isian di Kelengkapan Data (Task 14.23): tertutup secara bawaan, klik baris menyaring tabel murid. --}}
@php
    $angka = fn (int $n): string => number_format($n, 0, ',', '.');
    $teratas = array_slice($rincian, 0, 3);
@endphp
<section class="fi-section rounded-xl bg-white shadow-xs ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10" x-data="{ buka: false }" data-kelengkapan-rincian>
    <button type="button" x-on:click="buka = ! buka" x-bind:aria-expanded="buka.toString()" aria-controls="rincian-per-isian" class="flex w-full items-center justify-between gap-4 rounded-xl px-6 py-4 text-start transition duration-150 hover:bg-gray-50 focus-visible:outline-2 focus-visible:outline-primary-600 dark:hover:bg-white/5">
        <span class="min-w-0">
            <span class="flex flex-wrap items-center gap-2">
                <span class="text-base font-semibold text-gray-950 dark:text-white">Rincian per Isian</span>
                <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-xs font-medium text-gray-700 dark:bg-white/10 dark:text-gray-300" data-rincian-jumlah>{{ $rincian === [] ? 'Semua isian terisi' : $angka(count($rincian)).' isian masih kosong' }}</span>
            </span>
            @if ($teratas !== [])
                <span class="mt-1 block text-sm text-gray-600 dark:text-gray-400">
                    Terbanyak kosong: {{ collect($teratas)->map(fn ($i) => $i['nama'].' ('.$angka($i['kosong']).')')->implode(', ') }}.{{ $waliKelas ? ' Dihitung untuk murid kelas '.$namaKelas.' saja.' : '' }}
                </span>
            @endif
        </span>
        <span class="inline-flex shrink-0 items-center gap-1.5 rounded-lg px-2.5 py-1.5 text-sm font-semibold text-primary-700 dark:text-primary-300">
            <span x-text="buka ? 'Tutup' : 'Buka'">Buka</span>
            <x-filament::icon icon="lucide-chevron-down" class="size-4 transition-transform duration-300" x-bind:class="buka && 'rotate-180'" />
        </span>
    </button>

    <div id="rincian-per-isian" x-show="buka" x-collapse.duration.300ms x-cloak class="border-t border-gray-200 dark:border-white/10">
        @if ($rincian === [])
            <p class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">Semua isian wajib sudah terisi.</p>
        @else
            <p class="px-6 pt-3 text-xs text-gray-600 dark:text-gray-400">Klik satu isian untuk menampilkan murid yang isian itu masih kosong.</p>
            <div class="overflow-x-auto px-2 pb-3">
                <table class="w-full min-w-[34rem] text-sm">
                    <thead>
                        <tr class="text-start text-xs text-gray-600 dark:text-gray-400">
                            <th scope="col" class="px-4 py-2 text-start font-medium">Isian</th>
                            <th scope="col" class="px-4 py-2 text-start font-medium">Kelompok</th>
                            <th scope="col" class="px-4 py-2 text-start font-medium">Diisi oleh</th>
                            <th scope="col" class="px-4 py-2 text-end font-medium">Kosong</th>
                            <th scope="col" class="px-4 py-2 text-end font-medium">Terisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rincian as $baris)
                            <tr wire:key="rincian-{{ $baris['kunci'] }}" data-isian="{{ $baris['kunci'] }}" @class([
                                'border-t border-gray-100 dark:border-white/5',
                                'bg-primary-50 dark:bg-primary-500/10' => $dipilih === $baris['kunci'],
                            ])>
                                <td class="px-2 py-1">
                                    <button type="button" wire:click="saringIsian(@js($baris['kunci']))" aria-pressed="{{ $dipilih === $baris['kunci'] ? 'true' : 'false' }}" class="w-full rounded-md px-2 py-1.5 text-start font-medium text-gray-950 transition duration-150 hover:bg-gray-100 hover:text-primary-700 active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-primary-600 dark:text-white dark:hover:bg-white/10 dark:hover:text-primary-300">
                                        {{ $baris['kunci'] === \App\Support\Kesiswaan\KelengkapanMurid::KUNCI_NISN ? 'NISN · menunggu EMIS' : $baris['nama'] }}
                                    </button>
                                </td>
                                <td class="px-4 py-1 text-gray-700 dark:text-gray-300">{{ $baris['kelompok'] }}</td>
                                <td class="px-4 py-1">
                                    <span @class([
                                        'text-xs font-semibold',
                                        'text-primary-700 dark:text-primary-300' => $baris['oleh'] === 'sekolah',
                                        'text-warning-700 dark:text-warning-300' => $baris['oleh'] === 'wali',
                                    ])>{{ $baris['oleh'] === 'wali' ? 'Wali' : 'Sekolah' }}</span>
                                </td>
                                <td class="px-4 py-1 text-end font-semibold tabular-nums {{ $baris['kunci'] === 'nisn' ? 'text-warning-700 dark:text-warning-300' : 'text-danger-700 dark:text-danger-400' }}" data-kosong>{{ $angka($baris['kosong']) }}</td>
                                <td class="px-4 py-1 text-end tabular-nums text-gray-700 dark:text-gray-300" data-terisi>{{ $angka($baris['terisi']) }}<span class="text-gray-500 dark:text-gray-400"> / {{ $angka($baris['berlaku']) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
