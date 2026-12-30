<?php

namespace App\Models;

use App\Enums\EventType;
use App\Enums\RegistrationStatus;
use App\Models\Concerns\Audited;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Event extends Model
{
    use Audited;

    public array $audited = ['title', 'starts_at', 'ends_at', 'venue', 'capacity', 'fee_sen', 'published_at', 'cancelled_at'];

    protected $attributes = ['is_online' => false, 'takes_registration' => true, 'fee_sen' => 0];

    protected $fillable = [
        'title', 'slug', 'type', 'description', 'speaker', 'poster_path', 'starts_at', 'ends_at', 'is_online', 'venue',
        'address', 'online_url', 'takes_registration', 'capacity', 'fee_sen', 'registration_closes_at', 'series_id',
        'published_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'type' => EventType::class, 'is_online' => 'boolean', 'takes_registration' => 'boolean',
            'starts_at' => 'datetime', 'ends_at' => 'datetime', 'registration_closes_at' => 'datetime',
            'published_at' => 'datetime', 'cancelled_at' => 'datetime',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('published_at', '<=', now());
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('ends_at', '>=', now())->orderBy('starts_at');
    }

    public function scopeWithSeats(Builder $query): void
    {
        $query->withCount(['registrations as seats_taken' => fn (Builder $query) => $query->whereIn('status', RegistrationStatus::seated())]);
    }

    /** Baki tempat, atau null jika tiada had. */
    public function seatsLeft(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        $taken = $this->getAttributes()['seats_taken']
            ?? $this->registrations()->whereIn('status', RegistrationStatus::seated())->count();

        return max(0, $this->capacity - $taken);
    }

    /** tiada, dibatalkan, tamat, tutup, penuh atau dibuka. */
    public function registrationState(): string
    {
        return match (true) {
            $this->cancelled_at !== null => 'dibatalkan',
            $this->ends_at->isPast() => 'tamat',
            ! $this->takes_registration => 'tiada',
            ($this->registration_closes_at ?? $this->starts_at)->isPast(), $this->starts_at->isPast() => 'tutup',
            $this->seatsLeft() === 0 => 'penuh',
            default => 'dibuka',
        };
    }

    public function when(): string
    {
        $start = $this->starts_at->translatedFormat('l, j F Y, g.i A');

        return $this->starts_at->isSameDay($this->ends_at)
            ? $start.' hingga '.$this->ends_at->translatedFormat('g.i A')
            : $start.' hingga '.$this->ends_at->translatedFormat('l, j F Y, g.i A');
    }

    public function place(): string
    {
        return $this->is_online
            ? 'Dalam talian'
            : (implode(', ', array_filter([$this->venue, $this->address])) ?: 'Tempat akan dimaklumkan');
    }

    public function posterUrl(): ?string
    {
        return $this->poster_path ? Storage::disk('public')->url($this->poster_path) : null;
    }
}
