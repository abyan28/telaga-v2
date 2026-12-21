@props(['kartu' => [], 'nama' => 'strip'])
{{--
    Strip kartu menyatu (Task 14.11, acuan kartu statistik demo shadcn): beberapa angka ringkas dalam satu bingkai.
    Dipakai Ringkasan, Catatan Kas, Mutasi Akun, dan Laporan Kas. Tiap kartu: judul, nilai (teks dengan tanda + atau −
    bila perlu, agar tidak bergantung warna), ikon Lucide, warna (success, danger, info, warning, atau kosong), dan keterangan.
    Warna teks dipilih lolos kontras axe di mode terang dan gelap.
--}}
@php
    $warna = [
        'success' => ['ikon' => 'bg-success-50 text-success-800 dark:bg-success-500/15 dark:text-success-300', 'nilai' => 'text-success-800 dark:text-success-300'],
        'danger' => ['ikon' => 'bg-danger-50 text-danger-800 dark:bg-danger-500/15 dark:text-danger-300', 'nilai' => 'text-danger-800 dark:text-danger-300'],
        'info' => ['ikon' => 'bg-info-50 text-info-800 dark:bg-info-500/15 dark:text-info-300', 'nilai' => 'text-info-800 dark:text-info-300'],
        'warning' => ['ikon' => 'bg-warning-50 text-warning-800 dark:bg-warning-500/15 dark:text-warning-300', 'nilai' => 'text-warning-800 dark:text-warning-300'],
        '' => ['ikon' => 'bg-gray-100 text-gray-700 dark:bg-white/10 dark:text-gray-300', 'nilai' => 'text-gray-950 dark:text-white'],
    ];
    $jumlah = count($kartu);
    $kolomLebar = [2 => 'xl:grid-cols-2', 3 => 'xl:grid-cols-3', 4 => 'xl:grid-cols-4', 5 => 'xl:grid-cols-5', 6 => 'xl:grid-cols-6'][$jumlah] ?? 'xl:grid-cols-4';
@endphp
<div {{ $attributes->class(['telaga-strip-kartu grid grid-cols-1 gap-px overflow-hidden rounded-xl bg-gray-200 shadow-sm ring-1 ring-gray-950/5 sm:grid-cols-2 dark:bg-white/10 dark:ring-white/10', $kolomLebar]) }} data-strip="{{ $nama }}">
    @foreach ($kartu as $satu)
        @php $gaya = $warna[$satu['warna'] ?? ''] ?? $warna['']; @endphp
        <div @class(['bg-white p-4 dark:bg-gray-900', 'sm:max-xl:last:col-span-2' => $jumlah % 2 === 1]) data-kartu="{{ $satu['kunci'] ?? $loop->index }}" wire:key="{{ $nama }}-{{ $loop->index }}">
            <div class="flex items-center justify-between gap-2">
                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">{{ $satu['judul'] }}</p>
                <span class="flex size-8 shrink-0 items-center justify-center rounded-lg {{ $gaya['ikon'] }}">
                    <x-filament::icon :icon="$satu['ikon'] ?? 'lucide-wallet'" class="size-4" />
                </span>
            </div>
            <p class="mt-1 whitespace-nowrap text-xl font-bold tabular-nums {{ $gaya['nilai'] }}" data-nilai>{{ $satu['nilai'] }}</p>
            @if (! empty($satu['keterangan']))
                <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">{{ $satu['keterangan'] }}</p>
            @endif
        </div>
    @endforeach
</div>
