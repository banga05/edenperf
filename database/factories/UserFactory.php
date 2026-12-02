<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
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
            'role_id' => fn () => \App\Models\Role::where('slug', 'admin')->value('id'),
            'is_active' => true,
            'activated_at' => now(),
        ];
    }

    /** Collaborateur avec un rôle limité à ces permissions (rôle créé pour l'occasion). */
    public function member(array $permissions, string $roleName = 'Rôle de test'): static
    {
        return $this->state(function () use ($permissions, $roleName) {
            $role = \App\Models\Role::firstOrCreate(['name' => $roleName], ['slug' => \Illuminate\Support\Str::slug($roleName).'-'.\Illuminate\Support\Str::random(4), 'color' => 'brand']);
            $role->permissions()->sync(\App\Models\Permission::whereIn('slug', $permissions)->pluck('id'));

            return ['role_id' => $role->id];
        });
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
}
