<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum EnrollmentStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Pending = 'pending';
    case Active = 'active';
    case Completed = 'completed';
    case Dropped = 'dropped';

    public static function translationKey(): string
    {
        return 'enrollment_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'gray',
            self::Active => 'primary',
            self::Completed => 'success',
            self::Dropped => 'danger',
        };
    }

    /** Enrollments that may attend sessions and scan QR codes. */
    public static function attending(): array
    {
        return [self::Active, self::Completed];
    }
}
