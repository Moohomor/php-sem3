<?php

namespace App\Http\Controllers;

use Illuminate\Support\Str;

class MainController extends Controller
{
    public function index()
    {
        $items = $this->articles();

        return view('welcome', compact('items'));
    }

    /**
     * ЛР2: список всех картинок (страница gallery).
     */
    public function galleries()
    {
        return view('gallery.index', ['items' => $this->articles()]);
    }

    /**
     * ЛР2: полная картинка конкретной записи по id.
     */
    public function gallery($id)
    {
        $item = null;

        foreach ($this->articles() as $article) {
            if ($article['id'] == $id) {
                $item = $article;
                break;
            }
        }

        if (! $item) {
            abort(404);
        }

        return view('gallery', compact('item'));
    }

    /**
     * Статьи из public/data.json — плоский массив объектов
     * {date, name, shortDesc, desc, preview_image, full_image}.
     * id в JSON нет — проставляем по порядковому номеру (для /gallery/{id}),
     * картинки указаны именами файлов и лежат в public/images.
     */
    private function articles(): array
    {
        $raw = json_decode(file_get_contents(public_path('data.json')), true);

        if (! is_array($raw)) {
            abort(500, 'Не удалось прочитать public/data.json');
        }

        // на случай старого формата {"items": [...]}
        $list = array_is_list($raw) ? $raw : ($raw['items'] ?? []);

        $items = [];
        foreach ($list as $i => $article) {
            $desc = (string) ($article['desc'] ?? '');

            $items[] = [
                'id' => $i + 1,
                'date' => (string) ($article['date'] ?? ''),
                'name' => (string) ($article['name'] ?? ''),
                'shortDesc' => (string) ($article['shortDesc'] ?? Str::limit($desc, 120)),
                'desc' => $desc,
                'preview_image' => $this->imagePath($article['preview_image'] ?? ''),
                'full_image' => $this->imagePath($article['full_image'] ?? ''),
            ];
        }

        return $items;
    }

    /** Имя файла из JSON ("preview.jpg") -> путь относительно public ("images/preview.jpg") */
    private function imagePath($path): string
    {
        $path = trim((string) $path);

        if ($path === '') {
            return '';
        }

        // уже готовый путь (/images/x.jpg) или внешний URL — не трогаем
        if (str_starts_with($path, '/') || preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return 'images/'.$path;
    }
}
