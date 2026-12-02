@props([
    'anak' => [],        {{-- tiap item: id, nama, kelas --}}
    'terpilih' => null,  {{-- id anak yang sedang dipilih --}}
    'aksi' => 'pilihAnak', {{-- aksi Livewire yang menerima id anak --}}
])
{{-- Pemilih anak di bagian atas Beranda portal wali. Wali dengan satu anak melihat nama anak tanpa pilihan. --}}
@php
    $anakAktif = collect($anak)->firstWhere('id', $terpilih) ?? collect($anak)->first();
@endphp
@if ($anakAktif)
    @if (count($anak) === 1)
        <div {{ $attributes->class('flex items-center gap-3') }}>
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-utama-muda font-bold text-utama-teks" aria-hidden="true">{{ mb_substr($anakAktif['nama'], 0, 1) }}</span>
            <div class="min-w-0">
                <p class="truncate font-semibold text-tinta">{{ $anakAktif['nama'] }}</p>
                <p class="truncate text-sm text-redup">{{ $anakAktif['kelas'] ?? '' }}</p>
            </div>
        </div>
    @else
        <div {{ $attributes->class('relative') }} x-data="{ buka: false }" x-on:keydown.escape.window="buka = false" x-on:click.outside="buka = false">
            <button
                type="button"
                x-on:click="buka = ! buka"
                x-bind:aria-expanded="buka"
                aria-haspopup="listbox"
                class="transisi-warna flex min-h-14 w-full items-center gap-3 rounded-kartu border border-garis bg-permukaan px-3 text-left hover:bg-permukaan-2"
            >
                <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-utama-muda font-bold text-utama-teks" aria-hidden="true">{{ mb_substr($anakAktif['nama'], 0, 1) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-semibold text-tinta">{{ $anakAktif['nama'] }}</span>
                    <span class="block truncate text-sm text-redup">{{ $anakAktif['kelas'] ?? '' }}</span>
                </span>
                <x-heroicon-o-chevron-up-down class="size-5 shrink-0 text-redup" aria-hidden="true" />
            </button>

            <ul
                x-show="buka"
                x-cloak
                x-transition.opacity.duration.200ms
                role="listbox"
                aria-label="Pilih anak"
                class="absolute inset-x-0 z-40 mt-2 overflow-hidden rounded-kartu border border-garis bg-permukaan shadow-xl"
            >
                @foreach ($anak as $item)
                    <li role="option" aria-selected="{{ $item['id'] === $anakAktif['id'] ? 'true' : 'false' }}">
                        <button
                            type="button"
                            wire:click="{{ $aksi }}({{ $item['id'] }})"
                            x-on:click="buka = false"
                            class="transisi-warna flex min-h-14 w-full items-center gap-3 px-3 text-left hover:bg-permukaan-2"
                        >
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-tinta">{{ $item['nama'] }}</span>
                                <span class="block truncate text-sm text-redup">{{ $item['kelas'] ?? '' }}</span>
                            </span>
                            @if ($item['id'] === $anakAktif['id'])
                                <x-heroicon-o-check class="size-5 shrink-0 text-utama-teks" aria-hidden="true" />
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endif
