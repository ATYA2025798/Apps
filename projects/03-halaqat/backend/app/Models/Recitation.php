<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\RecitationType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\ScopedThroughStudent;
use Database\Factories\RecitationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Recitation extends Model
{
    /** @use HasFactory<RecitationFactory> */
    use Auditable, HasFactory, ScopedThroughStudent, SoftDeletes;

    protected $fillable = [
        'client_uuid', 'student_id', 'teacher_id', 'type', 'from_surah', 'from_ayah', 'to_surah', 'to_ayah',
        'from_page', 'to_page', 'pages_count', 'grade', 'mistakes', 'note', 'recited_on',
    ];

    protected function casts(): array
    {
        return [
            'type' => RecitationType::class,
            'recited_on' => DateOnly::class,
            'grade' => 'integer',
            'mistakes' => 'integer',
            'from_surah' => 'integer', 'from_ayah' => 'integer', 'to_surah' => 'integer', 'to_ayah' => 'integer',
            'from_page' => 'integer', 'to_page' => 'integer', 'pages_count' => 'integer',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** @return BelongsTo<Surah, $this> */
    public function fromSurah(): BelongsTo
    {
        return $this->belongsTo(Surah::class, 'from_surah');
    }

    /** @return BelongsTo<Surah, $this> */
    public function toSurah(): BelongsTo
    {
        return $this->belongsTo(Surah::class, 'to_surah');
    }

    /** "البقرة 1 – البقرة 141" */
    public function rangeLabel(): string
    {
        $from = $this->fromSurah?->displayName() ?? $this->from_surah;
        $to = $this->toSurah?->displayName() ?? $this->to_surah;

        return "{$from} {$this->from_ayah} – {$to} {$this->to_ayah}";
    }
}
