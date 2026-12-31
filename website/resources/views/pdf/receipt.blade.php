@php
    use App\Services\SecurePay;
    $payer = $payable->payer();
@endphp
<!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<title>Resit {{ $payable->number }}</title>
{{-- Dompdf: jadual sahaja, tiada flex atau grid. Warna daripada resources/css/tokens.css. --}}
<style>
@font-face { font-family: 'Literata'; font-weight: normal; src: url('{{ resource_path('fonts/Literata-Medium.ttf') }}') format('truetype'); }
@font-face { font-family: 'Hanken'; font-weight: normal; src: url('{{ resource_path('fonts/HankenGrotesk-Regular.ttf') }}') format('truetype'); }
@font-face { font-family: 'Hanken'; font-weight: bold; src: url('{{ resource_path('fonts/HankenGrotesk-SemiBold.ttf') }}') format('truetype'); }
@page { margin: 16mm 18mm 30mm; }
body { color: #1C2733; font-family: 'Hanken', 'DejaVu Sans', sans-serif; font-size: 10.5pt; line-height: 1.35; margin: 0; }
table { border-collapse: collapse; width: 100%; }
td, th { padding: 0; text-align: left; vertical-align: top; }
/* Jalur emas ialah elemen sendiri: border-bottom meninggalkan garisan biru halus di bawahnya. */
.gold { background: #C8A241; height: 1.2mm; margin: 0 -18mm; }
.band { background: #1F374F; margin: -16mm -18mm 0; padding: 8mm 18mm; }
.band td { vertical-align: middle; }
.band img { width: 47mm; }
.band .title { color: #E9D7AF; font-family: 'Literata', 'DejaVu Serif', serif; font-size: 26pt; line-height: 1; text-align: right; }
.band .number { color: #FFFFFF; padding-top: 3mm; text-align: right; }
.sample { border: 0.4mm solid #A8322A; color: #A8322A; font-weight: bold; margin-top: 7mm; padding: 2.5mm; text-align: center; }
.meta { margin-top: 10mm; }
.meta td { width: 50%; }
.label { color: #56616E; font-size: 9pt; }
.value { padding-bottom: 4mm; }
.items { margin-top: 5mm; }
.items th { border-bottom: 0.5mm solid #1F374F; color: #1F374F; font-weight: bold; padding: 0 3mm 2.5mm 0; }
.items td { border-bottom: 0.2mm solid #E4DBC9; padding: 3mm 3mm 3mm 0; }
.items tr { page-break-inside: avoid; }
.items .num { padding-right: 0; text-align: right; white-space: nowrap; }
.items .qty { text-align: center; }
.items .total td { border-bottom: 0; color: #1F374F; font-size: 14pt; font-weight: bold; padding-top: 5mm; }
.thanks { color: #1F374F; font-family: 'Literata', 'DejaVu Serif', serif; font-size: 13pt; margin-top: 12mm; }
.footer { border-top: 0.2mm solid #E4DBC9; bottom: -18mm; color: #56616E; font-size: 9pt; left: 0; padding-top: 3mm; position: fixed; right: 0; }
.footer .site { color: #7D5F1A; text-align: right; }
</style>
</head>
<body>
<div class="footer">
<table><tr>
<td><strong>{{ config('shop.legal_name') }}</strong><br>No. SSM {{ config('shop.registration') }}</td>
<td class="site">{{ parse_url(config('app.url'), PHP_URL_HOST) }}@if (config('shop.email'))<br>{{ config('shop.email') }}@endif</td>
</tr></table>
</div>

<div class="band">
<table><tr>
<td><img src="{{ public_path('images/logo-emel.png') }}" alt="Muara Ilmu"></td>
<td><div class="title">Resit</div><div class="number">{{ $payable->number }}</div></td>
</tr></table>
</div>
<div class="gold"></div>

@unless (app()->isProduction())
<div class="sample">CONTOH DARIPADA LAMAN UJIAN. TIADA BAYARAN SEBENAR DIBUAT.</div>
@endunless

<table class="meta"><tr>
<td>
<div class="label">Diterima daripada</div>
<div class="value"><strong>{{ $payer['name'] }}</strong><br>{{ $payer['email'] }}<br>{{ $payer['phone'] }}</div>
</td>
<td>
<div class="label">Tarikh bayaran</div>
<div class="value">{{ $payable->paid_at->translatedFormat('j F Y, g.i A') }}</div>
@if ($payment?->reference)
<div class="label">Rujukan SecurePay</div>
<div class="value">{{ $payment->reference }}</div>
@endif
</td>
</tr></table>

<table class="items">
<thead><tr><th>Perkara</th><th class="qty">Kuantiti</th><th class="num">Jumlah (RM)</th></tr></thead>
<tbody>
@foreach ($payable->receiptLines() as [$title, $quantity, $sen])
<tr><td>{{ $title }}</td><td class="qty">{{ $quantity }}</td><td class="num">{{ SecurePay::toRinggit($sen) }}</td></tr>
@endforeach
<tr class="total"><td colspan="2">Jumlah dibayar</td><td class="num">RM{{ SecurePay::toRinggit($payable->total_sen) }}</td></tr>
</tbody>
</table>

<div class="thanks">Terima kasih. Semoga bermanfaat.</div>
</body>
</html>
