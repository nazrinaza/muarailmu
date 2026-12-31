<?php

namespace App\Mail;

use App\Models\Contact;
use App\Models\Newsletter;
use App\Support\EmailHtml;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** Tanpa penerima, ia emel ujian atau pratonton. */
final class NewsletterMail extends Mailable
{
    private ?string $unsubscribeUrl;

    public function __construct(private Newsletter $newsletter, ?Contact $contact = null)
    {
        $this->unsubscribeUrl = $contact?->unsubscribeUrl();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: ($this->unsubscribeUrl ? '' : '[Ujian] ').$this->newsletter->subject);
    }

    /** RFC 8058: butang "Unsubscribe" dalam Gmail dan Yahoo. */
    public function headers(): Headers
    {
        return new Headers(text: $this->unsubscribeUrl ? [
            'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
            'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
        ] : []);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.newsletter', text: 'emails.newsletter-text', with: [
            'subjectLine' => $this->newsletter->subject,
            'preheader' => $this->newsletter->preheader,
            'body' => EmailHtml::body($this->newsletter->body),
            'plain' => EmailHtml::plain($this->newsletter->body),
            'stopUrl' => $this->unsubscribeUrl,
        ]);
    }
}
