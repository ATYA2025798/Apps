<?php

namespace App\Filament\Support;

use App\Actions\Billing\IssueInvoice;
use App\Actions\Tickets\AddPart;
use App\Actions\Tickets\AddPhoto;
use App\Actions\Tickets\ChangeStatus;
use App\Actions\Tickets\RevealLockCode;
use App\Actions\Tickets\SendQuote;
use App\Enums\PaymentMethod;
use App\Enums\PhotoStage;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessRuleException;
use App\Messaging\CustomerMessages;
use App\Models\Part;
use App\Models\Ticket;
use App\Models\TicketPart;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Ticket actions shared by the ticket page and the Kanban board. Each one calls an Action class
 * (business rules live there) and is authorised through TicketPolicy.
 */
final class TicketActions
{
    /** @return list<Action> */
    public static function all(): array
    {
        return [
            self::changeStatus(), self::sendQuote(), self::recordDecision(), self::addPart(), self::removePart(), self::addPhoto(),
            self::invoice(), self::deliver(), self::whatsapp(), self::receipt(), self::revealLock(),
        ];
    }

    public static function changeStatus(): Action
    {
        return Action::make('changeStatus')->label(__('admin.actions.change_status'))->icon(Heroicon::OutlinedArrowPath)
            ->visible(fn (Ticket $record) => self::simpleNext($record) !== [])
            ->authorize(fn (Ticket $record) => auth()->user()->can('work', $record))
            ->schema(fn (Ticket $record) => [
                Select::make('status')->label(__('admin.fields.to_status'))->required()->options(self::simpleNext($record)),
                Textarea::make('note')->label(__('admin.fields.note'))->maxLength(1000)->rows(2),
                Toggle::make('is_public')->label(__('admin.fields.is_public'))->default(true),
            ])
            ->action(fn (Ticket $record, array $data) => self::move($record, TicketStatus::from($data['status']), $data['note'] ?? null, (bool) ($data['is_public'] ?? true)));
    }

    /** Moves that need no extra data (quote, customer answer and hand-over have their own actions). @return array<string,string> */
    public static function simpleNext(Ticket $ticket, ?User $user = null): array
    {
        $user ??= auth()->user();

        return collect($ticket->status->next())
            ->reject(fn (TicketStatus $s) => in_array($s, [TicketStatus::WaitingApproval, TicketStatus::Approved, TicketStatus::RejectedByCustomer, TicketStatus::Delivered], true))
            ->filter(fn (TicketStatus $s) => $user->isFrontDesk() || $ticket->status->technicianMayMoveTo($s))
            ->mapWithKeys(fn (TicketStatus $s) => [$s->value => $s->label()])->all();
    }

    public static function move(Ticket $ticket, TicketStatus $to, ?string $note = null, bool $public = true, bool $halt = true): bool
    {
        return self::run(function () use ($ticket, $to, $note, $public) {
            $r = app(ChangeStatus::class)->handle($ticket, $to, auth()->user(), $note, $public);
            self::notify(__('admin.actions.status_changed', ['status' => $to->label()]), $r['whatsapp']);
        }, $halt);
    }

    public static function sendQuote(): Action
    {
        return Action::make('sendQuote')->label(__('admin.actions.send_quote'))->icon(Heroicon::OutlinedCurrencyDollar)->color('primary')
            ->visible(fn (Ticket $record) => in_array($record->status, [TicketStatus::Diagnosing, TicketStatus::WaitingApproval], true))
            ->authorize(fn (Ticket $record) => auth()->user()->can('work', $record))
            ->schema([
                Repeater::make('items')->label(__('admin.fields.items'))->required()->minItems(1)->maxItems(20)->defaultItems(1)
                    ->schema([
                        TextInput::make('description')->label(__('admin.fields.description'))->required()->maxLength(120)
                            ->datalist(fn () => Part::query()->orderBy('name')->limit(200)->pluck('name')->all())->columnSpan(3),
                        TextInput::make('qty')->label(__('admin.fields.qty'))->numeric()->minValue(1)->maxValue(20)->default(1)->required(),
                        MoneyInput::make('unit_price')->required(),
                    ])->columns(5),
                Textarea::make('note')->label(__('admin.fields.note'))->maxLength(500)->rows(2),
            ])
            ->action(fn (Ticket $record, array $data) => self::run(function () use ($record, $data) {
                $r = app(SendQuote::class)->handle($record, $data['items'], auth()->user(), $data['note'] ?? null);
                self::notify(__('admin.actions.quote_sent'), $r['whatsapp']);
            }));
    }

