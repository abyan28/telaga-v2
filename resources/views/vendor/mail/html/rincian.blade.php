@props(['baris' => []])
<table class="rincian" width="100%" cellpadding="0" cellspacing="0" role="presentation" style="margin: 20px 0; background-color: #f3eee4; border: 1px solid #e4ddcf; border-radius: 10px;">
@foreach ($baris as $label => $nilai)
<tr>
<td width="38%" valign="top" style="padding: 10px 8px 10px 16px; color: #6b6558; font-size: 14px; line-height: 1.5;@if (! $loop->first) border-top: 1px solid #e4ddcf;@endif">{{ $label }}</td>
<td valign="top" style="padding: 10px 16px 10px 8px; color: #1f1b13; font-size: 14px; font-weight: bold; line-height: 1.5; text-align: right; word-break: break-word;@if (! $loop->first) border-top: 1px solid #e4ddcf;@endif">{{ $nilai }}</td>
</tr>
@endforeach
</table>
