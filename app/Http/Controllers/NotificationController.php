<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * ЛР12: переход по уведомлению из выпадающего списка.
 *
 * Ссылка ведёт сюда, уведомление помечается прочитанным, после чего
 * пользователь попадает на страницу статьи.
 */
class NotificationController extends Controller
{
    public function read(Request $request, string $notification): RedirectResponse
    {
        $item = $request->user()
            ->notifications()
            ->whereKey($notification)
            ->firstOrFail();

        $item->markAsRead();

        $articleId = $item->data['article_id'] ?? null;

        if ($articleId === null) {
            return redirect()->route('news')
                ->with('success', 'Уведомление отмечено как прочитанное.');
        }

        return redirect()->route('news.show', $articleId);
    }
}
