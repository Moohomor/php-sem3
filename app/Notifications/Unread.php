<?php

namespace App\Notifications;

use App\Models\Article;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/**
 * ЛР12: уведомление читателя о новой статье.
 *
 * Канал — database: запись попадает в таблицу notifications и затем
 * показывается в выпадающем списке навигации. В конструктор передаётся
 * сама статья, чтобы в уведомлении были её id и заголовок.
 */
class Unread extends Notification
{
    use Queueable;

    public function __construct(public Article $article) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * ЛР12: данные уведомления, которые сохраняются в БД.
     *
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'article_id' => $this->article->id,
            'article_title' => $this->article->title,
            'message' => 'Опубликована новая статья: '.$this->article->title,
        ];
    }
}
