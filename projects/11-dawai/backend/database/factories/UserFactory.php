<?php

namespace Database\Factories;

use App\Models\User;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => ArabicNames::person(),
            'phone' => '05'.fake()->unique()->numerify('9#######'),
            'email' => null,
            'locale' => 'ar',
            'is_active' => true,
            'password' => static::$password ??= Hash::make('password'),
        ];
    }
}
