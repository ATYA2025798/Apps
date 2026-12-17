<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\PageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** Derived table: one row per (student, memorized page). Rebuilt by the review engine on every recitation. */
class PageProgress extends Model
{
    protected $table = 'page_progress';

    protected $fillable = ['student_id', 'page', 'status', 'last_grade', 'last_recited_on', 'due_on', 'times_recited'];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'last_recited_on' => DateOnly::class,
            'due_on' => DateOnly::class,
            'page' => 'integer',
            'last_grade' => 'integer',
            'times_recited' => 'integer',
        ];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** Status as of $today: a memorized page whose due date has arrived is "review_due"; weak stays weak. */
    public function effectiveStatus(?Carbon $today = null): PageStatus
    {
        if ($this->status === PageStatus::Weak) {
            return PageStatus::Weak;
        }
        $today ??= today('Asia/Gaza');

        return $this->due_on && $this->due_on->lte($today) ? PageStatus::ReviewDue : PageStatus::Memorized;
    }
}
