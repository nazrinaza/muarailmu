@props(['book'])
<p {{ $attributes->class('font-bold text-heading') }}><x-rm :sen="$book->price_west_sen" /></p>
@if ($book->price_east_sen !== $book->price_west_sen)
    <p class="text-sm text-muted">Sabah/Sarawak <x-rm :sen="$book->price_east_sen" /></p>
@endif
