<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Database\Support\ArabicNames;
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
            'name' => ArabicNames::person(),
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
            'locale' => 'ar',
            'is_active' => true,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function withRole(Role $role): static
    {
        return $this->afterCreating(fn (User $user) => $user->assignRole($role->value));
    }

    public function owner(): static
    {
        return $this->withRole(Role::Owner);
    }

    public function receptionist(): static
    {
        return $this->withRole(Role::Receptionist);
    }

    public function technician(): static
    {
        return $this->withRole(Role::Technician);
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
