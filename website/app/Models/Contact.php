<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'notes', 'marketing_consent_at'];

    protected function casts(): array
    {
        return ['marketing_consent_at' => 'datetime'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /** Emel diutamakan. Rekod sedia ada tidak ditimpa oleh borang awam. */
    public static function match(string $name, string $email, string $phone): self
    {
        return self::where('email', $email)->first()
            ?? self::where('phone', $phone)->whereNull('email')->first()
            ?? self::create(compact('name', 'email', 'phone'));
    }
}
