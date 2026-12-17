<?php

namespace App\Auth;

use Illuminate\Support\Facades\Log;

class LogOtpSender implements OtpSender
{
    public function send(string $phone, string $code): void
    {
        Log::info('OTP for '.substr($phone, 0, 4).'****** issued (demo driver, not sent).');
    }
}
