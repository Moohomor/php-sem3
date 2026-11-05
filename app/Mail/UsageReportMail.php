<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * ЛР14: письмо с ежедневной статистикой сайта.
 */
class UsageReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $date,
        public int $views,
        public int $comments,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Статистика сайта за '.$this->date,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.usage-report',
            with: [
                'date' => $this->date,
                'views' => $this->views,
                'comments' => $this->comments,
            ],
        );
    }
}
