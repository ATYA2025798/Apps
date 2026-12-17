<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\AttendanceStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\ScopedThroughStudent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use Auditable, ScopedThroughStudent;

    protected $fillable = ['client_uuid', 'student_id', 'circle_id', 'recorded_by', 'date', 'status', 'parent_notified_at'];

    protected function casts(): array
    {
        return ['date' => DateOnly::class, 'status' => AttendanceStatus::class, 'parent_notified_at' => 'datetime'];
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Circle, $this> */
    public function circle(): BelongsTo
    {
        return $this->belongsTo(Circle::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
