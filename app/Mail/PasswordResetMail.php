<?php

namespace App\Mail;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PasswordResetMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public string $boardTitle;

    public function __construct(
        public User $user,
        public string $resetUrl,
    ) {
        $this->boardTitle = (string) Setting::getValue('board_title', config('app.name', 'AstraBB 1.0.0'));
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Passwort zurücksetzen – '.$this->boardTitle,
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.password-reset',
        );
    }
}
