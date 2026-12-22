<?php

namespace App\Filament\Resources\BillingPeriods;

use App\Actions\Billing\IssuePeriod;
use App\Enums\PeriodStatus;
use App\Enums\PeriodType;
use App\Exceptions\BusinessRuleException;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\BillingPeriods\Pages\ManageBillingPeriods;
use App\Filament\Support\Fmt;
use App\Models\BillingPeriod;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;

/** Weekly / monthly billing periods. «Issue» creates the bills; it can be re-run for late readings until the period is closed. */
class BillingPeriodResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = BillingPeriod::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 1;

    protected static function labelKey(): string
    {
        return 'billing_period';
    }

    protected static function groupKey(): string
    {
        return 'billing';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('type')->label(__('admin.fields.period_type'))->options(PeriodType::class)->required()->default('weekly')->live(),
            DatePicker::make('starts_on')->label(__('admin.fields.starts_on'))->required()->live()
                ->afterStateUpdated(function ($state, $set, Get $get) {
                    if ($state) {
                        $t = $get('type');
                        $t = $t instanceof PeriodType ? $t : PeriodType::tryFrom((string) $t);
                        $start = Carbon::parse($state);
                        $set('ends_on', ($t === PeriodType::Monthly ? $start->copy()->addMonth()->subDay() : $start->copy()->addDays(6))->toDateString());
                    }
                }),
            DatePicker::make('ends_on')->label(__('admin.fields.ends_on'))->required()->afterOrEqual('starts_on')
                ->rule(fn (Get $get, ?BillingPeriod $record) => function (string $attribute, $value, Closure $fail) use ($get, $record) {
                    $type = $get('type');
                    $type = $type instanceof PeriodType ? $type->value : $type;
                    $overlap = BillingPeriod::query()->where('type', $type)
                        ->whereDate('starts_on', '<=', $value)->whereDate('ends_on', '>=', $get('starts_on'))
                        ->when($record, fn ($query) => $query->whereKeyNot($record->id))->exists();
                    if ($overlap) {
                        $fail(__('muwalledi.errors.period_overlap'));
                    }
                }),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_on', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->withCount('bills')->withSum('bills', 'amount_minor')->withSum('bills', 'paid_minor'))
            ->columns([
                TextColumn::make('type')->label(__('admin.fields.period_type')),
                TextColumn::make('starts_on')->label(__('admin.fields.starts_on').' / '.__('admin.fields.ends_on'))->date('Y-m-d')->sortable()
                    ->description(fn (BillingPeriod $p) => $p->ends_on->format('Y-m-d')),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
                TextColumn::make('bills_count')->label(__('admin.resources.bill.many')),
                TextColumn::make('bills_sum_amount_minor')->label(__('admin.fields.amount'))->formatStateUsing(fn ($state) => Fmt::money((int) $state)),
                TextColumn::make('collection')->label(__('admin.fields.collection_rate'))
                    ->state(fn (BillingPeriod $p) => $p->bills_sum_amount_minor ? round($p->bills_sum_paid_minor * 100 / $p->bills_sum_amount_minor).'%' : '-'),
                TextColumn::make('issue_report')->label(__('admin.fields.issue_report'))->wrap()->extraCellAttributes(['style' => 'min-width: 14rem'])
                    ->state(fn (BillingPeriod $p) => $p->issue_report ? self::reportText($p->issue_report) : '-'),
            ])
            ->recordActions([
                self::issueAction(),
                Action::make('close')->label(__('admin.actions.close_period'))->icon(Heroicon::OutlinedLockClosed)->color('gray')->iconButton()->tooltip(__('admin.actions.close_period'))
                    ->visible(fn (BillingPeriod $p) => $p->status === PeriodStatus::Issued && auth()->user()->can('update', $p))
                    ->requiresConfirmation()->modalDescription(__('admin.messages.close_period_desc'))
                    ->action(fn (BillingPeriod $p) => $p->update(['status' => PeriodStatus::Closed, 'closed_at' => now()])),
            ]);
    }

    public static function reportText(array $r): string
    {
        $parts = [__('admin.messages.issued_n', ['n' => $r['issued'] ?? 0, 'amount' => Fmt::money((int) ($r['total_minor'] ?? 0))])];
        if (! empty($r['missing_readings'])) {
            $parts[] = __('admin.messages.missing_readings', ['n' => count($r['missing_readings']), 'list' => implode(__('muwalledi.list_separator'), array_slice($r['missing_readings'], 0, 8))]);
        }
        if (! empty($r['missing_tariffs'])) {
            $parts[] = __('admin.messages.missing_tariffs', ['n' => count($r['missing_tariffs'])]);
        }
        if (! empty($r['above_cap'])) {
            $parts[] = __('admin.cap.report', ['cap' => Fmt::money((int) $r['cap_minor'])]);
        }

        return implode(' · ', $parts);
    }

    public static function issueAction(): Action
    {
        return Action::make('issue')->label(fn (BillingPeriod $p) => $p->status === PeriodStatus::Open ? __('admin.actions.issue') : __('admin.actions.reissue'))
            ->icon(Heroicon::OutlinedDocumentPlus)->color('primary')
            ->visible(fn (BillingPeriod $p) => $p->status !== PeriodStatus::Closed && auth()->user()->can('update', $p))
            ->requiresConfirmation()->modalDescription(__('admin.messages.issue_desc'))
            ->action(function (BillingPeriod $p) {
                try {
                    $r = app(IssuePeriod::class)->handle($p, auth()->user());
                    Notification::make()->title(self::reportText($r))
                        ->{(! empty($r['missing_readings']) || ! empty($r['missing_tariffs']) || $r['above_cap']) ? 'warning' : 'success'}()
                        ->persistent()->send();
                } catch (BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function getPages(): array
    {
        return ['index' => ManageBillingPeriods::route('/')];
    }
}
