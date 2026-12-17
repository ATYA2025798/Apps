<?php

namespace Database\Factories;

use App\Enums\Gender;
use App\Enums\OrphanStatus;
use App\Enums\ParentStatus;
use App\Enums\PrivacyLevel;
use App\Models\Guardian;
use App\Models\Orphan;
use Database\Support\ArabicNames;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Orphan> */
class OrphanFactory extends Factory
{
    public function definition(): array
    {
        $gender = fake()->randomElement(Gender::cases());
        $full = ArabicNames::full($gender->value);
        $age = fake()->numberBetween(3, 16);

        return [
            'full_name' => $full,
            'display_name' => explode(' ', $full)[0],
            'birth_date' => now()->subYears($age)->subDays(fake()->numberBetween(0, 360))->toDateString(),
            'gender' => $gender,
            'guardian_id' => Guardian::factory(),
            'father_status' => ParentStatus::Deceased,
            'mother_status' => fake()->randomElement([ParentStatus::Alive, ParentStatus::Alive, ParentStatus::Alive, ParentStatus::Deceased]),
            'education_stage' => $age < 6 ? 'روضة' : ($age < 12 ? 'ابتدائي - الصف '.($age - 5) : 'إعدادي/ثانوي - الصف '.($age - 5)),
            'health_summary' => fake()->randomElement(['بصحة جيدة', 'بصحة جيدة', 'يحتاج متابعة نظر', 'حساسية موسمية خفيفة', 'بصحة جيدة والحمد لله']),
            'privacy_level' => fake()->randomElement(PrivacyLevel::cases()),
            'status' => OrphanStatus::Waiting,
            'documents_reviewed_at' => now()->subDays(fake()->numberBetween(30, 200)),
        ];
    }

    public function unreviewed(): static
    {
        return $this->state(['documents_reviewed_at' => null]);
    }

    public function privacy(PrivacyLevel $level): static
    {
        return $this->state(['privacy_level' => $level]);
    }
}
