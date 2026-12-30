<x-layout title="Hubungi Kami">
    <div class="wrap prose-shop py-12 lg:py-16" style="max-width: var(--w-page)">
        <h1 class="mb-6" style="font-size: var(--t-h2)">Hubungi Kami</h1>
        @if (config('shop.whatsapp'))<p>WhatsApp: <a href="https://wa.me/{{ config('shop.whatsapp') }}">+{{ config('shop.whatsapp') }}</a></p>@endif
        @if (config('shop.email'))<p>Emel: <a href="mailto:{{ config('shop.email') }}">{{ config('shop.email') }}</a></p>@endif
        @if (! config('shop.whatsapp') && ! config('shop.email'))<p>Butiran hubungan akan dikemas kini tidak lama lagi.</p>@endif
        <p>Untuk pertanyaan pesanan, sertakan nombor pesanan anda.</p>
        <p class="text-muted">{{ config('shop.legal_name') }}<br>No. SSM {{ config('shop.registration') }}</p>
    </div>
</x-layout>
