<?php

namespace App\Models;

use App\Enums\DeliveryStatus;
use App\Enums\NewsletterStatus;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Newsletter extends Model
{
    use Audited;

    public array $audited = ['subject', 'status'];

    protected $attributes = ['status' => 'draf'];

    protected $fillable = ['subject', 'preheader', 'body', 'status', 'created_by', 'started_at', 'finished_at', 'paused_until'];

    protected function casts(): array
    {
        return ['status' => NewsletterStatus::class, 'started_at' => 'datetime', 'finished_at' => 'datetime', 'paused_until' => 'datetime'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class);
    }

    public function failures(): int
    {
        return $this->deliveries()->where('status', DeliveryStatus::Gagal)->count();
    }
}
