@props(['id', 'pesan' => null])
{{-- Pesan galat di bawah isian. Dibacakan pembaca layar saat muncul. --}}
@if ($pesan)
    <p id="{{ $id }}-galat" role="alert" class="mt-1.5 text-sm font-medium text-bahaya">{{ $pesan }}</p>
@endif
