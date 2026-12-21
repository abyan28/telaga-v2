@props(['baris' => []])
@foreach ($baris as $label => $nilai)
{{ $label }}: {{ $nilai }}
@endforeach
