<?php

namespace App\Support;

use Illuminate\Support\Facades\View;

/**
 * Подбор шаблона страницы ошибки по HTTP-коду.
 *
 * Laravel ищет views/errors/{код}.blade.php сам, но кодов много, а писать
 * файл под каждый (418, 422, 451…) смысла нет. Тут же решается, какая
 * страница показывается, если точной нет: 4xx и 5xx имеют общий запасной
 * вариант.
 */
class ErrorPage
{
    /** Коды, для которых в resources/views/errors есть отдельная страница. */
    public const CUSTOM_CODES = [
        400, 401, 403, 404, 405, 419, 422, 429, 500, 503,
    ];

    /**
     * Имя blade-шаблона для кода ошибки с запасным вариантом.
     *
     * Для известных кодов — errors.{код}.blade.php, иначе errors.4xx
     * или errors.5xx в зависимости от класса ошибки.
     */
    public static function viewFor(int $status): string
    {
        if (in_array($status, self::CUSTOM_CODES, true) && View::exists('errors.'.$status)) {
            return 'errors.'.$status;
        }

        return 'errors.'.(self::classFor($status));
    }

    /**
     * «4xx» для клиентских ошибок (4xx), «5xx» для серверных.
     */
    public static function classFor(int $status): string
    {
        return $status >= 500 ? '5xx' : '4xx';
    }
}
