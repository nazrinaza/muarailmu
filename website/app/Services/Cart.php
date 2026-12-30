<?php

namespace App\Services;

use App\Enums\Region;
use App\Models\Book;
use Illuminate\Support\Collection;

/** Troli dalam sesi: hanya ID dan kuantiti. Harga sentiasa datang daripada pangkalan data. */
final class Cart
{
    private const KEY = 'cart';

    private ?Collection $lines = null;

    /** @return Collection<int, object{book: Book, quantity: int}> */
    public function lines(): Collection
    {
        $quantities = session(self::KEY, []);

        return $this->lines ??= Book::published()->findMany(array_keys($quantities))
            ->map(fn (Book $book) => (object) ['book' => $book, 'quantity' => $quantities[$book->id]]);
    }

    public function set(Book $book, int $quantity): void
    {
        $cart = session(self::KEY, []);
        $cart[$book->id] = min($quantity, config('shop.max_quantity'));

        session([self::KEY => array_filter($cart, fn (int $n) => $n > 0)]);
        $this->lines = null;
    }

    public function quantity(Book $book): int
    {
        return session(self::KEY, [])[$book->id] ?? 0;
    }

    public function count(): int
    {
        return array_sum(session(self::KEY, []));
    }

    public function subtotal(Region $region): int
    {
        return $this->lines()->sum(fn ($line) => $line->book->price($region) * $line->quantity);
    }

    /** Null jika ada kitab tanpa berat, kerana kos pos tidak boleh dikira. */
    public function weight(): ?int
    {
        return $this->lines()->contains(fn ($line) => $line->book->weight_g === null)
            ? null
            : $this->lines()->sum(fn ($line) => $line->book->weight_g * $line->quantity);
    }

    public function clear(): void
    {
        session()->forget(self::KEY);
        $this->lines = null;
    }
}
