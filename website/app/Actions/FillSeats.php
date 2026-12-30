<?php

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Mail\RegistrationUpdate;
use App\Models\Event;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Beri tempat yang kosong kepada senarai menunggu, mengikut giliran.
 * Program percuma terus disahkan. Program berbayar diberi masa untuk membayar.
 */
final class FillSeats
{
    public function handle(int $eventId): void
    {
        DB::transaction(function () use ($eventId): void {
            $event = Event::lockForUpdate()->findOrFail($eventId);

            if ($event->cancelled_at !== null || $event->starts_at->isPast()) {
                return;
            }

            while ($event->seatsLeft() !== 0) {
                $next = $event->registrations()->where('status', RegistrationStatus::SenaraiMenunggu)->oldest('id')->lockForUpdate()->first();

                if ($next === null) {
                    return;
                }

                $next->update($next->total_sen > 0
                    ? ['status' => RegistrationStatus::MenungguBayaran, 'expires_at' => now()->addHours(config('shop.waitlist_hours'))->min($event->starts_at)]
                    : ['status' => RegistrationStatus::Disahkan]);

                DB::afterCommit(fn () => Mail::to($next->email)->queue(new RegistrationUpdate($next)));
            }
        }, attempts: 3);
    }
}
