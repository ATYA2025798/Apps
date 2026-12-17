<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\User;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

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

    public function admin(): static
    {
        return $this->withRole(Role::Admin);
    }

    public function registrar(): static
    {
        return $this->withRole(Role::Registrar);
    }

    public function trainerUser(): static
    {
        return $this->withRole(Role::Trainer);
    }

    public function studentUser(): static
    {
        return $this->state(['email' => null])->withRole(Role::Student);
    }
}
