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

    public function __construct(Article $article)
    {
        $this->article = $article;
    }

    /**
     * Публичный канал (не PrivateChannel) — см. broadcast:channel в routes/.
     */
    public function broadcastOn(): Channel
    {
        return new Channel('news');
    }

    /**
     * Данные, которые попадут в пуш-уведомление (у слушателя в Echo).
     */
    public function broadcastWith(): array
    {
        return [
            'id'    => $this->article->id,
            'title' => $this->article->title,
            'slug'  => $this->article->slug,
        ];
    }
}
