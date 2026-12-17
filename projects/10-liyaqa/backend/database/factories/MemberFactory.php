<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Models\Member;
use App\Models\Section;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Member> */
class MemberFactory extends Factory
{
    public function definition(): array
    {
        $gender = fake()->randomElement(['male', 'female']);

        return [
            'name' => ArabicNames::person($gender),
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'gender' => Gender::from($gender),
            'birth_date' => fake()->dateTimeBetween('-50 years', '-16 years')->format('Y-m-d'),
            'section_id' => Section::factory(),
            'is_active' => true,
        ];
    }
}
