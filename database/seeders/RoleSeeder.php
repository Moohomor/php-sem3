<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Fill the roles table with moderator and reader.
     */
    public function run(): void
    {
        DB::table('roles')->insertOrIgnore([
            ['slug' => 'moderator', 'name' => 'Модератор', 'created_at' => now(), 'updated_at' => now()],
            ['slug' => 'reader', 'name' => 'Читатель', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
