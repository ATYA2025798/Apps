<?php

namespace App\Actions\Collection;

use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\CollectionSession;
use App\Models\Payment;
use App\Models\User;
use App\Support\LocalTime;
use Illuminate\Support\Facades\DB;

/**
 * Spec §3 «التسوية اليومية»: Σ the collector's cash payments of the (Gaza) day vs the amount handed over;
 * difference = handed − collected (negative = shortage). Re-closing before confirmation recomputes;
 * a confirmed session is locked. Idempotent by client_uuid.
 */
class CloseSession
{
    public function handle(User $collector, string $day, int $handedOverMinor, ?string $clientUuid = null, ?string $notes = null): CollectionSession
    {
        if ($clientUuid && ($existing = CollectionSession::query()->where('client_uuid', $clientUuid)->first())) {
            return $existing;
        }
        if (! $collector->isCollector()) {
            throw new BusinessRuleException(__('muwalledi.errors.collector_only'));
        }
        if ($handedOverMinor < 0) {
            throw new BusinessRuleException(__('muwalledi.errors.amount_positive'), 'handed_over_minor');
        }
        if ($day > LocalTime::today()->toDateString()) {
            throw new BusinessRuleException(__('muwalledi.errors.date_future'), 'day');
        }

        return DB::transaction(function () use ($collector, $day, $handedOverMinor, $clientUuid, $notes) {
            $session = CollectionSession::query()->where('collector_id', $collector->id)->whereDate('day', $day)->lockForUpdate()->first();
            if ($session?->confirmed_at) {
                throw new BusinessRuleException(__('muwalledi.errors.session_confirmed'), 'day');
            }
            $totals = $this->cashTotals($collector, $day);

            $data = [
                'payments_count' => $totals['count'],
                'collected_cash_minor' => $totals['sum'],
                'handed_over_minor' => $handedOverMinor,
                'difference_minor' => $handedOverMinor - $totals['sum'],
                'closed_at' => now(),
                'client_uuid' => $clientUuid ?? $session?->client_uuid,
                'notes' => $notes,
            ];
            if ($session) {
                $session->update($data);

                return $session->refresh();
            }

            return CollectionSession::query()->create($data + ['collector_id' => $collector->id, 'day' => $day]);
        });
    }

    /**
     * A cash payment that reached the server after its day was settled, or was cancelled later: the stored totals follow the real cash, and a
     * confirmed settlement goes back to the accountant, who confirmed other figures.
     */
    public function refreshFor(Payment $payment): void
    {
        if ($payment->method !== PaymentMethod::Cash || ! $payment->collector) {
            return;
        }
        $day = LocalTime::localDate($payment->paid_at);
        $session = CollectionSession::query()->where('collector_id', $payment->collector_id)->whereDate('day', $day)->lockForUpdate()->first();
        if (! $session?->closed_at) {
            return;
        }
        $totals = $this->cashTotals($payment->collector, $day);
        $session->update([
            'payments_count' => $totals['count'],
            'collected_cash_minor' => $totals['sum'],
            'difference_minor' => $session->handed_over_minor - $totals['sum'],
            'confirmed_by' => null,
            'confirmed_at' => null,
        ]);
    }

    /** @return array{count:int, sum:int} */
    public function cashTotals(User $collector, string $day): array
    {
        [$from, $to] = LocalTime::dayBounds($day);
        $q = Payment::query()->valid()->where('collector_id', $collector->id)->where('method', PaymentMethod::Cash->value)
            ->whereBetween('paid_at', [$from, $to]);

        return ['count' => (clone $q)->count(), 'sum' => (int) (clone $q)->sum('amount_minor')];
    }

    public function confirm(CollectionSession $session, User $by): CollectionSession
    {
        if (! $by->isStaff()) {
            throw new BusinessRuleException(__('muwalledi.errors.staff_only'));
        }
        if (! $session->closed_at) {
            throw new BusinessRuleException(__('muwalledi.errors.session_not_closed'));
        }
        $session->update(['confirmed_by' => $by->id, 'confirmed_at' => now()]);

        return $session;
    }
}
