<?php

namespace App\Models;

use App\Enums\Weekday;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Weekly working block of a doctor (local times, Asia/Gaza). */
class Schedule extends Model
{
    use Auditable, HasFactory;

    protected $fillable = ['doctor_id', 'weekday', 'starts_at', 'ends_at', 'slot_minutes', 'walk_in_capacity'];

    protected function casts(): array
    {
        return ['weekday' => Weekday::class, 'slot_minutes' => 'integer', 'walk_in_capacity' => 'integer'];
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
