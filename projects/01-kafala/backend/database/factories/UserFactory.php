<?php

namespace Database\Factories;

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
            'name' => \Database\Support\ArabicNames::person(),
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'locale' => 'ar',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function withRole(\App\Enums\Role $role): static
    {
        return $this->afterCreating(fn (\App\Models\User $user) => $user->assignRole($role->value));
    }

    public function admin(): static
    {
        return $this->withRole(\App\Enums\Role::Admin);
    }

    public function officer(): static
    {
        return $this->withRole(\App\Enums\Role::Officer);
    }

    public function agent(): static
    {
        return $this->withRole(\App\Enums\Role::Agent);
    }

    public function sponsorUser(): static
    {
        return $this->withRole(\App\Enums\Role::Sponsor);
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
