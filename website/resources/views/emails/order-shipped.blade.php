<x-mail::message :preheader="'Pesanan '.$order->number.' sudah dihantar.'">
<span class="status status-info">Dihantar</span>

# Kitab anda dalam perjalanan

Pesanan **{{ $order->number }}** sudah dihantar.

@if ($order->tracking_number)
<x-mail::panel>
**Kurier:** {{ $order->courier }}<br>
**Nombor penjejakan:** {{ $order->tracking_number }}
</x-mail::panel>
@endif

<x-mail::button :url="$order->publicUrl()">
Lihat pesanan
</x-mail::button>
</x-mail::message>
