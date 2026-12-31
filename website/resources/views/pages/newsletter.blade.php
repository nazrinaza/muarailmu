@php
    [$title, $text, $button] = [
        'sahkan' => ['Sahkan langganan anda', 'Satu langkah lagi untuk mula menerima buletin Muara Ilmu.', 'Sahkan langganan'],
        'berjaya' => ['Langganan disahkan', 'Terima kasih. Anda akan menerima buletin kami yang seterusnya.', null],
        'luput' => ['Pautan ini tidak sah lagi', 'Pautan pengesahan hanya sah selama 7 hari. Sila isi borang buletin sekali lagi.', null],
        'berhenti' => ['Berhenti melanggan?', 'Anda tidak akan menerima buletin lagi. Emel tentang pesanan dan pendaftaran program tetap dihantar.', 'Ya, berhenti melanggan'],
        'dihentikan' => ['Anda sudah berhenti melanggan', 'Buletin tidak akan dihantar lagi ke emel ini. Anda boleh melanggan semula pada bila-bila masa.', null],
    ][$state];
@endphp
<x-layout :title="$title" noindex>
    <div class="wrap max-w-2xl py-16 lg:py-24">
        <h1 style="font-size: var(--t-h2)">{{ $title }}</h1>
        <p class="mt-4">{{ $text }}</p>
        <div class="mt-8">
            @if ($button)
                <form method="POST" action="{{ request()->fullUrl() }}">@csrf<x-button type="submit">{{ $button }}</x-button></form>
            @else
                <x-button :href="$state === 'luput' ? route('home').'#buletin' : route('home')">{{ $state === 'luput' ? 'Isi semula borang' : 'Ke laman utama' }}</x-button>
            @endif
        </div>
    </div>
</x-layout>
