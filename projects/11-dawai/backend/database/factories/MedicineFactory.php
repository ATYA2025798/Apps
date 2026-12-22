<?php

namespace Database\Factories;

use App\Enums\MedicineForm;
use App\Models\ActiveIngredient;
use App\Models\Medicine;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Medicine> */
class MedicineFactory extends Factory
{
    public function definition(): array
    {
        $n = fake()->unique()->numberBetween(1, 999999);

        return [
            'name_ar' => "دواء {$n}",
            'name_en' => "Medicine {$n}",
            'active_ingredient_id' => ActiveIngredient::factory(),
            'strength' => '500 mg',
            'form' => MedicineForm::Tablet,
            'pack_size' => '20 قرص',
            'barcode' => '629'.str_pad((string) $n, 10, '0', STR_PAD_LEFT),
            'prescription_only' => false,
            'is_chronic' => false,
        ];
    }
}
