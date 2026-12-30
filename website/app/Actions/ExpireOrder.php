<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

final class ExpireOrder
{
    public function __construct(private OrderStock $stock) {}

    public function handle(int $orderId): void
    {
        DB::transaction(function () use ($orderId): void {
            $order = Order::lockForUpdate()->find($orderId);

            if (! $order || $order->status !== OrderStatus::MenungguBayaran || $order->expires_at->isFuture()) {
                return; // callback sampai dahulu
            }

            $this->stock->release($order);
            $order->update(['status' => OrderStatus::Luput]);
        });
    }
}
