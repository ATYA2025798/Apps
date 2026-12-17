<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;

enum VideoStatus: string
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
