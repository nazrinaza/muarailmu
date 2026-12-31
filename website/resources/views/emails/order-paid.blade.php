<x-mail::message :preheader="'Pesanan '.$order->number.' sedang disediakan.'">
<span class="status status-success">Bayaran diterima</span>

# Terima kasih, {{ $order->buyer_name }}

Bayaran untuk pesanan **{{ $order->number }}** sudah diterima. Kami sedang menyediakan kitab anda.

<x-mail::table>
| Kitab | Kuantiti | Harga |
|:--|:-:|--:|
@foreach ($order->items as $item)
| {{ str_replace('|', '/', $item->title) }} | {{ $item->quantity }} | RM{{ \App\Services\SecurePay::toRinggit($item->unit_price_sen * $item->quantity) }} |
@endforeach
| Pos | | RM{{ \App\Services\SecurePay::toRinggit($order->shipping_sen) }} |
| **Jumlah** | | **RM{{ \App\Services\SecurePay::toRinggit($order->total_sen) }}** |
</x-mail::table>

<x-mail::button :url="$order->publicUrl()">
Lihat pesanan
</x-mail::button>

@if ($order->hasReceipt())
[Muat turun resit (PDF)]({{ $order->receiptUrl() }})
@endif
</x-mail::message>
