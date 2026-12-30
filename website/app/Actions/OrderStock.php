<?php

namespace App\Actions;

use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use UnderflowException;

/**
 * Pergerakan stok sesuatu pesanan: ditahan, ditolak, dilepas.
 * Panggil hanya dalam transaksi yang sudah mengunci pesanan.
 */
final class OrderStock
{
    /** False jika tempahan sudah dilepas dan stok tidak lagi mencukupi. */
    public function take(Order $order): bool
    {
        if ($order->stock_state === 'ditolak') {
            return true;
        }

        $held = $order->stock_state === 'ditahan';

        try {
            DB::transaction(function () use ($order, $held): void {
                foreach ($order->items->sortBy('book_id') as $item) {
                    $query = Book::withTrashed()->whereKey($item->book_id);

                    $changed = $held
                        ? $query->incrementEach(['stock' => -$item->quantity, 'stock_reserved' => -$item->quantity])
                        : $query->whereRaw('stock - stock_reserved >= ?', [$item->quantity])->decrement('stock', $item->quantity);

                    if ($changed !== 1) {
                        throw new UnderflowException('Stok tidak mencukupi.');
                    }
                }
            });
        } catch (UnderflowException) {
            return false; // semua perubahan stok di atas sudah dibatalkan
        }

        $order->update(['stock_state' => 'ditolak']);

        return true;
    }

    public function release(Order $order, bool $restock = false): void
    {
        $column = match (true) {
            $order->stock_state === 'ditahan' => 'stock_reserved',
            $order->stock_state === 'ditolak' && $restock => 'stock',
            default => null,
        };

        if ($column === null) {
            return;
        }

        foreach ($order->items->sortBy('book_id') as $item) {
            Book::withTrashed()->whereKey($item->book_id)
                ->increment($column, $column === 'stock' ? $item->quantity : -$item->quantity);
        }

        $order->update(['stock_state' => 'dilepas']);
    }
}