    /** The customer answered by phone or in the shop instead of the tracking page. */
    public static function recordDecision(): Action
    {
        return Action::make('recordDecision')->label(__('admin.actions.record_approval'))->icon(Heroicon::OutlinedPhone)->color('gray')
            ->visible(fn (Ticket $record) => $record->status === TicketStatus::WaitingApproval)
            ->authorize(fn (Ticket $record) => auth()->user()->can('bill', $record))
            ->schema([
                Select::make('decision')->label(__('admin.fields.quote_status'))->required()->options([
                    TicketStatus::Approved->value => __('admin.actions.approve'),
                    TicketStatus::RejectedByCustomer->value => __('admin.actions.reject'),
                ]),
                Textarea::make('note')->label(__('admin.fields.note'))->maxLength(500)->rows(2),
            ])
            ->action(fn (Ticket $record, array $data) => self::move($record, TicketStatus::from($data['decision']), $data['note'] ?? null));
    }

    public static function addPart(): Action
    {
        return Action::make('addPart')->label(__('admin.actions.add_part'))->icon(Heroicon::OutlinedCpuChip)->color('gray')
            ->visible(fn (Ticket $record) => $record->status->isOpen())
            ->authorize(fn (Ticket $record) => auth()->user()->can('work', $record))
            ->schema(fn (Ticket $record) => [
                Select::make('part_id')->label(__('admin.fields.part'))->required()->searchable()
                    ->getSearchResultsUsing(fn (string $search) => self::partOptions($search, $record))
                    ->options(fn () => self::partOptions('', $record)),
                TextInput::make('quantity')->label(__('admin.fields.quantity'))->numeric()->minValue(1)->maxValue(20)->default(1)->required(),
            ])
            ->action(fn (Ticket $record, array $data) => self::run(function () use ($record, $data) {
                app(AddPart::class)->handle($record, (int) $data['part_id'], (int) $data['quantity'], auth()->user());
                Notification::make()->success()->title(__('admin.actions.part_added'))->send();
            }));
    }

    /** Wrong part or not used after all: back to stock, off the bill. */
    public static function removePart(): Action
    {
        return Action::make('removePart')->label(__('admin.actions.remove_part'))->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->visible(fn (Ticket $record) => $record->status->isOpen() && $record->parts()->exists())
            ->authorize(fn (Ticket $record) => auth()->user()->can('work', $record))
            ->schema(fn (Ticket $record) => [
                Select::make('line_id')->label(__('admin.fields.part'))->required()->options($record->parts()->with('part')->get()
                    ->mapWithKeys(fn (TicketPart $l) => [$l->id => $l->part?->name.' × '.$l->quantity.'، '.Money::format($l->lineTotal())])->all()),
            ])
            ->action(fn (Ticket $record, array $data) => self::run(function () use ($record, $data) {
                app(AddPart::class)->remove($record->parts()->findOrFail($data['line_id']));
                Notification::make()->success()->title(__('admin.actions.part_removed'))->send();
            }));
    }

    /** @return array<int, string> compatible parts first */
    public static function partOptions(string $search, Ticket $ticket): array
    {
        $model = $ticket->device?->model ?? '';

        return Part::query()->search($search)->where('quantity', '>', 0)
            ->orderByRaw('CASE WHEN compatible_models LIKE ? THEN 0 ELSE 1 END', ['%'.str_replace(['%', '_'], '', $model).'%'])
            ->orderBy('name')->limit(50)->get()
            ->mapWithKeys(fn (Part $record) => [$record->id => $record->name.'، '.Money::format($record->sell_price).' ('.$record->quantity.')'])->all();
    }

