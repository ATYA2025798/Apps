<?php

namespace Database\Factories;

use App\Models\Guardian;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Guardian> */
class GuardianFactory extends Factory
{
    public function definition(): array
    {
        $relationship = fake()->randomElement(['الأم', 'الأم', 'الأم', 'الجد', 'الجدة', 'العم', 'الخال']);
        $gender = in_array($relationship, ['الأم', 'الجدة'], true) ? 'female' : 'male';

        return [
            'name' => ArabicNames::person($gender),
            'relationship' => $relationship,
            'phone' => '059'.fake()->unique()->numerify('#######'),
            'address' => 'شارع '.fake()->randomElement(['الجلاء', 'عمر المختار', 'الوحدة', 'النصر', 'صلاح الدين']).' - قرب '.fake()->randomElement(['المسجد', 'المدرسة', 'السوق', 'العيادة']),
            'region' => ArabicNames::region(),
        ];
    }
}
