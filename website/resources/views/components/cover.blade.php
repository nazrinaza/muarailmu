@props(['book', 'eager' => false])
@if ($book->coverUrl())
    <img src="{{ $book->coverUrl() }}" alt="Kulit kitab {{ $book->title }}" width="640" height="910" loading="{{ $eager ? 'eager' : 'lazy' }}" {{ $attributes->class('aspect-[7/10] w-full rounded-md object-cover') }}>
@else
    <div {{ $attributes->class('grid aspect-[7/10] w-full place-content-center rounded-md bg-deep p-4 text-center font-heading text-xl text-heading-on-brand') }}>{{ $book->title }}</div>
@endif
