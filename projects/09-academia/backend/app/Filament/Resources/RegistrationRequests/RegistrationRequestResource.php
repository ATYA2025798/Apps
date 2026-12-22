<?php

namespace App\Filament\Resources\RegistrationRequests;

use App\Actions\Registration\ConvertRegistrationRequest;
use App\Enums\GroupStatus;
use App\Enums\PaymentPlan;
use App\Enums\RequestStatus;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\MoneyField;
use App\Filament\Concerns\RuleGuard;
use App\Models\Group;
use App\Models\RegistrationRequest;
use App\Models\Student;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RegistrationRequestResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = RegistrationRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static ?int $navigationSort = 5;

    protected static function labelKey(): string
    {
        return 'request';
    }

    protected static function groupKey(): string
    {
        return 'registration';
    }

    public static function getNavigationBadge(): ?string
    {
        $n = RegistrationRequest::query()->where('status', RequestStatus::New->value)->count();

        return $n > 0 ? (string) $n : null;
    }

    /** A brother, a sister or a parent already registered with this phone. */
    private static function otherOwner(?string $phone, RegistrationRequest $request): ?Student
    {
        $student = $phone ? Student::query()->where('phone', $phone)->first() : null;

        return $student && ! ConvertRegistrationRequest::sameName($student->name, $request->name) ? $student : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['course', 'group']))
            ->columns([
                TextColumn::make('name')->label(__('admin.fields.name'))->searchable()->description(fn (RegistrationRequest $r) => $r->phone),
                TextColumn::make('course.title')->label(__('admin.fields.course'))->wrap()->description(fn (RegistrationRequest $r) => $r->group?->code),
                TextColumn::make('city')->label(__('admin.fields.city'))->toggleable(),
                TextColumn::make('message')->label(__('admin.fields.message'))->limit(40)->placeholder('—')->toggleable(),
                TextColumn::make('created_at')->label(__('admin.fields.created_at'))->since()->sortable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->filters([SelectFilter::make('status')->label(__('admin.fields.status'))->options(RequestStatus::class)->default(RequestStatus::New->value)])
            ->recordActions([
                Action::make('whatsapp')->label(__('admin.actions.send_whatsapp'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('success')
                    ->url(fn (RegistrationRequest $r) => 'https://wa.me/'.Phone::forWhatsApp($r->phone), shouldOpenInNewTab: true),
                Action::make('convert')->label(__('admin.actions.convert'))->icon(Heroicon::OutlinedUserPlus)->color('primary')
                    ->visible(fn (RegistrationRequest $r) => in_array($r->status, [RequestStatus::New, RequestStatus::Contacted], true))
                    ->authorize(fn (RegistrationRequest $record) => auth()->user()->can('update', $record))
                    ->fillForm(fn (RegistrationRequest $r) => ['phone' => $r->phone, 'same_person' => false, 'group_id' => $r->group_id, 'payment_plan' => PaymentPlan::Full->value, 'discount_minor' => 0])
                    ->schema([
                        TextInput::make('phone')->label(__('admin.fields.phone'))->tel()->required()->regex(Phone::ANY_REGEX)->live(onBlur: true)->extraInputAttributes(['dir' => 'ltr'])
                            ->helperText(fn (Get $get, RegistrationRequest $record) => ($s = static::otherOwner($get('phone'), $record)) ? __('admin.fields.phone_used_by', ['name' => $s->name]) : null),
                        Toggle::make('same_person')->label(__('admin.fields.same_person'))
                            ->visible(fn (Get $get, RegistrationRequest $record) => static::otherOwner($get('phone'), $record) !== null),
                        Select::make('group_id')->label(__('admin.fields.group'))->required()
                            ->options(fn (RegistrationRequest $record) => Group::query()->where('course_id', $record->course_id)->whereIn('status', [GroupStatus::Open->value, GroupStatus::Running->value])->pluck('code', 'id')),
                        Select::make('payment_plan')->label(__('admin.fields.payment_plan'))->options(PaymentPlan::class)->required()->live(),
                        TextInput::make('installments')->label(__('admin.fields.installments_count'))->numeric()->minValue(2)->maxValue(12)->default(3)
                            ->visible(fn (Get $get) => ($get('payment_plan') instanceof PaymentPlan ? $get('payment_plan')->value : $get('payment_plan')) === PaymentPlan::Installments->value),
                        MoneyField::make('discount_minor', __('admin.fields.discount')),
                    ])
                    ->action(function (RegistrationRequest $record, array $data) {
                        $plan = $data['payment_plan'] instanceof PaymentPlan ? $data['payment_plan'] : PaymentPlan::from($data['payment_plan']);
                        RuleGuard::run(fn () => app(ConvertRegistrationRequest::class)->handle($record, Group::findOrFail($data['group_id']), $plan, (int) ($data['discount_minor'] ?? 0), (int) ($data['installments'] ?? 1), $data['phone'], (bool) ($data['same_person'] ?? false)));
                        Notification::make()->success()->title(__('admin.actions.enrolled'))->send();
                    }),
                Action::make('contacted')->label(__('admin.actions.contacted'))->icon(Heroicon::OutlinedPhone)->color('info')
                    ->visible(fn (RegistrationRequest $r) => $r->status === RequestStatus::New)
                    ->authorize(fn (RegistrationRequest $record) => auth()->user()->can('update', $record))
                    ->action(fn (RegistrationRequest $record) => $record->update(['status' => RequestStatus::Contacted])),
                Action::make('reject')->label(__('admin.actions.reject'))->icon(Heroicon::OutlinedXMark)->color('danger')->requiresConfirmation()
                    ->visible(fn (RegistrationRequest $r) => in_array($r->status, [RequestStatus::New, RequestStatus::Contacted], true))
                    ->authorize(fn (RegistrationRequest $record) => auth()->user()->can('update', $record))
                    ->action(fn (RegistrationRequest $record) => $record->update(['status' => RequestStatus::Rejected])),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageRegistrationRequests::route('/')];
    }
}
