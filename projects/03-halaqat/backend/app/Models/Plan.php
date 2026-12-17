<?php

namespace App\Models;

use App\Enums\Direction;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\ScopedThroughStudent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plan extends Model
{
    use Auditable, ScopedThroughStudent;

    public const DEFAULT_REVIEW_PAGES = 5;

    protected $fillable = ['student_id', 'daily_new_lines', 'daily_review_pages', 'direction'];

    protected function casts(): array
    {
        return ['direction' => Direction::class, 'daily_new_lines' => 'integer', 'daily_review_pages' => 'integer'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
