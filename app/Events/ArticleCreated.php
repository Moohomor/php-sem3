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

    /*
     * Храним снимок данных, а не Eloquent-модель: событие уходит в очередь,
     * а к моменту работы воркера статья при удалении уже отсутствует в БД.
     * SerializesModels восстановил бы модель через firstOrFail и задание
     * молча удалилось бы (deleteWhenMissingModels у BroadcastEvent).
     */
    public ?int $articleId;
    public string $articleTitle;
    public bool $del;

    public function __construct(Article $article, bool $del = false)
    {
        $this->articleId = $article->id;
        $this->articleTitle = $article->title;
        $this->del = $del;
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
                'id' => $this->articleId,
                'title' => $this->articleTitle,
                'del' => $this->del
            ],
        ];
    }
}
