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

    public function clinicAdmin(?int $clinicId = null): static
    {
        return $this->state(['clinic_id' => $clinicId])->withRole(Role::ClinicAdmin);
    }

    public function receptionist(?int $clinicId = null): static
    {
        return $this->state(['clinic_id' => $clinicId])->withRole(Role::Receptionist);
    }

    public function doctorUser(?int $clinicId = null): static
    {
        return $this->state(['clinic_id' => $clinicId])->withRole(Role::Doctor);
    }

    public function patientUser(): static
    {
        return $this->state(['email' => null])->withRole(Role::Patient);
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
