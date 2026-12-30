{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0" xmlns:atom="http://www.w3.org/2005/Atom"><channel>
<title>Artikel Muara Ilmu</title><link>{{ route('articles.index') }}</link><description>Tulisan ilmu daripada Muara Ilmu.</description><language>ms</language>
<atom:link href="{{ route('articles.feed') }}" rel="self" type="application/rss+xml"/>
@foreach ($articles as $article)
<item><title>{{ $article->title }}</title><link>{{ route('articles.show', $article->slug) }}</link><guid>{{ route('articles.show', $article->slug) }}</guid><pubDate>{{ $article->published_at->toRssString() }}</pubDate><description>{{ $article->excerpt }}</description></item>
@endforeach
</channel></rss>
