<?php

namespace App\Actions\Bookings;

use App\Enums\BookingStatus;
use App\Enums\SectionKind;
use App\Enums\SubscriptionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Member;
use App\Support\Clock;
use Illuminate\Support\Facades\DB;

/**
 * Booking rules (spec §3): never above capacity; consumes a class credit when the plan is limited;
 * needs a usable subscription on the session day and the member's section (mixed sections accept all).
 * Idempotent by client_uuid.
 *
 * @return array{0: Booking, 1: bool} [booking, created?]
 */
class BookSession
{
    public function handle(Member $member, ClassSession $session, string $clientUuid): array
    {
        $existing = Booking::query()->where('client_uuid', $clientUuid)->first();
        if ($existing) {
            if ($existing->member_id !== $member->id) {
                throw new BusinessRuleException(__('liyaqa.errors.uuid_conflict'), 'client_uuid');
            }

            return [$existing, false];
        }

        return DB::transaction(function () use ($member, $session, $clientUuid) {
            /** @var ClassSession $s */
            $s = ClassSession::query()->with('gymClass.section')->whereKey($session->id)->lockForUpdate()->firstOrFail();

            if ($s->is_cancelled || ! $s->gymClass?->is_active) {
                throw new BusinessRuleException(__('liyaqa.errors.session_cancelled'), 'class_session_id');
            }
            if ($s->starts_at->lte(now())) {
                throw new BusinessRuleException(__('liyaqa.errors.session_started'), 'class_session_id');
            }
            $section = $s->gymClass->section;
            if ($section->id !== $member->section_id && $section->kind !== SectionKind::Mixed) {
                throw new BusinessRuleException(__('liyaqa.errors.wrong_section_class'), 'class_session_id');
            }

            $date = Clock::today($s->starts_at);
            $sub = $member->subscriptionOn($date);
            if (! $sub || $sub->status === SubscriptionStatus::Expired) {
                throw new BusinessRuleException(__('liyaqa.errors.no_subscription_for_class'), 'subscription');
            }
            if ($sub->isFrozenOn($date)) {
                throw new BusinessRuleException(__('liyaqa.errors.frozen_on_class_day'), 'subscription');
            }

            $previous = Booking::query()->where('class_session_id', $s->id)->where('member_id', $member->id)->first();
            if ($previous && $previous->status !== BookingStatus::Cancelled) {
                throw new BusinessRuleException(__('liyaqa.errors.already_booked'), 'class_session_id');
            }
            if ($s->seatsTaken() >= $s->capacity) {
                throw new BusinessRuleException(__('liyaqa.errors.session_full'), 'class_session_id');
            }
            // Re-booking a seat after a late cancellation reuses the credit that cancellation already consumed.
            $reusesCredit = $previous && ! $previous->credit_refunded && $previous->subscription_id === $sub->id;
            $credits = $sub->credits();
            if (! $reusesCredit && $credits['limit'] !== null && $credits['remaining'] <= 0) {
                throw new BusinessRuleException(__('liyaqa.errors.no_credits', ['limit' => $credits['limit']]), 'subscription');
            }

            $attrs = ['subscription_id' => $sub->id, 'status' => BookingStatus::Booked, 'credit_refunded' => false,
                'client_uuid' => $clientUuid, 'cancelled_at' => null, 'marked_by' => null];

            if ($previous) {
                $previous->update($attrs);

                return [$previous->refresh(), true];
            }

            return [Booking::create($attrs + ['class_session_id' => $s->id, 'member_id' => $member->id]), true];
        });
    }
}
