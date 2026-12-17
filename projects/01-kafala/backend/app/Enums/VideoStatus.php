<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum VideoStatus: string implements HasColor, HasLabelContract
{
    use HasLabel;

    case Uploading = 'uploading';
    case Processing = 'processing';
    case Ready = 'ready';
    case Failed = 'failed';

    public static function translationKey(): string
    {
        return 'video_status';
    }

    public function color(): string
    {
        return match ($this) {
            self::Uploading => 'gray',
            self::Processing => 'warning',
            self::Ready => 'success',
            self::Failed => 'danger',
        };
    }
}
