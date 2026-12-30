<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Book;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class ArticleController extends Controller
{
    public function index(Request $request): View
    {
        $category = $request->string('kategori')->toString();

        return view('pages.articles.index', [
            'articles' => Article::published()->when($category, fn ($query) => $query->where('category', $category))->latest('published_at')->paginate(12)->withQueryString(),
            'categories' => Article::published()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'category' => $category,
        ]);
    }

    public function show(Request $request, string $slug): View
    {
        $article = Article::with(['book', 'event'])->where('slug', $slug)->firstOrFail();

        abort_unless($article->isPublished() || $request->user()?->can('view', $article), 404); // staf boleh pratonton draf

        return view('pages.articles.show', [
            'article' => $article,
            'preview' => ! $article->isPublished(),
            // Kitab atau program yang ditarik balik selepas artikel terbit tidak dipaparkan.
            'book' => $article->book_id ? Book::published()->find($article->book_id) : null,
            'event' => $article->event_id ? Event::published()->withSeats()->find($article->event_id) : null,
            'related' => Article::published()->whereKeyNot($article->id)
                ->when($article->category, fn ($query, $category) => $query->orderByRaw('case when category = ? then 0 else 1 end', [$category]))
                ->latest('published_at')->limit(3)->get(),
        ]);
    }

    public function feed(): Response
    {
        return response()->view('feeds.articles', ['articles' => Article::published()->latest('published_at')->limit(20)->get()])
            ->header('Content-Type', 'application/rss+xml; charset=utf-8');
    }

    public function sitemap(): Response
    {
        return response()->view('feeds.sitemap', [
            'pages' => collect(['home', 'books.index', 'events.index', 'articles.index', 'about', 'contact'])->map(fn (string $name) => route($name)),
            'books' => Book::published()->get(['slug', 'updated_at']),
            'events' => Event::published()->upcoming()->get(['slug', 'updated_at', 'starts_at']),
            'articles' => Article::published()->get(['slug', 'updated_at']),
        ])->header('Content-Type', 'application/xml; charset=utf-8');
    }
}
