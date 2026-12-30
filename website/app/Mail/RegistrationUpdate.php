<?php

namespace App\Mail;

use App\Enums\RegistrationStatus as S;
use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Satu emel untuk semua status, kerana butiran programnya sama. Status dibaca semasa emel dihantar. */
final class RegistrationUpdate extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration, public bool $reminder = false)
    {
        $registration->loadMissing('event');
    }

    public function envelope(): Envelope
    {
        $title = $this->registration->event->title;

        return new Envelope(subject: match (true) {
            $this->reminder => "Peringatan: {$title}, ".$this->registration->event->starts_at->translatedFormat('l, j F'),
            $this->registration->event->cancelled_at !== null => "Program dibatalkan: {$title}",
            $this->registration->status === S::Disahkan => "Pendaftaran disahkan: {$title}",
            $this->registration->status === S::MenungguBayaran => "Tempat untuk anda, menunggu bayaran: {$title}",
            $this->registration->status === S::SenaraiMenunggu => "Senarai menunggu: {$title}",
            $this->registration->status === S::PerluSemakan => "Pendaftaran sedang disemak: {$title}",
            $this->registration->status === S::Dipulangkan => "Yuran dipulangkan: {$title}",
            default => "Pendaftaran dibatalkan: {$title}",
        });
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.registration');
    }
}
