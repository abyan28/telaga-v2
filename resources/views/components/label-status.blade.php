@props([
    'warna' => 'netral',   {{-- bahaya (merah) | peringatan (kuning) | sukses (hijau) | netral (abu-abu) --}}
])
{{-- Label status. Selalu berisi teks, warna tidak pernah berdiri sendiri (ui-ux bagian 2). --}}
@php
    $kelas = match ($warna) {
        'bahaya' => 'bg-bahaya-muda text-bahaya',
        'peringatan' => 'bg-peringatan-muda text-peringatan-teks',
        'sukses' => 'bg-sukses-muda text-sukses-teks',
        default => 'bg-permukaan-2 text-redup',
    };
@endphp
<span {{ $attributes->class(['inline-flex items-center rounded-label px-2.5 py-1 text-xs font-semibold', $kelas]) }}>{{ $slot }}</span>
