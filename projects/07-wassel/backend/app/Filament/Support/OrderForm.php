<?php

namespace App\Filament\Support;

use App\Actions\Orders\CreateOrder;
use App\Enums\FeePayer;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Merchant;
use App\Models\Order;
use App\Models\Zone;
use App\Support\Money;
use App\Support\Phone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Exceptions\Halt;

/**
 * "New order" form shared by dispatchers and the merchant portal: the customer's phone brings up his saved
 * addresses; otherwise a descriptive address + zone (+ optional pin) is saved for next time.
 */
final class OrderForm
{
    /** @return list<Component> */
    public static function components(): array
    {
        $user = auth()->user();

        return [
            Section::make(__('admin.sections.customer'))->columns(2)->schema([
                Select::make('merchant_id')->label(__('admin.fields.merchant'))->required()->searchable()
                    ->options(fn () => Merchant::query()->active()->orderBy('name')->pluck('name', 'id'))
                    ->visible(fn () => auth()->user()->isStaff())
                    ->live()->afterStateUpdated(fn (Set $set, ?string $state) => $set('fee_payer', $state ? Merchant::query()->find($state)?->default_fee_payer?->value : null)),
                TextInput::make('customer_phone')->label(__('admin.fields.customer_phone'))->tel()->required()
                    ->regex(Phone::ANY_REGEX)->extraInputAttributes(['dir' => 'ltr'])->live(onBlur: true)
                    ->afterStateUpdated(function (Set $set, ?string $state) {
                        $c = $state ? Customer::query()->visibleTo(auth()->user())->where('phone', $state)->first() : null;
                        $set('customer_name', $c?->name);
                        $set('address_id', $c?->addresses()->value('id'));
                    }),
                TextInput::make('customer_name')->label(__('admin.fields.customer_name'))->maxLength(120),
                Select::make('address_id')->label(__('admin.fields.saved_address'))->live()
                    ->options(function (Get $get) {
                        $c = $get('customer_phone') ? Customer::query()->visibleTo(auth()->user())->where('phone', $get('customer_phone'))->first() : null;

                        return $c ? $c->addresses()->with('zone')->get()->mapWithKeys(fn ($a) => [$a->id => $a->label().' ('.__('admin.fields.uses', ['n' => $a->uses_count]).')'])->all() : [];
                    })
                    ->placeholder(__('admin.fields.new_address'))
                    ->helperText(__('admin.help.saved_address')),
            ]),
            Section::make(__('admin.sections.address'))->columns(2)->visible(fn (Get $get) => blank($get('address_id')))->schema([
                Select::make('zone_id')->label(__('admin.fields.zone'))->required()->options(fn () => Zone::query()->active()->orderBy('name')->pluck('name', 'id')),
                Textarea::make('address_description')->label(__('admin.fields.address_description'))->required()->minLength(5)->maxLength(500)
                    ->placeholder(__('admin.help.address_placeholder'))->rows(2),
                TextInput::make('lat')->label(__('admin.fields.lat'))->numeric()->minValue(-90)->maxValue(90)->requiredWith('lng')->extraInputAttributes(['dir' => 'ltr']),
                TextInput::make('lng')->label(__('admin.fields.lng'))->numeric()->minValue(-180)->maxValue(180)->requiredWith('lat')->extraInputAttributes(['dir' => 'ltr']),
            ]),
            Section::make(__('admin.sections.money'))->columns(3)->schema([
                TextInput::make('cod')->label(__('admin.fields.cod_amount'))->numeric()->minValue(0)->maxValue(1000000)->required()->default(0)->suffix('₪')
                    ->helperText(__('admin.help.cod')),
                TextInput::make('goods')->label(__('admin.fields.goods_value'))->numeric()->minValue(0)->maxValue(1000000)->suffix('₪'),
                Select::make('fee_payer')->label(__('admin.fields.fee_payer'))->options(FeePayer::class)
                    ->default(fn () => auth()->user()->merchant?->default_fee_payer?->value),
                Textarea::make('notes')->label(__('admin.fields.notes'))->maxLength(1000)->rows(2)->columnSpanFull(),
            ]),
        ];
    }

    /** Filament form state → CreateOrder. */
    public static function create(array $data): Order
    {
        $user = auth()->user();
        $merchant = $user->isMerchant() ? $user->merchant : Merchant::query()->find($data['merchant_id'] ?? 0);
        abort_unless($merchant && $user->can('create', Order::class), 403);
        try {
            return app(CreateOrder::class)->handle($merchant, [
                'customer_phone' => $data['customer_phone'],
                'customer_name' => $data['customer_name'] ?? null,
                'address_id' => $data['address_id'] ?? null,
                'zone_id' => $data['zone_id'] ?? null,
                'address_description' => $data['address_description'] ?? null,
                'lat' => filled($data['lat'] ?? null) ? (float) $data['lat'] : null,
                'lng' => filled($data['lng'] ?? null) ? (float) $data['lng'] : null,
                'cod_amount' => Money::toMinor($data['cod'] ?? 0),
                'goods_value' => Money::toMinor($data['goods'] ?? ($data['cod'] ?? 0)),
                'fee_payer' => $data['fee_payer'] ?? null,
                'notes' => $data['notes'] ?? null,
            ], $user)['order'];
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            throw new Halt;
        }
    }
}
