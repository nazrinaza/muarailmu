<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Mail\OrderPaid;
use App\Mail\OrderShipped;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Tindakan staf ke atas pesanan. Setiap langkah menyemak status semasa selepas mengunci baris. */
final class AdvanceOrder
{
    public function __construct(private OrderStock $stock) {}

    public function accept(Order $order, string $note): void
    {
        $this->run($order, [OrderStatus::PerluSemakan], function (Order $order) use ($note): void {
            if (! $this->stock->take($order)) {
                throw ValidationException::withMessages(['staff_note' => 'Stok tidak mencukupi. Tambah stok atau pulangkan bayaran.']);
            }

            $order->update(['status' => OrderStatus::Dibayar, 'staff_note' => $note]);
            DB::afterCommit(fn () => Mail::to($order->buyer_email)->queue(new OrderPaid($order)));
        });
    }

    public function process(Order $order): void
    {
        $this->run($order, [OrderStatus::Dibayar], fn (Order $order) => $order->update(['status' => OrderStatus::Diproses]));
    }

    public function ship(Order $order, ?string $courier, ?string $tracking): void
    {
        $this->run($order, [OrderStatus::Dibayar, OrderStatus::Diproses], function (Order $order) use ($courier, $tracking): void {
            $order->update(['status' => OrderStatus::Dihantar, 'courier' => $courier, 'tracking_number' => $tracking]);
            DB::afterCommit(fn () => Mail::to($order->buyer_email)->queue(new OrderShipped($order)));
        });
    }

    public function complete(Order $order): void
    {
        $this->run($order, [OrderStatus::Dihantar], fn (Order $order) => $order->update(['status' => OrderStatus::Selesai]));
    }

    /** Merekod sahaja. Wang dipulangkan secara berasingan melalui SecurePay atau bank. */
    public function refund(Order $order, string $note, bool $restock): void
    {
        $this->run($order, [OrderStatus::PerluSemakan, ...OrderStatus::paid()], function (Order $order) use ($note, $restock): void {
            $this->stock->release($order, $restock);
            $order->update(['status' => OrderStatus::Dipulangkan, 'staff_note' => $note]);
        });
    }

    private function run(Order $order, array $from, callable $change): void
    {
        DB::transaction(function () use ($order, $from, $change): void {
            $locked = Order::lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->status, $from, true)) {
                throw ValidationException::withMessages(['status' => 'Status pesanan sudah berubah. Muat semula halaman.']);
            }

            $change($locked);
        });
    }
}
