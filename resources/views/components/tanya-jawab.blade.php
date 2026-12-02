@props(['pertanyaan', 'terbuka' => false])
{{-- Tanya jawab (accordion). Membuka dan menutup halus 300 ms. Susun beberapa dalam satu pembungkus <div class="divide-y divide-garis">. --}}
<div x-data="{ buka: @js($terbuka) }" {{ $attributes->class('border-garis') }}>
    <h3>
        <button
            type="button"
            x-on:click="buka = ! buka"
            x-bind:aria-expanded="buka"
            class="transisi-warna flex min-h-14 w-full items-center justify-between gap-3 py-3 text-left font-semibold text-tinta hover:text-utama-teks"
        >
            {{ $pertanyaan }}
            <x-heroicon-o-chevron-down class="size-5 shrink-0 transition-transform duration-300" x-bind:class="buka && 'rotate-180'" aria-hidden="true" />
        </button>
    </h3>
    <div x-show="buka" x-collapse.duration.300ms x-cloak>
        <div class="pb-4 text-redup">{{ $slot }}</div>
    </div>
</div>
