<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * ЛР7: пользователь с ролью «модератор».
     */
    public function moderator(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Moderator',
        ])->afterCreating(function (User $user) {
            $user->roles()->sync([Role::where('slug', 'moderator')->value('id')]);
        });
    }

    /**
     * ЛР7: пользователь с ролью «читатель».
     */
    public function reader(): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => 'Reader',
        ])->afterCreating(function (User $user) {
            $user->roles()->sync([Role::where('slug', 'reader')->value('id')]);
        });
    }
}
