<?php

namespace Database\Factories;

use App\Models\Pharmacy;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Pharmacy> */
class PharmacyFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'صيدلية '.fake()->unique()->randomElement(['الشفاء', 'الرحمة', 'النور', 'الأمل', 'السلام', 'الحياة', 'الهدى', 'البلسم', 'الريحان', 'الزيتون', 'الياسمين', 'القدس', 'الفجر', 'المنارة', 'الواحة', 'السنابل']).' '.fake()->numberBetween(1, 99),
            'address' => 'شارع '.fake()->numberBetween(1, 40),
            'district' => 'حي الندى',
            'lat' => 31.50 + fake()->randomFloat(4, 0, 0.05),
            'lng' => 34.45 + fake()->randomFloat(4, 0, 0.05),
            'phone' => '08'.fake()->numerify('2######'),
            'working_hours' => '08:00–22:00',
            'night_shift' => false,
            'public_listing' => true,
            'is_active' => true,
        ];
    }
}
