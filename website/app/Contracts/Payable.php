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

    /** $unfinished: pembeli kembali tanpa menyelesaikan bayaran. Mengubah ayat sahaja, bukan status. */
    public function publicUrl(bool $unfinished = false): string;

    /** Bayaran sah dan belum dipulangkan atau disemak. */
    public function hasReceipt(): bool;

    /** @return list<array{string, int|null, int}> Perkara, kuantiti, jumlah dalam sen. Jumlahnya sama dengan total_sen. */
    public function receiptLines(): array;

    public function receiptUrl(): string;

    public function payments(): MorphMany;
}
