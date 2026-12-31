<x-layout title="Ilmu & Artikel" description="Tulisan tentang tasawuf, akhlak dan fiqh daripada Muara Ilmu.">
    <x-slot:head><link rel="alternate" type="application/rss+xml" title="Artikel Muara Ilmu" href="{{ route('articles.feed') }}"></x-slot:head>
    <div class="wrap py-12">
        <h1 style="font-size: var(--t-h2)">Ilmu &amp; Artikel</h1>
        @if ($categories->count() > 1)
            <nav aria-label="Kategori" class="mt-6 flex flex-wrap gap-2">
                @foreach (['' => 'Semua', ...$categories->mapWithKeys(fn ($name) => [$name => $name])] as $value => $label)
                    <a href="{{ route('articles.index', array_filter(['kategori' => $value])) }}" @if ($category === $value) aria-current="true" @endif
                       class="inline-flex min-h-11 items-center rounded-full border border-input px-4 hover:border-heading aria-[current]:border-heading aria-[current]:bg-brand aria-[current]:text-white">{{ $label }}</a>
                @endforeach
            </nav>
        @endif
        @if ($articles->isEmpty())
            <p class="mt-8">Belum ada artikel di sini. @if ($category)<a href="{{ route('articles.index') }}" class="link">Lihat semua artikel</a>@endif</p>
        @else
            <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">@foreach ($articles as $article) <x-article-card :article="$article" level="h2" /> @endforeach</div>
            <div class="mt-10">{{ $articles->links() }}</div>
        @endif
    </div>
    <x-newsletter />
</x-layout>
