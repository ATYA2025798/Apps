<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\ExceptionType;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A day off, a late start (delay) or special hours for one date. */
class ScheduleException extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['doctor_id', 'date', 'type', 'delay_minutes', 'starts_at', 'ends_at', 'note'];

    protected function casts(): array
    {
        return ['date' => DateOnly::class, 'type' => ExceptionType::class, 'delay_minutes' => 'integer'];
    }

    /** Minutes the doctor starts late on a date (0 = on time). */
    public static function delayMinutes(int $doctorId, string $date): int
    {
        return (int) self::query()->where('doctor_id', $doctorId)->where('date', $date)->where('type', ExceptionType::Delay)->value('delay_minutes');
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
