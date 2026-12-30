@props(['event'])
@if ($event->fee_sen) <x-rm :sen="$event->fee_sen" /> seorang @else Percuma @endif
