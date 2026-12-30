<?php

namespace App\Actions;

use App\Contracts\Payable;
use App\Services\SecurePay;

final class CheckPayment
{
    public function __construct(private SecurePay $securePay, private ConfirmPayment $confirm) {}

    /**
     * Tanya SecurePay dan rekod bayaran yang sudah masuk. Melontar ralat jika API gagal.
     *
     * API hanya melaporkan cubaan terakhir, jadi panggil ini sebelum membuka cubaan
     * baharu. Selepas cubaan baharu dibuka, bayaran yang terdahulu tidak kelihatan lagi.
     */
    public function handle(Payable $payable): void
    {
        if (! $this->securePay->ready() || $this->securePay->simulated()) {
            return;
        }

        $payload = $this->securePay->status($payable);

        if (($payload['payment_status'] ?? null) === 'true') {
            $this->confirm->handle($payload);
        }
    }
}
