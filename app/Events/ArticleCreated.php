<?php

namespace App\Events;

use App\Models\Article;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * ЛР11: событие о добавлении новой статьи — транслируется по публичному
 * каналу вещания "news" (через Pusher + Laravel Echo).
 */
class ArticleCreated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Article $article;
    public bool $del;

    public function __construct(Article $article, bool $del = false)
    {
        $this->article = $article;
        $this->del=$del;
    }

    /**
     * Публичный канал (не PrivateChannel) — см. broadcast:channel в routes/.
     */
    /**
     * Публичный канал (не PrivateChannel) — см. broadcast:channel в routes/.
     */
    public function broadcastOn(): Channel
    {
        return new Channel('news');
    }

    /**
     * Без этого метода Laravel вещает под именем класса — «App\Events\ArticleCreated».
     * laravel-echo по умолчанию добавляет свой namespace и ищет «App.Events.ArticleCreated»,
     * поэтому подписка в App.vue не срабатывала бы. Явно задаём имя события.
     */
    public function broadcastAs(): string
    {
        return 'ArticleCreated';
    }

    /**
     * Данные, которые попадут в пуш-уведомление (у слушателя в Echo).
     */
    public function broadcastWith(): array
    {
        return [
            'article' => [
                'id' => $this->article->id,
                'title' => $this->article->title,
                'del' => $this->del
            ],
        ];
    }
}
