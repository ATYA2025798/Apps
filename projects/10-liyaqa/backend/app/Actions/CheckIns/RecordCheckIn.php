<?php

namespace App\Actions\CheckIns;

use App\Enums\CheckInResult;
use App\Models\CheckIn;
use App\Models\Section;
use App\Models\User;
use App\Support\Clock;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Logs every scan (spec §3 "كل محاولة تُسجل"). Only the first allowed entry of a member per local day is
 * counted as a visit; later scans are logged with counted=false. Idempotent on client_uuid.
 *
 * @return array{0: CheckIn, 1: bool} [check-in, created?]
 */
class RecordCheckIn
{
    public function __construct(private ResolveAccess $resolve) {}

    public function handle(Section $section, CarbonInterface $at, ?string $qrToken = null, ?int $memberId = null, ?User $by = null,
        ?string $clientUuid = null, ?string $deviceId = null, ?string $clientResult = null): array
    {
        if ($clientUuid && ($existing = CheckIn::query()->where('client_uuid', $clientUuid)->first())) {
            return [$existing, false];
        }

        [$member, $decision] = $this->resolve->handle($qrToken, $memberId, $section, $at);

        try {
            $checkIn = DB::transaction(function () use ($member, $decision, $section, $at, $qrToken, $by, $clientUuid, $deviceId, $clientResult) {
                $counted = false;
                if ($decision->allowed && $member) {
                    [$from, $to] = Clock::dayRange(Clock::today($at));
                    $counted = ! CheckIn::query()->where('member_id', $member->id)->where('counted', true)
                        ->whereBetween('checked_at', [$from, $to])->lockForUpdate()->exists();
                }

                return CheckIn::create([
                    'member_id' => $member?->id,
                    'scanned_token' => $member || $qrToken === null ? null : mb_substr($qrToken, 0, 64),   // any foreign QR (a menu link) may be shown
                    'section_id' => $section->id,
                    'checked_at' => $at,
                    'result' => $decision->allowed ? CheckInResult::Allowed : CheckInResult::Denied,
                    'reason' => $decision->reason,
                    'counted' => $counted,
                    'client_result' => $clientResult,
                    'device_id' => $deviceId,
                    'client_uuid' => $clientUuid,
                    'checked_by' => $by?->id,
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return [CheckIn::query()->where('client_uuid', $clientUuid)->firstOrFail(), false];
        }

        return [$checkIn, true];
    }
}
