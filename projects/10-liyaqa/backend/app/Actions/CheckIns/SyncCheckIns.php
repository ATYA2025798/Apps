<?php

namespace App\Actions\CheckIns;

use App\Models\CheckIn;
use App\Models\Section;
use App\Models\User;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Offline scanner upload (spec §4 POST reception/check-ins/batch). Each item is independent and idempotent
 * by client_uuid. The server re-evaluates the rule at the scan time and its decision is stored;
 * "mismatch" tells the app when the offline decision differed (e.g. stale member list).
 */
class SyncCheckIns
{
    public const MAX_AGE_DAYS = 7;

    public function __construct(private RecordCheckIn $record) {}

    /**
     * @param  list<array{client_uuid: string, qr_token?: string|null, member_id?: int|null, section_id: int, checked_at: string, device_id?: string|null, client_result?: string|null}>  $items
     * @return list<array<string, mixed>>
     */
    public function handle(array $items, User $by): array
    {
        $sections = Section::query()->whereIn('id', array_unique(array_column($items, 'section_id')))->get()->keyBy('id');
        $results = [];

        foreach ($items as $item) {
            $uuid = $item['client_uuid'];
            try {
                $at = CarbonImmutable::parse($item['checked_at'])->utc();
                if ($at->isAfter(now()->addMinutes(10)) || $at->isBefore(now()->subDays(self::MAX_AGE_DAYS))) {
                    $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'id' => null, 'error' => __('liyaqa.errors.checkin_time')];

                    continue;
                }
                $section = $sections->get($item['section_id']);
                if (! $section) {
                    $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'id' => null, 'error' => __('liyaqa.errors.section_unknown')];

                    continue;
                }

                /** @var CheckIn $checkIn */
                [$checkIn, $created] = $this->record->handle($section, $at, $item['qr_token'] ?? null, $item['member_id'] ?? null, $by,
                    $uuid, $item['device_id'] ?? null, $item['client_result'] ?? null);

                $results[] = [
                    'client_uuid' => $uuid,
                    'status' => $created ? 'created' : 'duplicate',
                    'id' => $checkIn->id,
                    'result' => $checkIn->result->value,
                    'reason' => $checkIn->reason?->value,
                    'counted' => $checkIn->counted,
                    'mismatch' => $checkIn->client_result !== null && $checkIn->client_result !== $checkIn->result,
                    'error' => null,
                ];
            } catch (Throwable $e) {
                report($e);
                $results[] = ['client_uuid' => $uuid, 'status' => 'error', 'id' => null, 'error' => __('liyaqa.errors.generic')];
            }
        }

        return $results;
    }
}
