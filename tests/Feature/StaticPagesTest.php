<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * ЛР1/ЛР2: макет, статические страницы, главная из json, галерея.
 */
class StaticPagesTest extends TestCase
{
    public function test_home_page_renders_layout_navigation_and_footer(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Добро пожаловать!')
            // навигация из ЛР1
            ->assertSee(route('about'), false)
            ->assertSee(route('contacts'), false)
            // футер с ФИО и группой
            ->assertSee('Каргин Марк Александрович')
            ->assertSee('251-321')
            // точка монтирования Vue для ЛР11
            ->assertSee('id="app"', false);
    }

    public function test_about_page_exists(): void
    {
        $this->get(route('about'))
            ->assertOk()
            ->assertSee('О нас');
    }

    public function test_contacts_page_renders_data_passed_through_view(): void
    {
        $response = $this->get(route('contacts'));

        $response->assertOk()->assertSee('Контакты');

        $contacts = $response->viewData('contacts');

        // ЛР1: массив данных передан методом view и выведен динамически.
        $this->assertIsArray($contacts);
        $this->assertArrayHasKey('Email', $contacts);
        $this->assertArrayHasKey('Телефон', $contacts);

        foreach ($contacts as $key => $value) {
            $response->assertSee($key, false);
            $response->assertSee($value, false);
        }
    }

    public function test_contacts_fio_matches_footer(): void
    {
        $contacts = $this->get(route('contacts'))->viewData('contacts');

        $this->get(route('home'))
            ->assertSee($contacts['ФИО'])
            ->assertSee($contacts['Группа']);
    }

    public function test_home_page_renders_items_from_public_data_json(): void
    {
        $response = $this->get(route('home'));

        $items = $response->viewData('items');

        $this->assertNotEmpty($items);

        foreach ($items as $item) {
            foreach (['id', 'date', 'name', 'shortDesc', 'preview_image'] as $field) {
                $this->assertArrayHasKey($field, $item);
            }
        }

        $response->assertSee($items[0]['name'], false);
    }

    public function test_preview_image_links_to_gallery_page(): void
    {
        $items = $this->get(route('home'))->viewData('items');

        $this->get(route('home'))
            ->assertSee(route('gallery', $items[0]['id']), false);
    }

    public function test_gallery_index_lists_all_items(): void
    {
        $this->get(route('gallery.index'))->assertOk()->assertSee('Галерея');
    }

    public function test_gallery_page_shows_full_image(): void
    {
        $items = $this->get(route('home'))->viewData('items');
        $first = $items[0];

        $response = $this->get(route('gallery', $first['id']));

        $response->assertOk()
            ->assertSee($first['name'], false)
            ->assertSee($first['full_image'], false);
    }

    public function test_gallery_returns_404_for_unknown_id(): void
    {
        $this->get(route('gallery', 99999))->assertNotFound();
    }

    public function test_referenced_images_exist_in_public_folder(): void
    {
        $items = $this->get(route('home'))->viewData('items');

        foreach ($items as $item) {
            foreach (['preview_image', 'full_image'] as $field) {
                if ($item[$field] === '' || str_starts_with($item[$field], 'http')) {
                    continue;
                }

                $this->assertFileExists(
                    public_path($item[$field]),
                    "Файл {$item[$field]} указан в data.json, но отсутствует в public"
                );
            }
        }
    }
}
