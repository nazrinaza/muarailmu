@props(['url', 'preheader' => null])
<tr>
<td class="header" align="center">
@if ($preheader)
<div style="display: none; max-height: 0; overflow: hidden; font-size: 1px; line-height: 1px; color: #FAF6EE;">{{ $preheader }}</div>
@endif
<table class="band" align="center" width="570" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="band-cell" align="center" bgcolor="#1F374F">
{{-- PNG, kerana Outlook tidak memaparkan WebP. Teks alt digayakan untuk pembaca yang menyekat gambar. --}}
<a href="{{ $url }}"><img src="{{ asset('images/logo-emel.png') }}" class="logo" width="200" height="140" alt="Muara Ilmu"></a>
</td>
</tr>
</table>
</td>
</tr>
