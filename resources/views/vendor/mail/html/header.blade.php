@props(['url'])
@php($logo = app(\App\Support\Pengaturan::class)->urlLogo())
<tr>
<td class="header">
<a href="{{ $url }}" style="display: inline-block;">
@if ($logo !== null)
<img src="{{ $logo }}" class="logo" alt="Logo sekolah"><br>
@endif
{{ $slot }}
</a>
</td>
</tr>
