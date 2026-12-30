<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Services\Cart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class CartController extends Controller
{
    public function show(Cart $cart): View
    {
        return view('pages.cart', ['cart' => $cart]);
    }

    public function add(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate(['book' => ['required', 'integer'], 'quantity' => ['integer', 'between:1,'.config('shop.max_quantity')]]);
        $book = Book::published()->findOrFail($data['book']);
        $wanted = $cart->quantity($book) + ($data['quantity'] ?? 1);

        $cart->set($book, min($wanted, $book->available()));

        return $wanted > $book->available()
            ? to_route('cart.show')->withErrors(['cart' => "{$book->title}: hanya {$book->available()} naskhah boleh dibeli sekarang."])
            : to_route('cart.show')->with('status', "{$book->title} ditambah ke troli.");
    }

    public function update(Request $request, Cart $cart): RedirectResponse
    {
        $data = $request->validate(['book' => ['required', 'integer'], 'quantity' => ['required', 'integer', 'between:0,'.config('shop.max_quantity')]]);
        $book = Book::findOrFail($data['book']);
        $cart->set($book, (int) $data['quantity']);

        return to_route('cart.show')->with('status', $data['quantity'] ? 'Kuantiti dikemas kini.' : "{$book->title} dikeluarkan daripada troli.");
    }
}
