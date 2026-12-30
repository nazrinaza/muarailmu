<?php

namespace App\Console\Commands;

use App\Enums\RegistrationStatus;
use App\Mail\RegistrationUpdate;
use App\Models\Registration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

final class RemindParticipants extends Command
{
    protected $signature = 'events:remind';

    protected $description = 'Hantar peringatan kepada peserta program yang berlangsung hari ini atau esok';

    public function handle(): int
    {
        Registration::with('event')
            ->where('status', RegistrationStatus::Disahkan)
            ->whereNull('reminded_at')
            ->whereHas('event', fn ($query) => $query->whereNull('cancelled_at')->whereBetween('starts_at', [now(), now()->addDay()->endOfDay()]))
            ->eachById(function (Registration $registration): void {
                $registration->update(['reminded_at' => now()]);
                Mail::to($registration->email)->queue(new RegistrationUpdate($registration, reminder: true));
            });

        return self::SUCCESS;
    }
}
