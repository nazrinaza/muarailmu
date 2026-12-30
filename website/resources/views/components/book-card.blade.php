@props(['book'])
<article class="relative flex flex-col rounded-card border border-divider bg-surface p-3 sm:p-5">
    <x-cover :book="$book" />
    <h3 class="mt-4 line-clamp-3 leading-snug sm:text-lg"><a href="{{ route('books.show', $book->slug) }}" class="after:absolute after:inset-0 hover:underline">{{ $book->title }}</a></h3>
    <div class="mt-auto pt-3">
        <x-price :book="$book" class="text-lg" />
        @if ($book->available() === 0)
            <p class="mt-1 text-sm font-semibold text-danger">Habis buat masa ini</p>
        @elseif ($book->available() <= config('shop.low_stock'))
            <p class="mt-1 text-sm font-semibold text-warning">Tinggal {{ $book->available() }} naskhah</p>
        @endif
    </div>
</article>
