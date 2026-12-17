<?php

namespace App\Filament\Resources\Certificates;

use App\Actions\Certificates\BulkIssueCertificates;
use App\Actions\Certificates\RevokeCertificate;
use App\Enums\GroupStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\RuleGuard;
use App\Models\Certificate;
use App\Models\Group;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CertificateResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Certificate::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTrophy;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'serial';

    protected static function labelKey(): string
    {
        return 'certificate';
    }

    protected static function groupKey(): string
    {
        return 'registration';
    }

    public static function bulkIssueHeaderAction(): Action
    {
        return Action::make('bulkIssue')->label(__('admin.actions.bulk_issue'))->icon(Heroicon::OutlinedTrophy)->color('warning')
            ->authorize(fn () => auth()->user()->isOffice())
            ->schema([
                Select::make('group_id')->label(__('admin.fields.group'))->required()->searchable()
                    ->options(fn () => Group::query()->whereIn('status', [GroupStatus::Running->value, GroupStatus::Finished->value])->with('course')->orderByDesc('end_date')->get()->mapWithKeys(fn ($g) => [$g->id => $g->label()])),
            ])
            ->action(function (array $data) {
                $r = app(BulkIssueCertificates::class)->handle(Group::findOrFail($data['group_id']), auth()->user());
                $body = collect($r['skipped'])->map(fn ($s) => $s['student'].': '.implode('، ', $s['reasons']))->implode("\n");
                Notification::make()->success()
                    ->title(__('academia.certificate.bulk_done', ['issued' => count($r['issued']), 'skipped' => count($r['skipped'])]))
                    ->body($body !== '' ? __('admin.actions.skipped_list')."\n".$body : null)->persistent()->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('issued_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['enrollment.student', 'enrollment.group.course']))
            ->columns([
                TextColumn::make('serial')->label(__('admin.fields.serial'))->searchable()->copyable()->fontFamily('mono'),
                TextColumn::make('enrollment.student.name')->label(__('admin.fields.student'))
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('enrollment.student', fn ($x) => $x->where('name', 'like', "%{$search}%"))),
                TextColumn::make('enrollment.group.course.title')->label(__('admin.fields.course'))->wrap(),
                TextColumn::make('attendance_pct')->label(__('admin.fields.attendance_pct'))->suffix('%')->toggleable(),
                TextColumn::make('grade_pct')->label(__('admin.fields.grade_pct'))->suffix('%')->placeholder('—')->toggleable(),
                TextColumn::make('issued_at')->label(__('admin.fields.issued_at'))->date('Y-m-d')->sortable(),
                TextColumn::make('revoked')->label(__('admin.fields.status'))->badge()
                    ->state(fn (Certificate $c) => $c->isRevoked() ? __('admin.filters.revoked') : __('admin.filters.valid'))
                    ->color(fn (Certificate $c) => $c->isRevoked() ? 'danger' : 'success')
                    ->tooltip(fn (Certificate $c) => $c->revoke_reason),
            ])
            ->filters([
                Filter::make('valid')->label(__('admin.filters.valid'))->query(fn (Builder $query) => $query->whereNull('revoked_at')),
                Filter::make('revoked')->label(__('admin.filters.revoked'))->query(fn (Builder $query) => $query->whereNotNull('revoked_at')),
            ])
            ->recordActions([
                Action::make('pdf')->label(__('admin.actions.pdf'))->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                    ->url(fn (Certificate $c) => route('certificates.pdf', $c), shouldOpenInNewTab: true),
                Action::make('verify')->label(__('admin.actions.verify'))->icon(Heroicon::OutlinedShieldCheck)->color('gray')
                    ->url(fn (Certificate $c) => $c->verifyUrl(), shouldOpenInNewTab: true),
                Action::make('revoke')->label(__('admin.actions.revoke'))->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                    ->visible(fn (Certificate $c) => ! $c->isRevoked())
                    ->authorize(fn (Certificate $record) => auth()->user()->can('revoke', $record))
                    ->schema([TextInput::make('reason')->label(__('admin.fields.revoke_reason'))->required()->maxLength(255)])
                    ->action(fn (Certificate $record, array $data) => RuleGuard::run(fn () => app(RevokeCertificate::class)->handle($record, $data['reason']))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageCertificates::route('/')];
    }
}
