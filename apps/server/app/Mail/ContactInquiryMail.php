<?php

namespace App\Mail;

use App\Models\ContactMessage;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class ContactInquiryMail extends Mailable
{
    public function __construct(public ContactMessage $inquiry) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            replyTo: [new Address($this->inquiry->email, $this->inquiry->name)],
            subject: 'New website inquiry: ' . $this->inquiry->subject,
        );
    }

    public function content(): Content
    {
        return new Content(view: 'emails.contact-inquiry', with: ['inquiry' => $this->inquiry]);
    }
}
