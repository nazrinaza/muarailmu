<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;

/**
 * Sesuatu yang boleh dibayar melalui SecurePay: pesanan kitab atau yuran program.
 *
 * @property string $number
 * @property int $total_sen
 * @property Carbon|null $paid_at
 */
interface Payable
{
    /** @return array{name: string, email: string, phone: string} */
    public function payer(): array;

    public function paymentDescription(): string;

    public function canBePaid(): bool;

    public function publicUrl(): string;

    public function payments(): MorphMany;
}
