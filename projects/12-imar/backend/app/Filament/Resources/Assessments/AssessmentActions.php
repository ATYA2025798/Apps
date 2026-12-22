<?php

namespace App\Filament\Resources\Assessments;

use App\Actions\Assessments\ReviewAssessment;
use App\Enums\AssessmentStatus;
use App\Filament\Support\RunsActions;
use App\Models\Assessment;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Support\Icons\Heroicon;

/** Reviewer decisions, shared by the table and the review page. */
final class AssessmentActions
{
    private static function can(Assessment $a): bool
    {
        return $a->status->isReviewable() && auth()->user()->can('review', $a);
    }

    /** Photos travel after the text: the reviewer should know when some are not here yet. */
    private static function photoWarning(Assessment $a): ?string
    {
        $total = $a->photos()->count();
        $missing = $total - $a->photos()->whereNotNull('completed_at')->count();

        return match (true) {
            $total === 0 => __('admin.help.approve_no_photos'),
            $missing > 0 => __('admin.help.approve_photos_uploading', ['missing' => $missing, 'total' => $total]),
            default => null,
        };
    }

    public static function approve(): Action
    {
        return Action::make('approve')->label(__('admin.actions.approve'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn (Assessment $record) => self::can($record))
            ->disabled(fn (Assessment $record) => $record->unit?->hasOpenDuplicateFlag())
            ->tooltip(fn (Assessment $record) => $record->unit?->hasOpenDuplicateFlag() ? __('imar.errors.open_duplicate_flag') : null)
            ->modalDescription(fn (Assessment $record) => self::photoWarning($record))
            ->schema([Textarea::make('note')->label(__('admin.fields.review_note'))->rows(2)])
            ->action(fn (Assessment $record, array $data) => RunsActions::run(
                fn () => app(ReviewAssessment::class)->approve($record, auth()->user(), $data['note'] ?? null), __('admin.notify.approved')));
    }

    public static function return(): Action
    {
        return Action::make('return')->label(__('admin.actions.return_to_engineer'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->visible(fn (Assessment $record) => self::can($record))
            ->schema([Textarea::make('note')->label(__('admin.fields.review_note'))->helperText(__('admin.help.return_note'))->required()->rows(3)])
            ->action(fn (Assessment $record, array $data) => RunsActions::run(
                fn () => app(ReviewAssessment::class)->return($record, auth()->user(), $data['note']), __('admin.notify.returned')));
    }

    public static function reject(): Action
    {
        return Action::make('reject')->label(__('admin.actions.reject'))->icon(Heroicon::OutlinedXCircle)->color('danger')
            ->visible(fn (Assessment $record) => $record->status->isRejectable() && auth()->user()->can('review', $record))
            ->requiresConfirmation()
            ->modalDescription(fn (Assessment $record) => $record->status === AssessmentStatus::Returned ? __('admin.help.reject_returned') : null)
            ->schema([Textarea::make('note')->label(__('admin.fields.review_note'))->required()->rows(2)])
            ->action(fn (Assessment $record, array $data) => RunsActions::run(
                fn () => app(ReviewAssessment::class)->reject($record, auth()->user(), $data['note']), __('admin.notify.rejected')));
    }
}
