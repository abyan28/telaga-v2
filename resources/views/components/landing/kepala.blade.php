@props(['isi', 'id' => null, 'kiri' => false])
{{-- Judul bagian dan kalimat pengantarnya dari IsiSitus::judulBagian(). Judul naik per kata (resources/js/landing.js). --}}
<div {{ $attributes->class(['kepala', 'kiri' => $kiri]) }}>
    <h2 @if ($id) id="{{ $id }}" @endif class="pecah">{{ $isi['judul'] }}</h2>
    @if ($isi['pengantar'])
        <p class="m" data-m="naik">{{ $isi['pengantar'] }}</p>
    @endif
    {{ $slot }}
</div>
