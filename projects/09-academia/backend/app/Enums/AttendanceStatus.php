<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum AttendanceStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Excused = 'excused';

    public static function translationKey(): string
    {
        return 'attendance_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Late => 'warning',
            self::Absent => 'danger',
            self::Excused => 'gray',
        };
    }

    /** Counts towards the attendance rate (present or late). */
    public function counts(): bool
    {
        return $this === self::Present || $this === self::Late;
    }
}
