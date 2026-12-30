<?php

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Mail\RegistrationUpdate;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Semua perubahan status pendaftaran selepas ia dicipta. Program sentiasa dikunci sebelum pendaftaran. */
final class ManageRegistration
{
    public function __construct(private FillSeats $fillSeats) {}

    /** Panggil dalam transaksi yang sudah mengunci program dan pendaftaran. */
    public function paid(Registration $registration, ?int $amount): void
    {
        $status = $registration->status;

        // Bayaran lewat masih diterima jika tempat belum diambil orang lain.
        $seat = $status === RegistrationStatus::MenungguBayaran
            || ($status === RegistrationStatus::Luput && $registration->event->seatsLeft() !== 0);

        $clean = $seat && $amount === $registration->total_sen
            && $registration->event->cancelled_at === null
            && $registration->event->ends_at->isFuture();

        $registration->update([
            'status' => $clean ? RegistrationStatus::Disahkan : RegistrationStatus::PerluSemakan,
            'paid_at' => now(),
        ]);

        if ($clean) {
            $this->notify($registration);
        }
    }

    public function expire(Registration $registration): void
    {
        $this->run($registration, function (Registration $registration): void {
            if ($registration->status === RegistrationStatus::MenungguBayaran && $registration->expires_at->isPast()) {
                $registration->update(['status' => RegistrationStatus::Luput]);
            }
        });
    }

    public function cancelByParticipant(Registration $registration): void
    {
        $this->run($registration, function (Registration $registration): void {
            $this->require($registration->canCancel());
            $registration->update(['status' => RegistrationStatus::Dibatalkan]);
            $this->notify($registration);
        });
    }

    public function cancelByStaff(Registration $registration, string $note): void
    {
        $this->run($registration, function (Registration $registration) use ($note): void {
            $this->require($registration->paid_at === null && in_array($registration->status, RegistrationStatus::active(), true));
            $registration->update(['status' => RegistrationStatus::Dibatalkan, 'staff_note' => $note]);
            $this->notify($registration);
        });
    }

    public function accept(Registration $registration, string $note): void
    {
        $this->run($registration, function (Registration $registration) use ($note): void {
            $this->require($registration->status === RegistrationStatus::PerluSemakan && $registration->event->cancelled_at === null);
            $registration->update(['status' => RegistrationStatus::Disahkan, 'staff_note' => $note]);
            $this->notify($registration);
        });
    }

    /** Merekod sahaja. Wang dipulangkan secara berasingan melalui SecurePay atau bank. */
    public function refund(Registration $registration, string $note): void
    {
        $this->run($registration, function (Registration $registration) use ($note): void {
            $this->require($registration->paid_at !== null && in_array($registration->status, [RegistrationStatus::Disahkan, RegistrationStatus::PerluSemakan], true));
            $registration->update(['status' => RegistrationStatus::Dipulangkan, 'staff_note' => $note]);
            $this->notify($registration);
        });
    }

    /** Batalkan program. Yuran yang sudah dibayar masuk ke "perlu semakan" supaya staf memulangkannya. */
    public function cancelEvent(Event $event): void
    {
        DB::transaction(function () use ($event): void {
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $this->require($event->cancelled_at === null && $event->ends_at->isFuture());
            $event->update(['cancelled_at' => now()]);

            foreach ($event->registrations()->whereIn('status', RegistrationStatus::active())->lockForUpdate()->get() as $registration) {
                $registration->update($registration->paid_at
                    ? ['status' => RegistrationStatus::PerluSemakan, 'staff_note' => 'Program dibatalkan. Pulangkan yuran.']
                    : ['status' => RegistrationStatus::Dibatalkan]);
                $this->notify($registration);
            }
        }, attempts: 3);
    }

    private function run(Registration $registration, callable $change): void
    {
        DB::transaction(function () use ($registration, $change): void {
            $change(self::lock($registration));
            $this->fillSeats->handle($registration->event_id);
        }, attempts: 3);
    }

    public static function lock(Registration $registration): Registration
    {
        $event = Event::lockForUpdate()->findOrFail($registration->event_id);

        return Registration::lockForUpdate()->findOrFail($registration->id)->setRelation('event', $event);
    }

    private function require(bool $allowed): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages(['cart' => 'Status sudah berubah atau tindakan ini tidak dibenarkan. Muat semula halaman.']);
        }
    }

    private function notify(Registration $registration): void
    {
        DB::afterCommit(fn () => Mail::to($registration->email)->queue(new RegistrationUpdate($registration)));
    }
}
