<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\URL;

class Contact extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'notes', 'marketing_consent_at', 'unsubscribed_at'];

    protected function casts(): array
    {
        return ['marketing_consent_at' => 'datetime', 'unsubscribed_at' => 'datetime'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Emel diutamakan. Borang awam hanya mengisi medan kosong, dan tidak menimpa rekod sedia ada. */
    public static function match(string $name, string $email, string $phone): self
    {
        $contact = self::where('email', $email)->first()
            ?? self::where('phone', $phone)->whereNull('email')->first();

        if (! $contact) {
            return self::create(compact('name', 'email', 'phone'));
        }

        $contact->update(['name' => $contact->name ?? $name, 'phone' => $contact->phone ?? $phone]);

        return $contact;
    }

    /** Satu-satunya syarat untuk menerima buletin. */
    public function scopeSubscribed(Builder $query): void
    {
        $query->whereNotNull('email')->whereNotNull('marketing_consent_at')->whereNull('unsubscribed_at');
    }

    public function isSubscribed(): bool
    {
        return $this->email !== null && $this->marketing_consent_at !== null && $this->unsubscribed_at === null;
    }

    /** Pilihan baharu daripada orang itu sendiri, jadi ia mengatasi berhenti langgan yang lama. */
    public function subscribe(?DateTimeInterface $at = null): void
    {
        if (! $this->isSubscribed()) {
            $this->update(['marketing_consent_at' => $at ?? now(), 'unsubscribed_at' => null]);
        }
    }

    /** Ikut emel, bukan rekod: orang yang sama mungkin ada dua profil. */
    public function unsubscribe(): void
    {
        self::where('email', $this->email)->whereNull('unsubscribed_at')->update(['unsubscribed_at' => now()]);
        $this->refresh();
    }

    public function unsubscribeUrl(): string
    {
        return URL::signedRoute('newsletter.unsubscribe', $this);
    }
}
