@props([
    'jenis' => 'utama',          {{-- utama | kedua | teks | bahaya --}}
    'href' => null,              {{-- jika diisi, tampil sebagai tautan --}}
    'type' => 'button',
    'target' => null,            {{-- pada tombol: nama aksi Livewire yang ditunggu (kosong = semua aksi); pada tautan: target HTML --}}
    'teksMemuat' => 'Memproses...',
])
{{--
    Tombol. Saat aksi Livewire berjalan, tulisan berganti menjadi $teksMemuat dan tombol
    tidak dapat ditekan lagi (ui-ux bagian 4). Area sentuh minimal 44 px. Kelas `tombol-telaga` hanya penanda: di halaman
    masuk (`.latar-masuk`) tombol memakai gaya tebal dan timbul seperti landing page (resources/css/app.css).
--}}
@php
    $kelas = 'tombol-telaga transisi-warna inline-flex min-h-11 items-center justify-center gap-2 rounded-kontrol px-5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60 aria-disabled:cursor-not-allowed aria-disabled:opacity-60 '.match ($jenis) {
        'kedua' => 'border border-garis bg-permukaan text-tinta hover:bg-permukaan-2',
        'teks' => 'text-utama-teks hover:bg-utama-muda',
        'bahaya' => 'border border-transparent bg-bahaya text-di-atas-bahaya hover:opacity-90',
        default => 'border border-transparent bg-utama text-di-atas-utama hover:opacity-90',
    };
@endphp

@if ($href)
    {{-- Pada tautan, `target` berarti target HTML, misalnya `_blank`. --}}
    <a href="{{ $href }}" @if ($target) target="{{ $target }}" @endif {{ $attributes->class($kelas) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" wire:loading.attr="disabled" @if ($target) wire:target="{{ $target }}" @endif {{ $attributes->class($kelas) }}>
        <span wire:loading.remove class="inline-flex items-center gap-2" @if ($target) wire:target="{{ $target }}" @endif>{{ $slot }}</span>
        {{-- Pengubah .inline-flex wajib: tanpa itu Livewire menampilkan span sebagai inline-block dan ikon putar naik ke atas tulisan. --}}
        <span wire:loading.inline-flex @if ($target) wire:target="{{ $target }}" @endif class="items-center gap-2">
            <svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3" />
                <path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round" />
            </svg>
            {{ $teksMemuat }}
        </span>
    </button>
@endif
