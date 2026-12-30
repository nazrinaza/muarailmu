<x-mail::message>
# Kitab anda dalam perjalanan

Pesanan **{{ $order->number }}** sudah dihantar.

@if ($order->tracking_number)
{{ $order->courier }}, nombor penjejakan: **{{ $order->tracking_number }}**
@endif

<x-mail::button :url="$order->publicUrl()">
Lihat pesanan
</x-mail::button>

{{ config('shop.legal_name') }}
</x-mail::message>
