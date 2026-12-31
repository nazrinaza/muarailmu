<?php

namespace App\Models;

use App\Contracts\Payable;
use App\Enums\RegistrationStatus;
use App\Models\Concerns\Audited;
use App\Support\ReferenceNumber;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\URL;

class Registration extends Model implements Payable
{
    use Audited;

    public const PREFIX = 'MP';

    public array $audited = ['status', 'staff_note'];

    protected $fillable = [
        'number', 'event_id', 'contact_id', 'name', 'email', 'phone', 'total_sen', 'status', 'expires_at', 'paid_at',
        'attended_at', 'reminded_at', 'staff_note',
    ];

    protected function casts(): array
    {
        return [
            'status' => RegistrationStatus::class, 'expires_at' => 'datetime', 'paid_at' => 'datetime',
            'attended_at' => 'datetime', 'reminded_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }

    public static function newNumber(): string
    {
        return ReferenceNumber::make(self::PREFIX);
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function payer(): array
    {
        return $this->only(['name', 'email', 'phone']);
    }

    public function paymentDescription(): string
    {
        return "Yuran program {$this->number}";
    }

    public function canBePaid(): bool
    {
        return $this->status === RegistrationStatus::MenungguBayaran && $this->expires_at->isFuture();
    }

    public function canCancel(): bool
    {
        // Yuran yang sudah dibayar perlu dipulangkan oleh staf, jadi ia tidak boleh dibatalkan sendiri.
        if ($this->paid_at !== null || ! in_array($this->status, RegistrationStatus::active(), true)) {
            return false;
        }

        return $this->cancelDeadline()->isFuture();
    }

    /** Polisi program: 24 jam sebelum mula, supaya orang seterusnya sempat bersedia. */
    public function cancelDeadline(): CarbonInterface
    {
        return $this->event->starts_at->subHours(24);
    }

    public function publicUrl(bool $unfinished = false): string
    {
        return URL::signedRoute('registrations.show', ['registration' => $this] + ($unfinished ? ['bayaran' => 'belum'] : []));
    }

    public function hasReceipt(): bool
    {
        return $this->paid_at !== null && $this->total_sen > 0 && $this->status === RegistrationStatus::Disahkan;
    }

    public function receiptLines(): array
    {
        return [["Yuran program: {$this->event->title}", 1, $this->total_sen]];
    }

    public function receiptUrl(): string
    {
        return URL::signedRoute('registrations.receipt', $this);
    }
}
