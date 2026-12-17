<?php

namespace Database\Factories;

use App\Enums\RecitationType;
use App\Models\Recitation;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** Raw rows (pages given directly). Use App\Actions\Recitations\RecordRecitation to get computed pages + progress. */
/** @extends Factory<Recitation> */
class RecitationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'client_uuid' => (string) Str::uuid(),
            'student_id' => Student::factory(),
            'type' => RecitationType::NewMemorization,
            'from_surah' => 114, 'from_ayah' => 1, 'to_surah' => 114, 'to_ayah' => 6,
            'from_page' => 604, 'to_page' => 604, 'pages_count' => 1,
            'grade' => 4, 'mistakes' => 1,
            'recited_on' => today()->toDateString(),
        ];
    }
}
