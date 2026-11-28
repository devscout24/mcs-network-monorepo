<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class EngineerWelcomeMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public string $invitationToken
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Welcome to the MCS Network Engineer Team - Set Your Password',
        );
    }

    public function content(): Content
    {
        $frontendUrl = rtrim(config('services.frontend_url', 'http://localhost:3000'), '/');
        $setupUrl = $frontendUrl . '/set-password?token=' . urlencode($this->invitationToken) . '&email=' . urlencode($this->user->email);

        return new Content(
            view: 'emails.engineer-welcome',
            with: [
                'setupUrl' => $setupUrl,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
