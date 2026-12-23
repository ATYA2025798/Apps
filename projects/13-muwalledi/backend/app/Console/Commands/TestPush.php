<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Push\FcmClient;
use Illuminate\Console\Command;
use Throwable;

/** Proves the Firebase setup end to end, right now and without the queue. */
class TestPush extends Command
{
    protected $signature = 'push:test {phone? : phone number of a collector or subscriber who is signed in on the app}';

    protected $description = 'Check the Firebase account and send a trial notification';

    public function handle(FcmClient $fcm): int
    {
        if (! FcmClient::enabled()) {
            $this->error('ملف حساب Firebase غير موجود: '.(FcmClient::path() ?? 'FIREBASE_CREDENTIALS'));

            return self::FAILURE;
        }
        try {
            $fcm->forgetAccessToken();
            $fcm->accessToken();
        } catch (Throwable $e) {
            $this->error('Firebase رفض الحساب: '.$e->getMessage());

            return self::FAILURE;
        }
        $this->info('حساب Firebase يعمل.');
        if (! $this->argument('phone')) {
            return self::SUCCESS;
        }

        $phones = User::query()->where('phone', $this->argument('phone'))->first()?->pushDevices ?? collect();
        if ($phones->isEmpty()) {
            $this->error('لا يوجد جوال مسجَّل لهذا الرقم. افتح التطبيق وادخل بالرقم واسمح بالإشعارات.');

            return self::FAILURE;
        }
        $failed = 0;
        foreach ($phones as $phone) {
            $response = $fcm->send($phone->installation_id, [
                'notification' => ['title' => 'إشعار تجريبي', 'body' => 'وصلك هذا الإشعار، إذن الإعداد سليم.'],
                'android' => ['priority' => 'HIGH', 'notification' => ['channel_id' => 'urgent']],
            ]);
            $failed += $response->successful() ? 0 : 1;
            $response->successful() ? $this->info('أُرسل إلى جوال.') : $this->error('لم يُرسل: '.$response->json('error.message', (string) $response->status()));
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
