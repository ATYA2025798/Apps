<?php

namespace App\Filament\Resources\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Resources\Members\MemberResource;
use App\Filament\Resources\Members\RelationManagers\SubscriptionColumns;
use App\Filament\Resources\Subscriptions\Pages\ManageSubscriptions;
use App\Filament\Support\SubscriptionActions;
use App\Models\Subscription;
use App\Support\Clock;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Spec §5 "Subscriptions (تجديد، تجميد، إلغاء)". New subscriptions are created from a member (subscribe / renew). */
class SubscriptionResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'subscription';
    }

    protected static function groupKey(): string
    {
        return 'members';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        $today = Clock::today();

        return $table
            ->defaultSort('end_date', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['member', 'plan', 'payments', 'freezes']))
            ->columns(SubscriptionColumns::make(withMember: true))
            ->recordUrl(fn (Subscription $r) => $r->member && ! $r->member->trashed() ? MemberResource::getUrl('edit', ['record' => $r->member]) : null)
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(SubscriptionStatus::class),
                SelectFilter::make('plan_id')->label(__('admin.fields.plan'))->relationship('plan', 'name'),
                Filter::make('expiring')->label(__('admin.widgets.expiring'))
                    ->query(fn (Builder $query) => $query->where('status', 'active')->whereBetween('end_date', [$today, Clock::addDays($today, 7)])),
                Filter::make('unpaid')->label(__('admin.fields.balance'))
                    ->query(fn (Builder $query) => $query->where('status', '!=', 'cancelled')
                        ->whereRaw('(price_minor - discount_minor) > (select coalesce(sum(amount_minor),0) from payments where payments.subscription_id = subscriptions.id and payments.deleted_at is null and payments.currency = subscriptions.currency)')),
            ])
            ->recordActions([
                SubscriptionActions::subscribe(),
                ActionGroup::make([
                    SubscriptionActions::addPayment(), SubscriptionActions::freeze(), SubscriptionActions::whatsapp(), SubscriptionActions::cancel(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageSubscriptions::route('/')];
    }
}
