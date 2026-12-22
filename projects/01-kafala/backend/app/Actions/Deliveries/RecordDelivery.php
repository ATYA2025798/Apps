<?php

namespace App\Actions\Deliveries;

use App\Enums\DeliveryStatus;
use App\Enums\SessionStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Delivery;
use App\Models\DeliverySession;
use App\Models\Orphan;
use App\Models\Payment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Flow 4: the field agent records that a payment was handed to the guardian.
 * Rules:
 *  - idempotent by client_uuid (same agent → returns the existing record, flagged as not created);
 *  - the session must belong to the agent and be open (a "reviewed" session is reopened, see below);
 *  - the orphan must be assigned to the agent (or have been at the time of the delivery);
 *  - a payment can only have one pending/uploaded/approved delivery (a rejected one can be redone);
 *  - the guardian's signature (PNG, base64) is required;
 *  - status starts as pending_upload until the video is attached.
 */
class RecordDelivery
{
    public bool $wasCreated = false;

    /** @param array{client_uuid:string, session_uuid:string, payment_id:int, delivered_at:string, signature_png:string, photo_jpeg?:?string, lat?:?float, lng?:?float} $data */
    public function handle(User $agent, array $data): Delivery
    {
        $existing = Delivery::withTrashed()->where('client_uuid', $data['client_uuid'])->first();
        if ($existing) {
            if ($existing->session->agent_id !== $agent->id) {
                abort(403);
            }
            $this->wasCreated = false;

            return $existing;
        }

        return DB::transaction(function () use ($agent, $data) {
            $session = DeliverySession::query()->where('client_uuid', $data['session_uuid'])->first();
            if (! $session || $session->agent_id !== $agent->id) {
                throw new BusinessRuleException(__('kafala.errors.session_not_found'), 'session_uuid');
            }
            if ($session->status === SessionStatus::Reviewed) {
                // "Reviewed" only means every delivery received so far has been reviewed. The mobile app keeps
                // using today's session (it never learns the server status), so a delivery recorded after an
                // officer approved/rejected the earlier ones (or a redo after a rejection) reopens the session
                // instead of failing permanently in the outbox.
                $session->update(['status' => SessionStatus::Open]);
            } elseif ($session->status !== SessionStatus::Open) {
                throw new BusinessRuleException(__('kafala.errors.session_closed'), 'session_uuid');
            }

            /** @var Payment $payment */
            $payment = Payment::query()->with('sponsorship.orphan')->lockForUpdate()->find($data['payment_id']);
            if (! $payment || ! $this->wasAssigned($payment->sponsorship->orphan, $agent, $data['delivered_at'])) {
                throw new BusinessRuleException(__('kafala.errors.orphan_not_assigned'), 'payment_id');
            }
            if ($payment->deliveries()->whereIn('status', Delivery::BLOCKING_STATUSES)->exists()) {
                throw new BusinessRuleException(__('kafala.errors.already_delivered'), 'payment_id');
            }

            $signature = $this->decodeImage($data['signature_png'] ?? '', 'signature_png');
            $signaturePath = 'signatures/'.Str::uuid().'.png';
            Storage::disk('local')->put($signaturePath, $signature);

            $photoPath = null;
            if (! empty($data['photo_jpeg'])) {
                $photoPath = 'delivery-photos/'.Str::uuid().'.jpg';
                Storage::disk('local')->put($photoPath, $this->decodeImage($data['photo_jpeg'], 'photo_jpeg'));
            }

            $this->wasCreated = true;

            return Delivery::create([
                'client_uuid' => $data['client_uuid'],
                'session_id' => $session->id,
                'sponsorship_id' => $payment->sponsorship_id,
                'payment_id' => $payment->id,
                'period_month' => $payment->period_month,
                'amount_ils_minor' => $payment->amount_ils_minor,
                'signature_path' => $signaturePath,
                'photo_path' => $photoPath,
                'lat' => $data['lat'] ?? null,
                'lng' => $data['lng'] ?? null,
                'delivered_at' => $data['delivered_at'],
                'status' => DeliveryStatus::PendingUpload,
            ]);
        });
    }

    /**
     * The agent hands the money over offline; if the office moves the orphan to a colleague before his phone syncs,
     * the money is still out. Refusing the record would lose it and have the family paid twice.
     */
    private function wasAssigned(Orphan $orphan, User $agent, string $deliveredAt): bool
    {
        return $orphan->agent_id === $agent->id || $orphan->activities()
            ->where('properties->old->agent_id', $agent->id)
            ->where('created_at', '>=', CarbonImmutable::parse($deliveredAt)->setTimezone(config('app.timezone')))
            ->exists();
    }

    private function decodeImage(string $base64, string $field): string
    {
        $base64 = preg_replace('#^data:image/\w+;base64,#', '', $base64) ?? '';
        $bin = base64_decode($base64, true);
        if ($bin === false || strlen($bin) < 8 || strlen($bin) > 5 * 1024 * 1024) {
            throw new BusinessRuleException(__('kafala.errors.invalid_image'), $field);
        }
        $isPng = str_starts_with($bin, "\x89PNG");
        $isJpeg = str_starts_with($bin, "\xFF\xD8");
        if (! $isPng && ! $isJpeg) {
            throw new BusinessRuleException(__('kafala.errors.invalid_image'), $field);
        }

        return $bin;
    }
}
