<?php

namespace Database\Factories;

use App\Enums\SectionKind;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Section> */
class SectionFactory extends Factory
{
    public const ALL_DAY = [['00:00', '24:00']];

    public function definition(): array
    {
        return [
            'name' => 'قسم الرجال',
            'kind' => SectionKind::Men,
            'opening_hours' => array_fill_keys(['sat', 'sun', 'mon', 'tue', 'wed', 'thu', 'fri'], self::ALL_DAY),
            'is_active' => true,
        ];
    }

    public function women(): static
    {
        return $this->state(['name' => 'قسم النساء', 'kind' => SectionKind::Women]);
    }

    public function mixed(): static
    {
        return $this->state(['name' => 'الصالة المشتركة', 'kind' => SectionKind::Mixed]);
    }

    /** @param array<string, list<array{0: string, 1: string}>> $hours */
    public function hours(array $hours): static
    {
        return $this->state(['opening_hours' => $hours]);
    }
}
