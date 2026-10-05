<?php

namespace App\Mail;

use App\Models\Article;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewArticleMail extends Mailable
{
    use Queueable, SerializesModels;

    public Article $article;

    public function __construct(Article $article)
    {
        $this->article = $article;
    }

    /**
     * ЛР8: метод build() — если он есть в классе, Laravel вызывает его
     * через контейнер перед сборкой письма. Используем его, чтобы задать
     * тему и шаблон (актуально для «классического» API Mailable).
     */
    public function build(): static
    {
        return $this->subject('Новая статья: '.$this->article->title)
            ->view('emails.article-notice', ['article' => $this->article]);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Новая статья: '.$this->article->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.article-notice',
            with: ['article' => $this->article],
        );
    }
}
