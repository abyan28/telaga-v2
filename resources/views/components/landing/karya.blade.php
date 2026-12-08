@props(['url'])
{{-- Satu gambar karya anak sebagai hiasan yang bergoyang pelan, tanpa nama anak. --}}
<img src="{{ $url }}" alt="Gambar karya murid" data-karya {{ $attributes->class('goyang size-16 rounded-label bg-white object-contain p-1 shadow-md ring-1 ring-black/10 sm:size-24') }}>
