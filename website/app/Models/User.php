<?php

namespace App\Models;

use App\Enums\Role;
use App\Models\Concerns\Audited;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Staf sahaja. Pelanggan ialah Contact dan tidak boleh log masuk. */
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery
{
    use Audited, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    public array $audited = ['name', 'email', 'role'];

    protected $fillable = ['name', 'email', 'password', 'role'];

    protected $hidden = ['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => Role::class];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role instanceof Role;
    }

    public function isOwner(): bool
    {
        return $this->role === Role::Pemilik;
    }

    public function managesShop(): bool
    {
        return in_array($this->role, [Role::Pemilik, Role::PengurusKedai], true);
    }

    public function managesEvents(): bool
    {
        return in_array($this->role, [Role::Pemilik, Role::Penyelaras], true);
    }

    public function writesArticles(): bool
    {
        return in_array($this->role, [Role::Pemilik, Role::Editor], true);
    }
}
