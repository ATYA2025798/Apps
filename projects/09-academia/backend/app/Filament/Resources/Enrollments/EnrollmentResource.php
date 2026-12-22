<?php

namespace App\Filament\Resources\Enrollments;

use App\Actions\Certificates\IssueCertificate;
use App\Actions\Enrollments\DropEnrollment;
use App\Actions\Enrollments\EnrollStudent;
use App\Actions\Enrollments\ReinstateEnrollment;
use App\Actions\Enrollments\TransferEnrollment;
use App\Enums\EnrollmentStatus;
use App\Enums\GroupStatus;
use App\Enums\PaymentPlan;
use App\Filament\Concerns\LocalizedResource;
use App\Filament\Concerns\MoneyField;
use App\Filament\Concerns\RuleGuard;
use App\Models\Enrollment;
use App\Models\Group;
use App\Models\Student;
use App\Queries\EnrollmentProgress;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EnrollmentResource extends Resource
{
    use LocalizedResource;

    protected static ?string $model = Enrollment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 2;

    protected static function labelKey(): string
    {
        return 'enrollment';
    }

    protected static function groupKey(): string
    {
        return 'registration';
    }

    public static function canEdit($record): bool
    {
        return false; // changes go through actions (drop, payments)
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('student_id')->label(__('admin.fields.student'))->required()->searchable()
                ->getSearchResultsUsing(fn (string $search) => Student::query()->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%")->limit(30)->get()->mapWithKeys(fn ($s) => [$s->id => $s->name.'، '.$s->phone]))
                ->getOptionLabelUsing(fn ($value) => Student::find($value)?->name),
            Select::make('group_id')->label(__('admin.fields.group'))->required()->searchable()->live()
                ->options(fn () => Group::query()->whereIn('status', [GroupStatus::Open->value, GroupStatus::Running->value])->with('course')->get()->mapWithKeys(fn ($g) => [$g->id => $g->label()])),
            Select::make('payment_plan')->label(__('admin.fields.payment_plan'))->options(PaymentPlan::class)->default(PaymentPlan::Full->value)->required()->live(),
            TextInput::make('installments')->label(__('admin.fields.installments_count'))->numeric()->minValue(2)->maxValue(12)->default(3)
                ->visible(fn (Get $get) => ($get('payment_plan') instanceof PaymentPlan ? $get('payment_plan')->value : $get('payment_plan')) === PaymentPlan::Installments->value)->required(),
            MoneyField::make('discount_minor', __('admin.fields.discount'))->default(0)
                ->helperText(fn (Get $get) => ($g = Group::find($get('group_id'))) ? __('admin.fields.list_price').': '.$g->course->formattedPrice() : null),
            Textarea::make('notes')->label(__('admin.fields.notes'))->rows(2)->columnSpanFull(),
        ])->columns(2);
    }

    public static function enroll(array $data): Enrollment
    {
        return RuleGuard::run(fn () => app(EnrollStudent::class)->handle(
            Student::findOrFail($data['student_id']),
            Group::findOrFail($data['group_id']),
            $data['payment_plan'] instanceof PaymentPlan ? $data['payment_plan'] : PaymentPlan::from($data['payment_plan']),
            (int) ($data['discount_minor'] ?? 0),
            (int) ($data['installments'] ?? 1),
            $data['notes'] ?? null,
        ));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('enrolled_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['student', 'group.course'])->withSum(['installments as paid_sum' => fn ($i) => $i->whereNotNull('paid_at')], 'amount_minor'))
            ->columns([
                TextColumn::make('student.name')->label(__('admin.fields.student'))->description(fn (Enrollment $e) => $e->student->phone)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('student', fn ($x) => $x->where('name', 'like', "%{$search}%")->orWhere('phone', 'like', "%{$search}%"))),
                TextColumn::make('group.code')->label(__('admin.fields.group'))->description(fn (Enrollment $e) => $e->group->course->title)->wrap(),
                TextColumn::make('price_minor')->label(__('admin.fields.price_after'))->state(fn (Enrollment $e) => $e->currency->format($e->price_minor)),
                TextColumn::make('paid_sum')->label(__('admin.fields.paid'))->state(fn (Enrollment $e) => $e->currency->format((int) $e->paid_sum)),
                TextColumn::make('payment_plan')->label(__('admin.fields.payment_plan'))->badge()->toggleable(),
                TextColumn::make('enrolled_at')->label(__('admin.fields.enrolled_at'))->date('Y-m-d')->sortable()->toggleable(),
                TextColumn::make('status')->label(__('admin.fields.status'))->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label(__('admin.fields.status'))->options(EnrollmentStatus::class),
                SelectFilter::make('group_id')->label(__('admin.fields.group'))->options(fn () => Group::query()->orderByDesc('start_date')->pluck('code', 'id'))->searchable(),
            ])
            ->recordActions([
                Action::make('issue')->label(__('admin.actions.issue'))->icon(Heroicon::OutlinedTrophy)
                    ->visible(fn (Enrollment $e) => $e->status !== EnrollmentStatus::Dropped && ! $e->activeCertificate()->exists())
                    ->authorize(fn () => auth()->user()->isOffice())
                    ->modalDescription(fn (Enrollment $e) => ($r = EnrollmentProgress::for($e)->eligibility()->reasonLabels()) ? __('admin.fields.blockers').': '.implode('، ', $r) : null)
                    ->requiresConfirmation()
                    ->action(function (Enrollment $record) {
                        $c = RuleGuard::run(fn () => app(IssueCertificate::class)->handle($record, auth()->user()));
                        Notification::make()->success()->title($c->serial)->send();
                    }),
                Action::make('drop')->label(__('admin.actions.drop'))->icon(Heroicon::OutlinedUserMinus)->color('danger')->requiresConfirmation()
                    ->visible(fn (Enrollment $e) => in_array($e->status, [EnrollmentStatus::Active, EnrollmentStatus::Pending], true))
                    ->authorize(fn (Enrollment $record) => auth()->user()->can('update', $record))
                    ->modalDescription(__('admin.actions.drop_help'))
                    ->action(fn (Enrollment $record) => RuleGuard::run(fn () => app(DropEnrollment::class)->handle($record))),
                Action::make('transfer')->label(__('admin.actions.transfer'))->icon(Heroicon::OutlinedArrowsRightLeft)->color('gray')
                    ->visible(fn (Enrollment $e) => in_array($e->status, [EnrollmentStatus::Active, EnrollmentStatus::Pending], true))
                    ->authorize(fn (Enrollment $record) => auth()->user()->can('update', $record))
                    ->modalDescription(__('admin.actions.transfer_help'))
                    ->schema([Select::make('group_id')->label(__('admin.fields.group'))->required()
                        ->options(fn (Enrollment $record) => Group::query()->where('course_id', $record->group->course_id)->whereKeyNot($record->group_id)
                            ->whereIn('status', [GroupStatus::Open->value, GroupStatus::Running->value])->with('course')->get()->mapWithKeys(fn (Group $g) => [$g->id => $g->label()]))])
                    ->action(function (Enrollment $record, array $data) {
                        RuleGuard::run(fn () => app(TransferEnrollment::class)->handle($record, Group::findOrFail($data['group_id'])));
                        Notification::make()->success()->title(__('admin.actions.transferred'))->send();
                    }),
                Action::make('reinstate')->label(__('admin.actions.reinstate'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('success')->requiresConfirmation()
                    ->visible(fn (Enrollment $e) => $e->status === EnrollmentStatus::Dropped)
                    ->authorize(fn (Enrollment $record) => auth()->user()->can('update', $record))
                    ->modalDescription(__('admin.actions.reinstate_help'))
                    ->action(function (Enrollment $record) {
                        RuleGuard::run(fn () => app(ReinstateEnrollment::class)->handle($record));
                        Notification::make()->success()->title(__('admin.actions.reinstated'))->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ManageEnrollments::route('/')];
    }
}
