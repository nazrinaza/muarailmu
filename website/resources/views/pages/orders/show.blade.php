@php
    use App\Enums\OrderStatus as S;
    $pending = $order->status === S::MenungguBayaran;
    // Kembali daripada Cancel, tamat masa atau bayaran ditolak. Kod 99 juga sampai ke sini, jadi jangan kata "gagal".
    $unfinished = $order->canBePaid() && request()->query('bayaran') === 'belum';
    [$heading, $message] = match ($order->status) {
        S::MenungguBayaran => $unfinished
            ? ['Bayaran belum selesai', 'Kami belum menerima bayaran untuk pesanan ini. Kitab ditahan untuk anda sehingga '.$order->expires_at->translatedFormat('g.i A').'. Jika wang sudah ditolak daripada akaun bank anda, jangan bayar lagi dan hubungi kami.']
            : ['Kami sedang mengesahkan bayaran anda', 'Jika anda sudah membayar, pengesahan biasanya mengambil masa beberapa saat. Jangan bayar sekali lagi sebelum menyemak akaun bank anda.'],
        S::PerluSemakan => ['Bayaran diterima dan sedang disemak', 'Pasukan kami akan menyemak pesanan ini dan menghubungi anda.'],
        S::Dibayar, S::Diproses => ['Terima kasih, bayaran diterima', 'Kami sedang menyediakan kitab anda. Emel pengesahan dihantar ke '.$order->buyer_email.'.'],
        S::Dihantar => ['Kitab dalam perjalanan', $order->tracking_number ? "Penghantaran: {$order->courier}, nombor penjejakan {$order->tracking_number}." : 'Pesanan anda sudah dihantar.'],
        S::Selesai => ['Pesanan selesai', 'Semoga kitab ini bermanfaat.'],
        S::Luput => ['Tempoh pesanan sudah tamat', 'Pesanan ini tidak dibayar dalam masa yang diberikan. Anda boleh membuat pesanan baharu.'],
        S::Dipulangkan => ['Pesanan dipulangkan', 'Hubungi kami jika ada pertanyaan tentang pemulangan wang.'],
    };
@endphp
<x-layout title="Pesanan {{ $order->number }}" noindex>
    <div class="wrap max-w-3xl! py-12" @if ($pending) data-pending="{{ $order->number }}" @endif>
        <x-notice />
        <p class="text-muted">Pesanan {{ $order->number }}</p>
        <h1 class="mt-1" style="font-size: var(--t-h2)">{{ $heading }}</h1>
        <p class="mt-3" role="status">{{ $message }}</p>
        <div class="no-print mt-6 flex flex-wrap gap-3">
            @if ($unfinished)
                <x-button :href="URL::signedRoute('orders.pay', $order)">Bayar sekarang</x-button>
                <x-button :href="route('contact')" variant="outline">Hubungi kami</x-button>
            @elseif ($pending)
                <x-button :href="request()->fullUrl()">Semak lagi</x-button>
                @if ($order->canBePaid())<x-button :href="URL::signedRoute('orders.pay', $order)" variant="outline">Belum bayar? Bayar sekarang</x-button>@endif
            @elseif ($order->hasReceipt())
                <x-button :href="$order->receiptUrl()">Muat turun resit (PDF)</x-button>
                <x-button variant="outline" data-print>Cetak resit</x-button>
            @elseif ($order->status === S::Luput)
                <x-button :href="route('books.index')">Lihat kitab</x-button>
            @else
                <x-button :href="route('contact')" variant="outline">Hubungi kami</x-button>
            @endif
        </div>
        <section class="mt-10 rounded-card border border-divider bg-surface p-6">
            <h2 class="mb-4 text-xl">{{ $order->paid_at ? 'Resit' : 'Butiran pesanan' }}</h2>
            <ul class="grid gap-3">
                @foreach ($order->items as $item)<li class="flex justify-between gap-4"><span>{{ $item->title }} <span class="text-muted">x {{ $item->quantity }}</span></span><span class="shrink-0"><x-rm :sen="$item->unit_price_sen * $item->quantity" /></span></li>@endforeach
            </ul>
            <dl class="mt-5 grid gap-2 border-t border-divider pt-5">
                <div class="flex justify-between"><dt>{{ $order->delivery_method === 'pos' ? "Pos ke {$order->state}" : 'Ambil sendiri' }}</dt><dd><x-rm :sen="$order->shipping_sen" /></dd></div>
                <div class="flex justify-between text-lg font-bold text-heading"><dt>Jumlah</dt><dd><x-rm :sen="$order->total_sen" /></dd></div>
                @if ($order->paid_at)<div class="flex justify-between"><dt>Dibayar pada</dt><dd>{{ $order->paid_at->translatedFormat('j F Y, g:i A') }}</dd></div>@endif
            </dl>
            <p class="mt-6 text-sm text-muted">{{ config('shop.legal_name') }}, No. SSM {{ config('shop.registration') }}</p>
        </section>
    </div>
</x-layout>
