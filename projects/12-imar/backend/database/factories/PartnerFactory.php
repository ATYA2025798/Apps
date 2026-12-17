<?php

namespace Database\Factories;

use App\Enums\PartnerType;
use App\Models\Partner;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Partner> */
class PartnerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'مؤسسة '.fake()->unique()->numerify('البناء ###'),
            'type' => PartnerType::Implementer,
            'contact_name' => 'منسق المشاريع',
            'contact_phone' => '059'.fake()->numerify('#######'),
            'email' => fake()->unique()->safeEmail(),
        ];
    }
}
