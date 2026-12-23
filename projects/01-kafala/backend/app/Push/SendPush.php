<?php

namespace App\Push;

use App\Models\PushDevice;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendPush implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    /** @var list<int> */
    public array $backoff = [10, 60, 300];

    /** @param array<string, mixed> $message */
    public function __construct(public int $pushDeviceId, public int $userId, public array $message, public int $expiresAt)
    {
        // Its own queue: the scheduler empties it without touching long video and report jobs.
        $this->onQueue('push');
    }

    public function handle(FcmClient $fcm): void
    {
        try {
            $this->deliver($fcm);
        } catch (Throwable $e) {
            // Without a real queue this runs inside the user's own action, which must not fail with Firebase.
            if ($this->job?->getConnectionName() !== 'sync') {
                throw $e;
            }
            report($e);
        }
    }

    private function deliver(FcmClient $fcm): void
    {
        $left = $this->expiresAt - now()->getTimestamp();
        // The phone may have changed hands, or the account been stopped, since this was queued.
        $phone = PushDevice::query()->whereKey($this->pushDeviceId)->where('user_id', $this->userId)
            ->whereHas('user', fn ($q) => $q->where('is_active', true))->first();
        if ($left <= 0 || $phone === null) {
            return;
        }

        $message = $this->message;
        $message['android']['ttl'] = min($left, 28 * 86400).'s';
        $response = $fcm->send($phone->installation_id, $message);
        if ($response->successful()) {
            return;
        }

        $code = collect($response->json('error.details') ?? [])->pluck('errorCode')->filter()->first();
        if (in_array($code, ['UNREGISTERED', 'SENDER_ID_MISMATCH'], true)) {
            $phone->delete(); // app removed from the phone

            return;
        }
        if ($response->status() === 401) {
            $fcm->forgetAccessToken();
        }
        if ($response->status() === 400) {
            $this->fail($response->toException()); // the same message would be refused again

            return;
        }
        $response->throw();
    }
}
