@props(['variant' => 'primary', 'href' => null])

@php
    $classes = [
        'primary' => 'bg-action text-on-action hover:bg-action-hover border-transparent',
        'outline' => 'text-heading border-heading hover:bg-brand hover:text-white',
        'on-brand' => 'text-white border-heading-on-brand hover:bg-deep',
    ][$variant].' inline-flex min-h-11 items-center justify-center gap-2 rounded-control border px-5 font-semibold disabled:opacity-60';
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button'])->class($classes) }}>{{ $slot }}</button>
@endif
