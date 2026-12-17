<?php

namespace App\Filament\Pages;

use App\Actions\Cases\AdvanceCase;
use App\Enums\CaseStage;
use App\Filament\Support\RunsActions;
use App\Models\Area;
use App\Models\CaseFile;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;

/**
 * Spec §5 "Cases — kanban by stage". One column per stage (newest 25 cards each + the total). A card moves only
 * to the next stage, through AdvanceCase (role + preconditions), so the board can never skip a stage.
 */
class CasesBoard extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedViewColumns;

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.cases-board';

    protected Width|string|null $maxContentWidth = Width::Full;

    public ?string $areaId = null;

    public const PER_COLUMN = 25;

    public static function getNavigationGroup(): ?string
    {
        return __('admin.nav.cases');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.board.title');
    }

    public function getTitle(): string
    {
        return __('admin.board.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->can('viewAny', CaseFile::class) ?? false;
    }

    public function advance(int $caseId): void
    {
        $case = CaseFile::query()->visibleTo(auth()->user())->findOrFail($caseId);
        $next = $case->stage->next();
        if ($next) {
            RunsActions::run(fn () => app(AdvanceCase::class)->handle($case, $next, auth()->user()), __('admin.notify.stage_moved'));
        }
    }

    protected function getViewData(): array
    {
        $user = auth()->user();
        $base = fn () => CaseFile::query()->visibleTo($user)
            ->when($this->areaId, fn ($q) => $q->whereHas('unit.building', fn ($b) => $b->where('area_id', $this->areaId)));
        $columns = [];
        foreach (CaseStage::cases() as $stage) {
            $columns[$stage->value] = [
                'stage' => $stage,
                'total' => $base()->where('stage', $stage->value)->count(),
                'cards' => $base()->where('stage', $stage->value)->with(['unit.building.area', 'unit.latestAssessment', 'partner'])
                    ->orderByDesc('stage_changed_at')->limit(self::PER_COLUMN)->get(),
            ];
        }

        return [
            'columns' => $columns,
            'areas' => Area::query()->visibleTo($user)->orderBy('code')->get(),
            'user' => $user,
        ];
    }
}
