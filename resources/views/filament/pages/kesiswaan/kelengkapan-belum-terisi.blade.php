{{-- Kolom Belum Terisi di Kelengkapan Data (Task 14.23): baris Diisi Sekolah dan Diisi Wali, paling banyak tiga isian per baris, sisanya dapat dibuka. --}}
@php
    $kelompok = $getState() ?? [];
    $maks = \App\Filament\Pages\Kesiswaan\KelengkapanData::MAKS_ISIAN_TAMPIL;
    $judul = ['sekolah' => 'Diisi Sekolah', 'wali' => 'Diisi Wali'];
@endphp
<div class="flex flex-col gap-1.5 px-3 py-3" data-belum-terisi>
    @foreach ($judul as $oleh => $label)
        @php $isian = $kelompok[$oleh] ?? []; @endphp
        @if ($isian !== [])
            <div class="flex items-start gap-2" x-data="{ buka: false }" data-oleh="{{ $oleh }}">
                <span @class([
                    'w-24 shrink-0 pt-0.5 text-xs font-semibold',
                    'text-primary-700 dark:text-primary-300' => $oleh === 'sekolah',
                    'text-warning-700 dark:text-warning-300' => $oleh === 'wali',
                ])>{{ $label }}</span>
                <span class="flex min-w-0 flex-wrap gap-1.5">
                    @foreach ($isian as $satu)
                        <span
                            @if ($loop->index >= $maks) x-show="buka" x-cloak x-transition.opacity.duration.150ms @endif
                            @class([
                                'inline-flex h-6 items-center rounded-md px-2 text-xs font-medium',
                                'bg-gray-100 text-gray-800 dark:bg-white/10 dark:text-gray-200' => ! $satu['nisn'],
                                'border border-dashed border-warning-400 bg-warning-50 text-warning-800 dark:border-warning-500/50 dark:bg-warning-500/10 dark:text-warning-300' => $satu['nisn'],
                            ])
                        >{{ $satu['nama'] }}</span>
                    @endforeach
                    @if (count($isian) > $maks)
                        <button type="button" x-on:click.stop="buka = ! buka" class="inline-flex h-6 items-center rounded-md bg-primary-50 px-2 text-xs font-semibold text-primary-700 transition duration-150 hover:bg-primary-100 active:scale-95 focus-visible:outline-2 focus-visible:outline-primary-600 dark:bg-primary-500/15 dark:text-primary-300 dark:hover:bg-primary-500/25" x-bind:aria-expanded="buka.toString()">
                            <span x-show="! buka">+{{ count($isian) - $maks }} lainnya</span>
                            <span x-show="buka" x-cloak>Ringkas</span>
                        </button>
                    @endif
                </span>
            </div>
        @endif
    @endforeach
</div>
