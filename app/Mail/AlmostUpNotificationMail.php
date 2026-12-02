<?php

namespace App\Mail;

use App\Models\QueueTicket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AlmostUpNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public QueueTicket $queueEntry,
        public int $peopleAhead,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Your turn is coming up at '.config('app.name'),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.almost-up',
        );
    }
}
