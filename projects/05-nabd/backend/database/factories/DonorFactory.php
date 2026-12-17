<?php

namespace Database\Factories;

use App\Enums\BloodType;
use App\Enums\Gender;
use App\Models\Donor;
use App\Models\User;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Donor>
 */
class DonorFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());

        return [
            'user_id' => fn () => User::factory()->donorUser()->create()->id,
            'phone' => fn (array $a) => User::query()->find($a['user_id'])->phone,
            'name' => ArabicNames::person($gender->value),
            'gender' => $gender,
            'birth_year' => fake()->numberBetween(1970, 2005),
            'blood_type' => BloodType::OPos,
            'city' => 'غزة',
            'lat' => 31.52,
            'lng' => 34.45,
            'available' => true,
            'last_donation_at' => null,
            'notify_radius_km' => 15,
        ];
    }
}
