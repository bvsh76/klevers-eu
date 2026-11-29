<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AdminPasswordLink extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public string $url, public bool $invite = false) {}

    public static function for(User $user, string $token, bool $invite = false): self
    {
        return new self(route('admin.password.reset', ['token' => $token, 'email' => $user->email]), $invite);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: ($this->invite ? 'Доступ к админке ' : 'Смена пароля в админке ').config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.admin-password-link',
            with: ['hours' => intdiv((int) config('auth.passwords.users.expire'), 60)],
        );
    }
}
