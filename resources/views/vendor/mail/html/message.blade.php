@php($pengaturan = app(\App\Support\Pengaturan::class))
@php($namaSekolah = $pengaturan->namaSekolah() ?: $pengaturan->namaAplikasi())
@php($alamat = preg_replace('/\s*\R\s*/', ', ', (string) $pengaturan->ambil(\App\Enums\Sistem\KunciPengaturan::Alamat)))
@php($nomorBantuan = $pengaturan->nomorBantuan())
<x-mail::layout>
{{-- Kepala: pita hijau berisi logo dan nama sekolah --}}
<x-slot:header>
<x-mail::header :url="config('app.url')">
{{ $namaSekolah }}
</x-mail::header>
</x-slot:header>

{{-- Isi --}}
{!! $slot !!}

{{-- Tautan cadangan --}}
@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset

{{-- Kaki: identitas sekolah, baris bantuan, dan keterangan email otomatis --}}
<x-slot:footer>
<tr>
<td>
<table class="footer" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td align="center" style="padding: 24px 32px 32px; text-align: center; color: #6b6558; font-size: 12px; line-height: 1.6;">
<strong style="color: #3f3a30;">{{ $namaSekolah }}</strong><br>
@if (filled($alamat))
{{ $alamat }}<br>
@endif
@if ($nomorBantuan !== null)
Butuh bantuan? Hubungi sekolah di WhatsApp <a href="https://wa.me/{{ preg_replace('/^0/', '62', $nomorBantuan) }}" style="color: #0e6b63;">{{ $nomorBantuan }}</a><br>
@endif
Email ini dikirim otomatis oleh {{ $pengaturan->namaAplikasi() }}. Mohon tidak membalas email ini.
</td>
</tr>
</table>
</td>
</tr>
</x-slot:footer>
</x-mail::layout>
