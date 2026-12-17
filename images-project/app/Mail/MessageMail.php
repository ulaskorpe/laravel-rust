<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class MessageMail extends Mailable
{
    use Queueable, SerializesModels;

 
    private $title;
    private $messageContent;

    public function __construct($title, $messageContent)
    {
        $this->title = $title;
        $this->messageContent = $messageContent;
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'SahafSensin Mesaj',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'email.message',
            with: [
                'title' => $this->title,
                'messageContent' => $this->messageContent,
            ]
        );
    }

    public function attachments(): array
    {
        return [];
    }
}

