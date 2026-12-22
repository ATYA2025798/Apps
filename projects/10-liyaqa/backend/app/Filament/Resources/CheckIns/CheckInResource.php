<?php

namespace App\Filament\Resources\CheckIns;

use App\Enums\CheckInResult;
use App\Enums\DenyReason;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\CheckIns\Pages\ManageCheckIns;
use App\Filament\Support\Fmt;
use App\Models\CheckIn;
use App\Support\Clock;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Spec §5 "Check-ins (سجل + سبب الرفض)" — append-only log of every scan. */
class CheckInResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = CheckIn::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'check_in';
    }

    protected static function groupKey(): string
    {
        return 'door';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('checked_at', 'desc')
            ->poll('30s')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['member', 'section', 'checker']))
            ->columns([
                TextColumn::make('checked_at')->label(__('admin.fields.checked_at'))->sortable()->formatStateUsing(fn (CheckIn $r) => Fmt::local($r->checked_at)),
                TextColumn::make('member.name')->label(__('admin.fields.member'))->searchable()->extraAttributes(['class' => 'ui-name'])->placeholder(__('enums.deny_reason.unknown_card'))
                    ->description(fn (CheckIn $r) => $r->member?->membership_no),
                TextColumn::make('section.name')->label(__('admin.fields.section')),
                TextColumn::make('result')->label(__('admin.fields.result'))->badge(),
                TextColumn::make('reason')->label(__('admin.fields.reason'))->badge(),
                IconColumn::make('counted')->label(__('admin.fields.counted'))->boolean(),
                IconColumn::make('mismatch')->label(__('admin.fields.mismatch'))->icon(fn (bool $state) => $state ? Heroicon::OutlinedExclamationTriangle : null)->color('warning')
                    ->state(fn (CheckIn $r) => $r->client_result !== null && $r->client_result !== $r->result)->toggleable(),
                TextColumn::make('device_id')->label(__('admin.fields.device'))->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('checker.name')->label(__('admin.fields.checked_by'))->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('result')->label(__('admin.fields.result'))->options(CheckInResult::class),
                SelectFilter::make('reason')->label(__('admin.fields.reason'))->options(DenyReason::class),
                SelectFilter::make('section_id')->label(__('admin.fields.section'))->relationship('section', 'name'),
                TernaryFilter::make('counted')->label(__('admin.fields.counted')),
                Filter::make('today')->label(__('admin.widgets.checkins_today'))->default()
                    ->query(fn (Builder $query) => $query->whereBetween('checked_at', Clock::dayRange(Clock::today()))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageCheckIns::route('/')];
    }
}
