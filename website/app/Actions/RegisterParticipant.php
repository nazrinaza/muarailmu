<?php

namespace App\Actions;

use App\Enums\RegistrationStatus;
use App\Mail\RegistrationUpdate;
use App\Models\Contact;
use App\Models\Event;
use App\Models\Registration;
use App\Services\SecurePay;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

final class RegisterParticipant
{
    public function __construct(private SecurePay $securePay) {}

    /** @param array{name: string, email: string, phone: string, marketing_consent?: mixed} $data Data yang sudah disahkan. */
    public function handle(Event $event, array $data): Registration
    {
        $registration = DB::transaction(function () use ($event, $data): Registration {
            // Kunci program dahulu: dua pendaftaran serentak tidak boleh mengira baki tempat yang sama.
            $event = Event::lockForUpdate()->findOrFail($event->id);
            $state = $event->registrationState();

            if (! in_array($state, ['dibuka', 'penuh'], true)) {
                throw ValidationException::withMessages(['cart' => 'Pendaftaran program ini sudah ditutup.']);
            }

            if ($event->fee_sen > 0 && ! $this->securePay->ready()) {
                throw ValidationException::withMessages(['cart' => 'Pembayaran dalam talian belum dibuka. Sila hubungi kami untuk mendaftar.']);
            }

            $contact = Contact::match($data['name'], $data['email'], $data['phone']);

            if (! empty($data['marketing_consent'])) {
                $contact->update(['marketing_consent_at' => $contact->marketing_consent_at ?? now()]);
            }

            $existing = $event->registrations()
                ->where(fn ($query) => $query->where('contact_id', $contact->id)->orWhere('email', $data['email']))
                ->whereIn('status', RegistrationStatus::active())
                ->first();

            if ($existing) {
                return $existing;
            }

            $status = match (true) {
                $state === 'penuh' => RegistrationStatus::SenaraiMenunggu,
                $event->fee_sen > 0 => RegistrationStatus::MenungguBayaran,
                default => RegistrationStatus::Disahkan,
            };

            return $event->registrations()->create([
                'number' => Registration::newNumber(),
                'contact_id' => $contact->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'total_sen' => $event->fee_sen,
                'status' => $status,
                'expires_at' => $status === RegistrationStatus::MenungguBayaran ? now()->addMinutes(config('shop.hold_minutes')) : null,
            ]);
        }, attempts: 3);

        if (! $registration->wasRecentlyCreated) {
            // Jangan buka pendaftaran orang lain di skrin: sesiapa boleh menaip emel mereka. Hantar pautan ke emel itu.
            if (Cache::add("daftar-semula-{$registration->id}", true, now()->addMinutes(10))) {
                Mail::to($registration->email)->queue(new RegistrationUpdate($registration));
            }

            throw ValidationException::withMessages(['email' => 'Emel ini sudah didaftarkan untuk program ini. Kami hantar pautan pendaftaran ke emel tersebut. Setiap peserta perlu emel sendiri.']);
        }

        if ($registration->status !== RegistrationStatus::MenungguBayaran) {
            Mail::to($registration->email)->queue(new RegistrationUpdate($registration));
        }

        return $registration;
    }
}
