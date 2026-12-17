<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum RecitationType: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case NewMemorization = 'new';
    case NearReview = 'near_review';
    case FarReview = 'far_review';

    public static function translationKey(): string
    {
        return 'recitation_type';
    }

    public function color(): string
    {
        return match ($this) {
            self::NewMemorization => 'primary',
            self::NearReview => 'info',
            self::FarReview => 'gray',
        };
    }
}
