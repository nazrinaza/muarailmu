<x-layout title="Membuka halaman bayaran" noindex>
    <div class="wrap max-w-xl! py-24 text-center">
        <h1 class="text-2xl">Membuka halaman bayaran</h1>
        <p class="mt-3 mb-8">{{ $payable->number }}, <x-rm :sen="$payable->total_sen" />. Jika halaman tidak bertukar, tekan butang di bawah.</p>
        <form method="POST" action="{{ $url }}" data-pay-form>
            @foreach ($fields as $name => $value)<input type="hidden" name="{{ $name }}" value="{{ $value }}">@endforeach
            <x-button type="submit">Teruskan</x-button>
        </form>
    </div>
</x-layout>
