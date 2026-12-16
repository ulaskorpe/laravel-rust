<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class BannedMail extends Mailable
{
    use Queueable, SerializesModels;

    private $name;
    private $bannedUntil;
    private $isAdmin;

    public function __construct($name, $bannedUntil, $isAdmin = false)
    {
        $this->name = $name;
        $this->bannedUntil = $bannedUntil;
        $this->isAdmin = $isAdmin;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Hesap Yasaklama Bildirimi',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'email.banned',
            with: [
                'name' => $this->name,
                'bannedUntil' => $this->bannedUntil,
                'isAdmin' => $this->isAdmin,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

