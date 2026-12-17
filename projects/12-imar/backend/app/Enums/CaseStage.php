<?php

namespace App\Enums;

use App\Enums\Concerns\HasLabel;
use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel as HasLabelContract;

enum CaseStage: string implements HasColor, HasIcon, HasLabelContract
{
    use HasLabel;

    case Surveyed = 'surveyed';
    case Verified = 'verified';
    case Approved = 'approved';
    case Funded = 'funded';
    case InProgress = 'in_progress';
    case HandedOver = 'handed_over';
    case Closed = 'closed';

    public static function translationKey(): string
    {
        return 'case_stage';
    }

    public function color(): string
    {
        return match ($this) {
            self::Surveyed => 'gray',
            self::Verified => 'info',
            self::Approved => 'violet',
            self::Funded => 'teal',
            self::InProgress => 'warning',
            self::HandedOver => 'success',
            self::Closed => 'stone',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Surveyed => 'heroicon-o-clipboard-document-list',
            self::Verified => 'heroicon-o-magnifying-glass',
            self::Approved => 'heroicon-o-check-badge',
            self::Funded => 'heroicon-o-banknotes',
            self::InProgress => 'heroicon-o-wrench-screwdriver',
            self::HandedOver => 'heroicon-o-key',
            self::Closed => 'heroicon-o-archive-box',
        };
    }

    /** Brand hex (brand/tokens.json → color.stage). */
    public function hex(): string
    {
        return match ($this) {
            self::Surveyed => '#57534E',
            self::Verified => '#1D4ED8',
            self::Approved => '#6D28D9',
            self::Funded => '#0F766E',
            self::InProgress => '#B45309',
            self::HandedOver => '#15803D',
            self::Closed => '#44403C',
        };
    }

    public function position(): int
    {
        return array_search($this, self::cases(), true);
    }

    /** Stages move forward one step at a time only (spec §3). */
    public function next(): ?self
    {
        return self::cases()[$this->position() + 1] ?? null;
    }
}
