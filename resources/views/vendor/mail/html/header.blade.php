@props(['url'])
@php($logo = app(\App\Support\Pengaturan::class)->urlLogoEmail())
<tr>
<td class="header" align="center" bgcolor="#0e6b63" style="background-color: #0e6b63; padding: 28px 16px 24px; text-align: center;">
<table align="center" cellpadding="0" cellspacing="0" role="presentation" style="margin: 0 auto;">
<tr>
<td align="center" width="72" height="72" bgcolor="#ffffff" style="width: 72px; height: 72px; background-color: #ffffff; border-radius: 36px; text-align: center; vertical-align: middle;">
<a href="{{ $url }}" style="display: block; text-decoration: none;"><img src="{{ $logo }}" alt="Logo sekolah" width="52" height="52" style="width: 52px; height: 52px; display: block; margin: 0 auto; border: 0;"></a>
</td>
</tr>
</table>
<div style="margin-top: 14px; color: #ffffff; font-size: 20px; font-weight: bold; line-height: 1.3;">{{ $slot }}</div>
<div style="margin-top: 4px; color: #e6f2ef; font-size: 13px; line-height: 1.4;">Sistem Administrasi Sekolah TELAGA</div>
</td>
</tr>
