<?php

namespace Tests\Feature;

use App\Mail\NewArticleMail;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NewArticleMailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_new_article_triggers_mail_to_moderator(): void
    {
        Mail::fake();

        /* Настоящий домен: example.com зарезервирован (RFC 2606) и VeryLongJob
           отсекает такие адреса как недоставляемые. */
        $moderator = User::factory()->create([
            'email' => 'mod@mail.ru',
        ]);
        $moderator->roles()->sync([Role::where('slug', 'moderator')->value('id')]);

        $this->actingAs($moderator)
            ->post(route('news.store'), [
                'title' => 'Ветка 8 — письмо модератору',
                'content' => 'SMTP-проверка отправки почты.',
            ])
            ->assertRedirect();

        Mail::assertSent(NewArticleMail::class, function (NewArticleMail $mail) use ($moderator) {
            return $mail->hasTo($moderator->email)
                && $mail->hasSubject('Новая статья: Ветка 8 — письмо модератору');
        });
    }
}
