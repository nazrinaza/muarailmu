<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;

final class NewsletterConfirm extends Mailable
{
    use Queueable, SerializesModels;

    public const DAYS = 7;

    public function __construct(private string $email) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Sahkan langganan buletin Muara Ilmu');
    }

    public function content(): Content
    {
        // Emel disulitkan supaya ia tidak tertulis dalam log server.
        $url = URL::temporarySignedRoute('newsletter.confirm', now()->addDays(self::DAYS), ['siapa' => Crypt::encryptString($this->email)]);

        return new Content(markdown: 'emails.newsletter-confirm', with: ['confirmUrl' => $url]);
    }
}
