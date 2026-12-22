<?php

namespace App\Filament\Resources\Members\RelationManagers;

use App\Filament\Support\Fmt;
use App\Filament\Support\Plates;
use App\Models\Subscription;
use Filament\Tables\Columns\TextColumn;

/** Subscription table columns shared by the member page and the Subscriptions screen. */
final class SubscriptionColumns
{
    /** @return list<TextColumn> */
    public static function make(bool $withMember = false): array
    {
        $cols = [];
        if ($withMember) {
            $cols[] = TextColumn::make('member.name')->label(__('admin.fields.member'))->searchable()->extraAttributes(['class' => 'ui-name'])
                ->description(fn (Subscription $r) => $r->member?->membership_no);
        }

        return array_merge($cols, [
            TextColumn::make('plan.name')->label(__('admin.fields.plan')),
            TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            TextColumn::make('start_date')->label(__('admin.fields.start_date'))->sortable(),
            TextColumn::make('end_date')->label(__('admin.fields.end_date'))->sortable(),
            TextColumn::make('days_left')->label(__('admin.fields.days_left'))->state(fn (Subscription $r) => in_array($r->status->value, ['active', 'frozen'], true) ? Plates::html($r->daysLeft(), $r->status->value === 'frozen') : null)->placeholder('—'),
            TextColumn::make('frozen_days_used')->label(__('admin.fields.frozen_days_used'))
                ->state(fn (Subscription $r) => __('admin.fields.of', ['n' => $r->frozen_days_used, 'all' => $r->plan?->max_freeze_days]))->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('due')->label(__('admin.fields.due'))->state(fn (Subscription $r) => Fmt::money($r->dueMinor(), $r->currency)),
            TextColumn::make('balance')->label(__('admin.fields.balance'))->state(fn (Subscription $r) => Fmt::money(max(0, $r->balanceMinor()), $r->currency))
                ->color(fn (Subscription $r) => $r->balanceMinor() > 0 && $r->status->value !== 'cancelled' ? 'danger' : null),
        ]);
    }
}
