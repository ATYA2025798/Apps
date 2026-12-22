<?php

namespace App\Filament\Resources\Installments;

use App\Actions\Payments\RecordPayment;
use App\Actions\Payments\VoidPayment;
use App\Enums\EnrollmentStatus;
use App\Enums\PaymentMethod;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\RuleGuard;
use App\Models\Installment;
use App\Support\InstallmentReminder;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Installments + the reminder list (spec §3: "due within 3 days" with wa.me buttons). */
class InstallmentResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Installment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static ?int $navigationSort = 3;

    protected static function labelKey(): string
    {
        return 'installment';
    }

    protected static function groupKey(): string
    {
        return 'registration';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Installment::query()->needsReminder()->count();

        return $n > 0 ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function payAction(): Action
    {
        return Action::make('pay')->label(__('admin.actions.pay'))->icon(Heroicon::OutlinedCheckBadge)->color('success')
            ->visible(fn (Installment $i) => ! $i->isPaid())
            ->authorize(fn (Installment $record) => auth()->user()->can('pay', $record))
            ->schema([Select::make('method')->label(__('admin.fields.payment_method'))->options(PaymentMethod::class)->default(PaymentMethod::Cash->value)->required()])
            ->action(function (Installment $record, array $data) {
                $m = $data['method'] instanceof PaymentMethod ? $data['method'] : PaymentMethod::from($data['method']);
                $paid = RuleGuard::run(fn () => app(RecordPayment::class)->handle($record, $m, auth()->user()));
                Notification::make()->success()->title(__('academia.payment.recorded', ['receipt' => $paid->receipt_no]))->send();
            });
    }

    public static function remindAction(): Action
    {
        return Action::make('remind')->label(__('admin.actions.remind'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('success')
            ->visible(fn (Installment $i) => ! $i->isPaid() && $i->enrollment->status !== EnrollmentStatus::Dropped)
            ->authorize(fn (Installment $record) => auth()->user()->can('update', $record))
            ->action(function (Installment $record, $livewire) {
                $record->update(['reminded_at' => now()]);
                $link = app(InstallmentReminder::class)->link($record);
                if ($link) {
                    $livewire->js('window.open('.json_encode($link).', "_blank")');
                }
            });
    }

    /** Paid on the wrong student or the wrong installment: only the admin can take it back, with a reason. */
    public static function voidAction(): Action
    {
        return Action::make('void')->label(__('admin.actions.void_payment'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('danger')
            ->visible(fn (Installment $i) => $i->isPaid())
            ->authorize(fn (Installment $record) => auth()->user()->can('void', $record))
            ->modalDescription(fn (Installment $record) => __('admin.actions.void_help', ['receipt' => $record->receipt_no, 'name' => $record->enrollment->student->name, 'amount' => $record->formattedAmount()]))
            ->schema([TextInput::make('reason')->label(__('admin.actions.void_reason'))->required()->maxLength(200)])
            ->action(function (Installment $record, array $data) {
                RuleGuard::run(fn () => app(VoidPayment::class)->handle($record, auth()->user(), $data['reason']));
                Notification::make()->success()->title(__('admin.actions.payment_voided'))->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('due_date')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['enrollment.student', 'enrollment.group.course']))
            ->columns([
                TextColumn::make('enrollment.student.name')->label(__('admin.fields.student'))->description(fn (Installment $i) => $i->enrollment->student->phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('enrollment.student', fn ($x) => $x->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))),
                TextColumn::make('enrollment.group.code')->label(__('admin.fields.group'))->description(fn (Installment $i) => $i->enrollment->group->course->title)->wrap()->toggleable(),
                TextColumn::make('sequence')->label(__('admin.fields.sequence')),
                TextColumn::make('amount_minor')->label(__('admin.fields.amount'))->state(fn (Installment $i) => $i->formattedAmount()),
                TextColumn::make('due_date')->label(__('admin.fields.due_date'))->date('Y-m-d')->sortable(),
                TextColumn::make('state')->label(__('admin.fields.state'))->badge()->state(fn (Installment $i) => $i->state()),
                TextColumn::make('receipt_no')->label(__('admin.fields.receipt_no'))->state(fn (Installment $i) => $i->isPaid() ? $i->receipt_no : null)->placeholder('—')->toggleable(),
                TextColumn::make('reminded_at')->label(__('admin.fields.reminded_at'))->since()->placeholder('—')->toggleable(),
            ])
            ->filters([
                Filter::make('needs_reminder')->label(__('admin.filters.needs_reminder'))->default()->query(fn (Builder $query) => $query->needsReminder()),
                Filter::make('overdue')->label(__('admin.filters.overdue'))->query(fn (Builder $query) => $query->overdue()),
                Filter::make('unpaid')->label(__('admin.filters.unpaid'))->query(fn (Builder $query) => $query->unpaid()),
                SelectFilter::make('payment_method')->label(__('admin.fields.payment_method'))->options(PaymentMethod::class),
            ])
            ->recordActions([static::remindAction(), static::payAction(), static::voidAction()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageInstallments::route('/')];
    }
}
