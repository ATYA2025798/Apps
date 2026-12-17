<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\ScopedThroughStudent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use Auditable, ScopedThroughStudent, SoftDeletes;

    protected $fillable = ['student_id', 'examiner_id', 'juz_from', 'juz_to', 'score', 'exam_date', 'notes'];

    protected function casts(): array
    {
        return ['exam_date' => DateOnly::class, 'score' => 'integer', 'juz_from' => 'integer', 'juz_to' => 'integer'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }
}
