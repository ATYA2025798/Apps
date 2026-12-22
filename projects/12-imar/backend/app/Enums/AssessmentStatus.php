<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum AssessmentStatus: string implements HasColor, HasIcon, HasLabelContract
{
    use HasLabel;

    case Draft = 'draft';
    case Submitted = 'submitted';
    case Returned = 'returned';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public static function translationKey(): string
    {
        return 'assessment_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::Submitted => 'info',
            self::Returned => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Draft => 'heroicon-o-pencil',
            self::Submitted => 'heroicon-o-inbox-arrow-down',
            self::Returned => 'heroicon-o-arrow-uturn-left',
            self::Approved => 'heroicon-o-check-badge',
            self::Rejected => 'heroicon-o-x-circle',
        };
    }

    /** A reviewer may act on it. */
    public function isReviewable(): bool
    {
        return $this === self::Submitted;
    }

    /** Also a returned one: its engineer may never send it again, and it holds the home until it is closed. */
    public function isRejectable(): bool
    {
        return $this === self::Submitted || $this === self::Returned;
    }
}
