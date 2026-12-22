<?php

namespace App\Http\Resources;

use App\Enums\CheckResult;
use App\Messaging\CustomerMessages;
use App\Models\Ticket;
use App\Models\TicketEvent;
use App\Models\TicketPart;
use App\Models\TicketPhoto;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Ticket for the technician app. The lock code is NEVER part of this resource (acceptance criterion):
 * only `lock_type` and `has_lock_code`; the code itself comes from POST tickets/{id}/reveal-lock.
 * Money: integer agorot + currency.
 *
 * @mixin Ticket
 */
class TicketResource extends JsonResource
{
    public bool $detail = false;

    public function detailed(): static
    {
        $this->detail = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $user = $request->user();
        $base = [
            'id' => $this->id,
            'number' => $this->number,
            'status' => ['value' => $this->status->value, 'label' => $this->status->forStaff(), 'color' => $this->status->hex()],
            'priority' => ['value' => $this->priority->value, 'label' => $this->priority->label()],
            'problem' => $this->problem,
            'due_at' => $this->due_at?->toIso8601String(),
            'is_overdue' => $this->isOverdue(),
            'under_warranty' => $this->warranty_claim_of !== null,
            'lock_type' => ['value' => $this->lock_type->value, 'label' => $this->lock_type->label()],
            'has_lock_code' => $this->hasLockCode(),
            'device' => [
                'id' => $this->device->id,
                'type' => $this->device->type->value,
                'type_label' => $this->device->type->label(),
                'brand' => $this->device->brand,
                'model' => $this->device->model,
                'color' => $this->device->color,
                'imei' => $this->device->imei,
                'serial' => $this->device->serial,
            ],
            'customer' => ['name' => $this->customer->name],
            'technician' => $this->technician ? ['id' => $this->technician->id, 'name' => $this->technician->name] : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
        if (! $this->detail) {
            return $base;
        }

        $quote = $this->latestQuote;

        return $base + [
            'intake_check' => collect($this->intake_check ?? [])->map(fn ($v, $k) => [
                'item' => $k, 'label' => __('enums.check_item.'.$k), 'result' => $v, 'result_label' => CheckResult::tryFrom($v)?->label(),
            ])->values(),
            'accessories' => $this->accessories ?? [],
            'intake_notes' => $this->intake_notes,
            'estimate' => $this->estimate,
            'deposit' => $this->deposit,
            'currency' => $this->currency,
            'allowed_next' => collect($this->status->next())
                ->filter(fn ($s) => $user?->isFrontDesk() || $this->status->technicianMayMoveTo($s))
                ->map(fn ($s) => ['value' => $s->value, 'label' => $s->forStaff(), 'color' => $s->hex()])->values(),
            'photos' => $this->photos->map(fn (TicketPhoto $p) => [
                'id' => $p->id, 'stage' => $p->stage->value, 'stage_label' => $p->stage->label(), 'caption' => $p->caption,
                'url' => $p->url(), 'created_at' => $p->created_at?->toIso8601String(),
            ])->values(),
            'parts' => $this->parts->map(fn (TicketPart $l) => [
                'id' => $l->id, 'part' => ['id' => $l->part_id, 'name' => $l->part?->name], 'quantity' => $l->quantity,
                'unit_price' => $l->unit_price, 'total' => $l->lineTotal(), 'client_uuid' => $l->client_uuid,
            ])->values(),
            'quote' => $quote ? [
                'id' => $quote->id, 'status' => $quote->status->value, 'status_label' => $quote->status->label(),
                'items' => $quote->items, 'total' => $quote->total, 'note' => $quote->note,
                'sent_at' => $quote->sent_at?->toIso8601String(), 'decided_at' => $quote->decided_at?->toIso8601String(),
            ] : null,
            'events' => $this->events->map(fn (TicketEvent $e) => [
                'status' => $e->status->value, 'status_label' => $e->status->forStaff(), 'from_status' => $e->from_status?->value,
                'note' => $e->note, 'is_public' => $e->is_public, 'actor' => $e->actor, 'by' => $e->user?->name,
                'at' => $e->created_at?->toIso8601String(),
            ])->values(),
            'invoice' => $this->invoice ? ['total' => $this->invoice->total, 'remaining' => $this->invoice->remaining, 'paid' => $this->invoice->isPaid()] : null,
            'tracking_url' => $this->trackingUrl(),
            // ready-made customer message for the current status; stays available after the first snackbar is gone
            'whatsapp_url' => app(CustomerMessages::class)->linkFor($this->resource),
        ];
    }
}
