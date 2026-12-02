@props(['judul' => null])
{{-- Kartu biasa: permukaan putih (atau gelap) dengan garis tepi dan sudut 16-20 px. --}}
<section {{ $attributes->class('rounded-kartu border border-garis bg-permukaan p-5') }}>
    @if ($judul)
        <h2 class="mb-3 text-base font-semibold text-tinta">{{ $judul }}</h2>
    @endif

    {{ $slot }}
</section>
