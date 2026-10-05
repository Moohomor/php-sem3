/**
 * Echo exposes an expressive API for subscribing to channels and listening
 * for events (ЛР11: онлайн-оповещения через Pusher + Laravel Echo).
 */
import Echo from 'laravel-echo';

import Pusher from 'pusher-js';
window.Pusher = Pusher;

/**
 * Ключи Pusher приходят из .env через VITE_-переменные.
 * Если они не заданы, pusher-js бросает исключение в конструкторе
 * («You must pass your app key»), и весь бандл не грузится.
 * Поэтому инициализируем Echo только когда ключ реально есть.
 */
const pusherKey = import.meta.env.VITE_PUSHER_APP_KEY;

/**
 * Заглушки из .env.example не считаются ключом: с ними pusher подключится
 * к несуществующему приложению и будет молча сыпать ошибками в консоль.
 */
const PLACEHOLDERS = ['your-', 'вставьте', 'changeme', 'example'];

const keyConfigured =
    pusherKey && !PLACEHOLDERS.some((marker) => pusherKey.toLowerCase().includes(marker));

if (keyConfigured) {
    window.Echo = new Echo({
        broadcaster: 'pusher',
        key: pusherKey,
        cluster: import.meta.env.VITE_PUSHER_APP_CLUSTER ?? 'eu',
        forceTLS: true,
        // Отключаем namespace по умолчанию ('App.Events'): сервер вещает
        // событие под именем из broadcastAs() — 'ArticleCreated'.
        namespace: null,
    });
} else {
    console.warn(
        '[ЛР11] VITE_PUSHER_APP_KEY не задан — push-уведомления отключены. ' +
        'Укажите ключ в .env и выполните npm run build.'
    );
}
