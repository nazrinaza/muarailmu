@php
    $schema = array_filter([
        '@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $article->title, 'description' => $article->excerpt, 'image' => $article->coverUrl(),
        'datePublished' => $article->published_at?->toIso8601String(), 'dateModified' => $article->updated_at->toIso8601String(),
        'author' => ['@type' => 'Person', 'name' => $article->author], 'publisher' => ['@type' => 'Organization', 'name' => 'Muara Ilmu'],
    ]);
@endphp
<x-layout :title="$article->title" :description="$article->excerpt ?: $article->title" :arabic="$article->hasArabic()" :image="$article->coverUrl()" :noindex="$preview">
    <x-slot:head><script type="application/ld+json">{!! json_encode($schema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES) !!}</script></x-slot:head>
    @if ($preview)<x-preview-notice />@endif
    <article class="wrap py-10 lg:py-16">
        <div class="mx-auto" style="max-width: var(--w-article)">
            <a href="{{ route('articles.index') }}" class="link">Kembali ke Ilmu &amp; Artikel</a>
            @if ($article->category)<p class="mt-6 text-muted">{{ $article->category }}</p>@endif
            <h1 class="mt-1" style="font-size: var(--t-h1, var(--t-h2)); line-height: 1.2">{{ $article->title }}</h1>
            <p class="mt-3 text-muted">{{ $article->author }}, {{ $article->published_at?->translatedFormat('j F Y') ?? 'belum terbit' }}. {{ $article->minutes() }} minit bacaan.</p>
            @if ($article->coverUrl())<img src="{{ $article->coverUrl() }}" alt="" width="1200" height="675" class="mt-8 aspect-video w-full rounded-card object-cover">@endif

            <div class="article mt-8">
                @foreach ($article->body as $block)
                    @switch($block['type'])
                        @case('teks'){!! \App\Support\ArticleHtml::clean($block['data']['html'] ?? '') !!}@break
                        @case('dalil')
                            <figure class="dalil">
                                <p lang="ar" dir="rtl">{{ $block['data']['arabic'] ?? '' }}</p>
                                @if (! empty($block['data']['translation']))<blockquote>{{ $block['data']['translation'] }}</blockquote>@endif
                                <figcaption>{{ $block['data']['source'] ?? '' }}</figcaption>
                            </figure>
                        @break
                        @case('gambar')
                            <figure><img src="{{ Storage::disk('public')->url($block['data']['path'] ?? '') }}" alt="{{ $block['data']['alt'] ?? '' }}" loading="lazy" class="rounded-card">@if (! empty($block['data']['caption']))<figcaption>{{ $block['data']['caption'] }}</figcaption>@endif</figure>
                        @break
                    @endswitch
                @endforeach
            </div>

            @if ($article->references)
                <section class="mt-12 border-t border-divider pt-6"><h2 class="mb-3 text-xl">Rujukan</h2>
                    <ol class="grid list-decimal gap-2 pl-5">@foreach ($article->references as $reference)<li>{{ $reference }}</li>@endforeach</ol></section>
            @endif
            @unless ($preview)<p class="mt-10"><a href="https://wa.me/?text={{ rawurlencode($article->title.' '.route('articles.show', $article->slug)) }}" class="link" rel="noopener" target="_blank">Kongsi melalui WhatsApp</a></p>@endunless
        </div>
    </article>

    @if ($book || $event)
        <section class="border-t border-divider"><div class="wrap grid gap-6 py-12 lg:grid-cols-2">
            @if ($event)<div><h2 class="mb-4 text-xl">Program berkaitan</h2><x-event-card :event="$event" /></div>@endif
            @if ($book)<div><h2 class="mb-4 text-xl">Kitab berkaitan</h2><div class="max-w-52"><x-book-card :book="$book" /></div></div>@endif
        </div></section>
    @endif
    @if ($related->isNotEmpty())
        <section class="border-t border-divider"><div class="wrap py-12"><h2 class="mb-6 text-2xl">Artikel lain</h2>
            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($related as $other) <x-article-card :article="$other" /> @endforeach</div></div></section>
    @endif
    <x-newsletter />
</x-layout>
