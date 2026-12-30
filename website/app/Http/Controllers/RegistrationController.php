<?php

namespace App\Http\Controllers;

use App\Actions\ManageRegistration;
use App\Actions\RegisterParticipant;
use App\Http\Requests\RegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class RegistrationController extends Controller
{
    public function store(RegistrationRequest $request, string $slug, RegisterParticipant $register): RedirectResponse
    {
        $event = Event::published()->where('slug', $slug)->firstOrFail();

        try {
            $registration = $register->handle($event, $request->validated());
        } catch (ValidationException $e) {
            throw $e->redirectTo(route('events.show', $slug).'#daftar');
        }

        return redirect($registration->canBePaid() ? URL::signedRoute('registrations.pay', $registration) : $registration->publicUrl());
    }

    public function show(Registration $registration): View
    {
        return view('pages.registrations.show', ['registration' => $registration->load('event')]);
    }

    public function cancel(Registration $registration, ManageRegistration $manage): RedirectResponse
    {
        try {
            $manage->cancelByParticipant($registration);
        } catch (ValidationException $e) {
            throw $e->redirectTo($registration->publicUrl());
        }

        return redirect($registration->publicUrl());
    }
}
