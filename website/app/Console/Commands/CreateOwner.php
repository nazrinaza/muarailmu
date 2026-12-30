<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

final class CreateOwner extends Command
{
    protected $signature = 'staff:owner {email} {name} {--jana : Jana kata laluan rawak dan paparkan sekali (untuk cron)}';

    protected $description = 'Cipta akaun Pemilik pertama';

    public function handle(): int
    {
        $generated = $this->option('jana') ? Str::password(20, symbols: false) : null;
        $data = [...$this->arguments(), 'password' => $generated ?? $this->secret('Kata laluan (minimum 12 aksara)')];

        $validator = Validator::make($data, [
            'email' => ['required', 'email', 'unique:users'],
            'name' => ['required', 'max:255'],
            'password' => ['required', Password::min(12)],
        ]);

        if ($validator->fails()) {
            $this->error(implode("\n", $validator->errors()->all()));

            return self::FAILURE;
        }

        User::create([...$validator->validated(), 'role' => Role::Pemilik]);
        $this->info('Akaun dicipta. Log masuk di /admin.');

        if ($generated !== null) {
            $this->line("Kata laluan sementara: {$generated}");
            $this->line('Tukar kata laluan ini dalam Profil selepas log masuk, kemudian padam emel cron ini.');
        }

        return self::SUCCESS;
    }
}