    public static function addPhoto(): Action
    {
        return Action::make('addPhoto')->label(__('admin.actions.add_photo'))->icon(Heroicon::OutlinedCamera)->color('gray')
            ->visible(fn (Ticket $record) => $record->status->isOpen())
            ->authorize(fn (Ticket $record) => auth()->user()->can('work', $record))
            ->schema([
                Select::make('stage')->label(__('admin.fields.status'))->required()->default(PhotoStage::Before->value)
                    ->options([PhotoStage::Before->value => PhotoStage::Before->label(), PhotoStage::After->value => PhotoStage::After->label()]),
                FileUpload::make('photo')->label(__('admin.fields.photos'))->image()->required()->maxSize(8192)->disk('local')->directory('tmp-uploads')->visibility('private'),
            ])
            ->action(fn (Ticket $record, array $data) => self::run(function () use ($record, $data) {
                $disk = Storage::disk('local');
                $file = new UploadedFile($disk->path($data['photo']), basename($data['photo']), null, null, true);
                app(AddPhoto::class)->handle($record, $file, PhotoStage::from($data['stage']), auth()->user());
                $disk->delete($data['photo']);
            }));
    }

    public static function invoice(): Action
    {
        return Action::make('invoice')->label(__('admin.actions.invoice'))->icon(Heroicon::OutlinedReceiptPercent)->color('success')
            ->visible(fn (Ticket $record) => $record->status->isOpen() && (! $record->invoice?->isPaid() || $record->status->goesBackUnrepaired()))
            ->authorize(fn (Ticket $record) => auth()->user()->can('bill', $record))
            ->fillForm(fn (Ticket $record) => [
                'labor' => $record->invoice?->labor ?? self::suggestedLabor($record),
                'discount' => $record->invoice?->discount ?? 0,
                'amount_paid' => null,
                'payment_method' => $record->invoice?->payment_method?->value ?? PaymentMethod::Cash->value,
            ])
            ->schema(fn (Ticket $record) => [
                MoneyInput::make('labor')->required()->live(onBlur: true)->helperText(fn (Get $get) => self::aboveApproved($record, self::totalOf($record, $get))),
                // Read-only figures are rendered from the record itself (not as disabled inputs bound to modal
                // state, which showed up empty in the browser).
                TextEntry::make('parts_info')->label(__('admin.fields.parts_total'))->state(Money::format($record->partsTotal())),
                MoneyInput::make('discount')->live(onBlur: true),
                TextEntry::make('deposit_info')->label(__('admin.fields.deposit'))->state(Money::format($record->deposit)),
                TextEntry::make('paid_info')->label(__('admin.fields.paid_before'))->state(Money::format((int) $record->invoice?->amount_paid))->visible((int) $record->invoice?->amount_paid > 0),
                // remaining after this payment = total − deposit − paid before − paid now
                MoneyInput::make('amount_paid')->helperText(function (Get $get) use ($record) {
                    $before = $record->deposit + (int) $record->invoice?->amount_paid;
                    $total = self::totalOf($record, $get);
                    $text = __('admin.fields.remaining').': '.Money::format(max(0, $total - $before - Money::toMinor($get('amount_paid'))));

                    return $before > $total ? $text.'، '.__('admin.fields.refund_customer', ['amount' => Money::format($before - $total)]) : $text;
                })->live(onBlur: true),
                Select::make('payment_method')->label(__('admin.fields.payment_method'))->options(PaymentMethod::class),
            ])->modalWidth('lg')
            ->action(fn (Ticket $record, array $data) => self::run(function () use ($record, $data) {
                app(IssueInvoice::class)->handle($record, (int) $data['labor'], (int) ($data['discount'] ?? 0),
                    $data['amount_paid'] !== null ? (int) $data['amount_paid'] : null,
                    filled($data['payment_method'] ?? null) ? ($data['payment_method'] instanceof PaymentMethod ? $data['payment_method'] : PaymentMethod::from($data['payment_method'])) : null, auth()->user());
                Notification::make()->success()->title(__('admin.actions.invoice_saved'))->send();
            }));
    }

    private static function totalOf(Ticket $ticket, Get $get): int
    {
        return max(0, Money::toMinor($get('labor')) + $ticket->partsTotal() - Money::toMinor($get('discount')));
    }

    /** The bill is higher than the price the customer said yes to: say it before he does. */
    public static function aboveApproved(Ticket $ticket, int $total): ?string
    {
        $approved = $ticket->quotes()->where('status', 'approved')->latest('id')->value('total');

        return $approved !== null && $total > $approved
            ? __('admin.fields.above_approved', ['approved' => Money::format((int) $approved), 'total' => Money::format($total)]) : null;
    }

