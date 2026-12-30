<?php

namespace App\Console\Commands;

use App\Actions\CheckPayment;
use App\Actions\ExpireOrder;
use App\Actions\ManageRegistration;
use App\Enums\OrderStatus;
use App\Enums\RegistrationStatus;
use App\Models\Order;
use App\Models\Registration;
use Illuminate\Console\Command;
use Throwable;

final class SettleOrders extends Command
{
    protected $signature = 'orders:settle {--check : Semak juga pesanan dan pendaftaran tertangguh yang belum luput}';

    protected $description = 'Semak bayaran tertangguh dengan SecurePay, kemudian luputkan pesanan dan pendaftaran yang tamat tempoh';

    public function handle(CheckPayment $check, ExpireOrder $expire, ManageRegistration $registrations): int
    {
        $cutoff = $this->option('check') ? now()->addMinutes(config('shop.hold_minutes') - 10) : now();

        // Had 20 setiap jenis, supaya satu larian tamat dalam had masa hosting.
        $due = fn (string $model, mixed $status) => $model::where('status', $status)->where('expires_at', '<=', $cutoff)->oldest('expires_at')->limit(20)->get();

        foreach ([...$due(Order::class, OrderStatus::MenungguBayaran), ...$due(Registration::class, RegistrationStatus::MenungguBayaran)] as $payable) {
            try {
                $check->handle($payable);
            } catch (Throwable $e) {
                // API tidak dapat dihubungi. Bayaran yang masuk lewat akan menjadi "perlu semakan".
                report($e);
            }

            $payable instanceof Registration ? $registrations->expire($payable) : $expire->handle($payable->id);
        }

        return self::SUCCESS;
    }
}
