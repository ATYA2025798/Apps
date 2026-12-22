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
            self::Surveyed, self::Verified, self::Approved, self::Funded => 'gray',
            self::InProgress => 'stone',
            self::HandedOver, self::Closed => 'primary',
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

    /** What the home is made of in the model and the charts (docs/DESIGN.md): on paper, being built, or handed over. */
    public function stuff(): string
    {
        return match ($this) {
            self::InProgress => 'building',
            self::HandedOver, self::Closed => 'done',
            default => 'waiting',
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

    /** The review note is internal and the funding note carries the partner's amount: the owner does not read those two. */
    public function ownerReadsNote(): bool
    {
        return ! in_array($this, [self::Surveyed, self::Verified, self::Funded], true);
    }
}
