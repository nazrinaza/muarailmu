@php $west = \App\Enums\Region::Barat; @endphp
<x-layout title="Troli" noindex>
    <div class="wrap max-w-4xl! py-12">
        <h1 class="mb-6" style="font-size: var(--t-h2)">Troli</h1>
        <x-notice />
        @if ($cart->lines()->isEmpty())
            <p class="mb-6">Troli anda masih kosong.</p>
            <x-button :href="route('books.index')">Lihat koleksi kitab</x-button>
        @else
            <ul class="divide-y divide-divider border-y border-divider">
                @foreach ($cart->lines() as $line)
                    <li class="flex gap-4 py-5 sm:gap-6">
                        <div class="w-20 shrink-0"><x-cover :book="$line->book" /></div>
                        <div class="flex-1">
                            <a href="{{ route('books.show', $line->book->slug) }}" class="font-heading text-lg text-heading hover:underline">{{ $line->book->title }}</a>
                            <x-price :book="$line->book" class="mt-1" />
                            <div class="mt-3 flex flex-wrap items-center gap-4">
                                <form method="POST" action="{{ route('cart.update') }}" class="flex items-center gap-2">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="book" value="{{ $line->book->id }}">
                                    <label for="q{{ $line->book->id }}" class="text-sm">Kuantiti</label>
                                    <input id="q{{ $line->book->id }}" name="quantity" type="number" min="1" max="{{ config('shop.max_quantity') }}" value="{{ $line->quantity }}" data-autosubmit class="input w-20!">
                                    <noscript><button class="link">Kemas kini</button></noscript>
                                </form>
                                <form method="POST" action="{{ route('cart.update') }}">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="book" value="{{ $line->book->id }}"><input type="hidden" name="quantity" value="0">
                                    <button class="link min-h-11">Keluarkan<span class="sr-only"> {{ $line->book->title }}</span></button>
                                </form>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
            <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xl font-bold text-heading">Jumlah kitab: <x-rm :sen="$cart->subtotal($west)" /></p>
                    <p class="text-sm text-muted">Harga Semenanjung. Kos pos dikira selepas anda pilih negeri.</p>
                </div>
                <x-button :href="route('checkout.show')">Teruskan ke checkout</x-button>
            </div>
        @endif
    </div>
</x-layout>