    /** Labor from the approved quote (non-part lines), else 0. A device going back unrepaired owes nothing by default. */
    public static function suggestedLabor(Ticket $ticket): int
    {
        $quote = $ticket->quotes()->where('status', 'approved')->latest('id')->first();
        if (! $quote || $ticket->status->goesBackUnrepaired()) {
            return 0;
        }
        $total = $quote->total;

        return max(0, $total - $ticket->partsTotal());
    }

    public static function deliver(): Action
    {
        return Action::make('deliver')->label(__('admin.actions.deliver'))->icon(Heroicon::OutlinedHandRaised)->color('success')
            ->visible(fn (Ticket $record) => $record->status->canMoveTo(TicketStatus::Delivered))
            ->authorize(fn (Ticket $record) => auth()->user()->can('bill', $record))
            ->modalDescription(fn (Ticket $record) => $record->status->goesBackUnrepaired() && ($kept = (int) $record->invoice?->collected()) > 0
                ? __('admin.actions.deliver_kept', ['amount' => Money::format($kept)]) : null)
            ->schema(fn (Ticket $record) => $record->status === TicketStatus::Ready ? [
                TextInput::make('warranty_days')->label(__('admin.fields.warranty_days'))->numeric()->minValue(0)->maxValue(365)
                    ->default(config('siyanati.warranty.days'))->required(),
                TextInput::make('warranty_covers')->label(__('admin.fields.warranty_covers'))->maxLength(500)->default(config('siyanati.warranty.covers')),
                Textarea::make('note')->label(__('admin.fields.note'))->maxLength(500)->rows(2),
            ] : [Textarea::make('note')->label(__('admin.fields.note'))->maxLength(500)->rows(2)])
            ->action(fn (Ticket $record, array $data) => self::run(function () use ($record, $data) {
                $t = app(ChangeStatus::class)->handle($record, TicketStatus::Delivered, auth()->user(), $data['note'] ?? null, true, [
                    'warranty_days' => isset($data['warranty_days']) ? (int) $data['warranty_days'] : 0,
                    'warranty_covers' => $data['warranty_covers'] ?? null,
                ])['ticket'];
                // rejected / cannot-repair devices (or 0 days) leave without a warranty: say so
                Notification::make()->success()->title(__($t->warranty()->exists() ? 'admin.actions.delivered' : 'admin.actions.delivered_no_warranty'))->send();
            }));
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')->label(__('admin.actions.whatsapp'))->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)->color('success')
            ->authorize(fn (Ticket $record) => auth()->user()->can('bill', $record))
            ->url(fn (Ticket $record) => app(CustomerMessages::class)->linkFor($record->loadMissing('customer'), any: true), true);
    }

    public static function receipt(): Action
    {
        return Action::make('receipt')->label(__('admin.actions.receipt'))->icon(Heroicon::OutlinedPrinter)->color('gray')
            ->url(fn (Ticket $record) => route('receipt', $record), true);
    }

    /** Spec §3: lock code visible only to the assigned technician, after pressing "show"; logged. */
    public static function revealLock(): Action
    {
        return Action::make('revealLock')->label(__('admin.actions.reveal_lock'))->icon(Heroicon::OutlinedLockOpen)->color('danger')
            ->visible(fn (Ticket $record) => $record->hasLockCode() && auth()->user()->can('revealLock', $record))
            ->requiresConfirmation()
            ->action(function (Ticket $record) {
                try {
                    $code = app(RevealLockCode::class)->handle($record, auth()->user());
                    Notification::make()->warning()->title(__('admin.actions.lock_is', ['code' => $code]))
                        ->body(__('admin.actions.lock_logged'))->persistent()->send();
                } catch (AuthorizationException|BusinessRuleException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public static function notify(string $title, ?string $whatsapp): void
    {
        $n = Notification::make()->success()->title($title);
        if ($whatsapp && auth()->user()->isFrontDesk()) {
            $n->persistent()->actions([Action::make('wa')->label(__('admin.actions.open_whatsapp'))->button()->color('success')->url($whatsapp, true)]);
        }
        $n->send();
    }

    /** Run a business action; a broken rule becomes a red notification (and keeps the modal open when $halt). */
    public static function run(callable $fn, bool $halt = true): bool
    {
        try {
            $fn();

            return true;
        } catch (BusinessRuleException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
            if ($halt) {
                throw new Halt;
            }

            return false;
        }
    }
}
