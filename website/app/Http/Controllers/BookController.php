<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\Book;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BookController extends Controller
{
    public function home(): View
    {
        return view('pages.home', [
            'books' => Book::published()->latest('published_at')->limit(4)->get(),
            'events' => Event::published()->upcoming()->whereNull('cancelled_at')->withSeats()->limit(3)->get(),
            'articles' => Article::published()->latest('published_at')->limit(3)->get(),
        ]);
    }

    public function index(Request $request): View
    {
        $category = $request->string('kategori')->toString();
        $search = $request->string('cari')->trim()->limit(80, '')->toString();

        $books = Book::published()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->when($search, fn ($query) => $query->whereAny(['title', 'author', 'isbn'], 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->orderBy('title')
            ->paginate(12)
            ->withQueryString();

        return view('pages.books.index', [
            'books' => $books,
            'categories' => Book::published()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category'),
            'category' => $category,
            'search' => $search,
        ]);
    }

    public function show(string $slug): View
    {
        $book = Book::published()->where('slug', $slug)->firstOrFail();

        return view('pages.books.show', [
            'book' => $book,
            'related' => Book::published()->whereKeyNot($book->id)->latest('published_at')->limit(3)->get(),
        ]);
    }
}
