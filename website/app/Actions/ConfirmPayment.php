<?php

namespace App\Actions;

use App\Contracts\Payable;
use App\Enums\OrderStatus;
use App\Mail\OrderPaid;
use App\Models\Order;
use App\Models\Registration;
use App\Services\SecurePay;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

final class ConfirmPayment
{
    public function __construct(private OrderStock $stock, private ManageRegistration $registrations) {}

    /** Terima payload yang sudah disahkan (checksum callback atau API status) sahaja. */
    public function handle(array $payload): void
    {
        DB::transaction(function () use ($payload): void {
            $payable = $this->lock((string) ($payload['order_number'] ?? ''));

            if ($payable === null || $payable->paid_at !== null) {
                return; // tidak dikenali, atau callback berulang
            }

            $successful = ($payload['payment_status'] ?? '') === 'true';
            $amount = SecurePay::toSen((string) ($payload['transaction_amount'] ?? $payload['amount'] ?? ''));

            $payable->payments()->create([
                'reference' => $payload['merchant_reference_number'] ?? null,
                'successful' => $successful,
                'amount_sen' => $amount,
                'payload' => Arr::except($payload, ['token', 'checksum']),
            ]);

            // Gagal atau kod 99 (menunggu kelulusan): kekal menunggu sampai
            // dibayar atau luput, supaya pelanggan boleh cuba semula.
            if (! $successful) {
                return;
            }

            $payable instanceof Registration
                ? $this->registrations->paid($payable, $amount)
                : $this->payOrder($payable, $amount);
        }, attempts: 3);
    }

    private function lock(string $number): Order|Registration|null
    {
        if (! str_starts_with($number, Registration::PREFIX.'-')) {
            return Order::where('number', $number)->lockForUpdate()->first();
        }

        $registration = Registration::where('number', $number)->first();

        return $registration ? ManageRegistration::lock($registration) : null;
    }

    private function payOrder(Order $order, ?int $amount): void
    {
        $clean = $order->status === OrderStatus::MenungguBayaran
            && $amount === $order->total_sen
            && $this->stock->take($order);

        $order->update([
            'status' => $clean ? OrderStatus::Dibayar : OrderStatus::PerluSemakan,
            'paid_at' => now(),
        ]);

        if ($clean) {
            DB::afterCommit(fn () => Mail::to($order->buyer_email)->queue(new OrderPaid($order)));
        }
    }

    /** Untuk halaman yang menerima nombor daripada SecurePay. */
    public static function find(string $number): Payable
    {
        return (str_starts_with($number, Registration::PREFIX.'-') ? Registration::query() : Order::query())
            ->where('number', $number)->firstOrFail();
    }
}
