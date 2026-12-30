<?php

namespace App\Actions;

use App\Models\Book;

final class ReserveStock
{
    /** Satu UPDATE bersyarat: dua checkout serentak tidak boleh ambil naskhah yang sama. */
    public function handle(Book $book, int $quantity): bool
    {
        return Book::whereKey($book->id)
            ->whereRaw('stock - stock_reserved >= ?', [$quantity])
            ->increment('stock_reserved', $quantity) === 1;
    }
}
