<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * ЛР7: «Оформить отношения между таблицей пользователей и таблицей ролями».
 *
 * Многие-ко-многим реализуется через сводную таблицу role_user.
 * Данные переносятся из прежнего users.role_id, после чего колонка удаляется,
 * чтобы источник правды был один.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('role_user')) {
            Schema::create('role_user', function (Blueprint $table) {
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('role_id')->constrained()->cascadeOnDelete();
                $table->primary(['user_id', 'role_id']);
            });
        }

        if (Schema::hasColumn('users', 'role_id')) {
            DB::table('users')
                ->whereNotNull('role_id')
                ->orderBy('id')
                ->each(function ($user) {
                    DB::table('role_user')->insertOrIgnore([
                        'user_id' => $user->id,
                        'role_id' => $user->role_id,
                    ]);
                });

            Schema::table('users', function (Blueprint $table) {
                /*
                 * SQLite не умеет удалять колонку, на которую ссылается внешний
                 * ключ, — сначала снимаем сам FK, иначе будет ошибка
                 * «unknown column in foreign key definition».
                 */
                $table->dropForeign(['role_id']);
                $table->dropColumn('role_id');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasColumn('users', 'role_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('role_id')->nullable()->after('password')
                    ->constrained()->nullOnDelete();
            });

            DB::table('role_user')->orderBy('user_id')->each(function ($pivot) {
                DB::table('users')->where('id', $pivot->user_id)->update(['role_id' => $pivot->role_id]);
            });
        }

        Schema::dropIfExists('role_user');
    }
};
