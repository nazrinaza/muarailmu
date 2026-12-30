@props(['article', 'level' => 'h3'])
<article class="relative flex flex-col overflow-hidden rounded-card border border-divider bg-surface">
    @if ($article->coverUrl())<img src="{{ $article->coverUrl() }}" alt="" width="640" height="360" loading="lazy" class="aspect-video w-full object-cover">@endif
    <div class="flex flex-1 flex-col p-5">
        @if ($article->category)<p class="text-sm text-muted">{{ $article->category }}</p>@endif
        <{{ $level }} class="mt-0.5 text-lg leading-snug"><a href="{{ route('articles.show', $article->slug) }}" class="after:absolute after:inset-0 hover:underline">{{ $article->title }}</a></{{ $level }}>
        @if ($article->excerpt)<p class="mt-2 line-clamp-3">{{ $article->excerpt }}</p>@endif
        <p class="mt-auto pt-4 text-sm text-muted">{{ $article->author }}, {{ $article->published_at?->translatedFormat('j F Y') ?? 'belum terbit' }}</p>
    </div>
</article>
