@php
    $schema = [
        '@context' => 'https://schema.org', '@type' => ['Product', 'Book'], 'name' => $book->title,
        'author' => ['@type' => 'Person', 'name' => $book->author], 'isbn' => $book->isbn, 'image' => $book->coverUrl(),
        'offers' => ['@type' => 'Offer', 'priceCurrency' => 'MYR', 'price' => \App\Services\SecurePay::toRinggit($book->price_west_sen),
            'availability' => 'https://schema.org/'.($book->available() ? 'InStock' : 'OutOfStock'), 'url' => url()->current()],
    ];
@endphp
<x-layout :title="$book->title" :description="str($book->synopsis ?? $book->title)->squish()->limit(155)" :arabic="filled($book->title_ar)" :image="$book->coverUrl()">
    <x-slot:head><script type="application/ld+json">{!! json_encode(array_filter($schema), JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!}</script></x-slot:head>
    <div class="wrap py-10 lg:py-16">
        <a href="{{ route('books.index') }}" class="link">Kembali ke Kedai Kitab</a>
        <div class="mt-6 grid gap-10 md:grid-cols-[2fr_3fr] lg:gap-16">
            <div class="mx-auto w-full max-w-sm"><x-cover :book="$book" eager /></div>
            <div>
                @if ($book->title_ar)<p lang="ar" dir="rtl" class="mb-2 text-right" style="font-size: 2rem">{{ $book->title_ar }}</p>@endif
                <h1 style="font-size: var(--t-h2); line-height: 1.2">{{ $book->title }}</h1>
                <p class="mt-2 text-muted">{{ $book->author }}</p>
                <div class="mt-6"><x-price :book="$book" class="text-2xl" /></div>

                @if ($book->available() > 0)
                    <p class="mt-2 font-semibold {{ $book->available() <= config('shop.low_stock') ? 'text-warning' : 'text-success' }}">
                        {{ $book->available() <= config('shop.low_stock') ? "Tinggal {$book->available()} naskhah" : 'Ada stok' }}
                    </p>
                    <form method="POST" action="{{ route('cart.add') }}" class="mt-6 flex items-end gap-3">
                        @csrf
                        <input type="hidden" name="book" value="{{ $book->id }}">
                        <div>
                            <label for="quantity" class="mb-1 block font-semibold">Kuantiti</label>
                            <input id="quantity" name="quantity" type="number" inputmode="numeric" value="1" min="1" max="{{ min($book->available(), config('shop.max_quantity')) }}" class="input w-24">
                        </div>
                        <x-button type="submit">Tambah ke troli</x-button>
                    </form>
                @else
                    <p class="mt-2 font-semibold text-danger">Habis buat masa ini</p>
                @endif

                @if ($book->synopsis)
                    <h2 class="mt-10 mb-3 text-xl">Sinopsis</h2>
                    <div class="font-heading leading-relaxed" style="max-width: var(--w-article)">{!! nl2br(e($book->synopsis)) !!}</div>
                @endif
                <dl class="mt-8 grid max-w-md grid-cols-[auto_1fr] gap-x-8 gap-y-2 border-t border-divider pt-6">
                    @foreach (array_filter(['ISBN' => $book->isbn, 'Halaman' => $book->pages, 'Penerbit' => 'Akademi Muara Ilmu', 'Kategori' => $book->category]) as $term => $value)
                        <dt class="text-muted">{{ $term }}</dt><dd>{{ $value }}</dd>
                    @endforeach
                </dl>
            </div>
        </div>
        @if ($related->isNotEmpty())
            <h2 class="mt-20 mb-6 text-2xl">Kitab lain</h2>
            <div class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4">@foreach ($related as $other) <x-book-card :book="$other" /> @endforeach</div>
        @endif
    </div>
</x-layout>
