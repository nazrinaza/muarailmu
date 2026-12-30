@props(['title'])
<x-layout :title="$title">
    <div class="wrap py-12 lg:py-16">
        @unless (app()->isProduction())<p class="mb-6 rounded-control border border-warning bg-surface p-4 font-semibold text-warning">Draf: perlu disemak oleh pemilik sebelum laman dilancarkan. Notis ini tidak dipaparkan di produksi.</p>@endunless
        <article class="prose-shop"><h1 class="mb-6" style="font-size: var(--t-h2)">{{ $title }}</h1>{{ $slot }}</article>
    </div>
</x-layout>
