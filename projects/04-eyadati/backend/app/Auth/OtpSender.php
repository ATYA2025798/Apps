<?php

namespace App\Auth;

/** Delivers a one-time code. The demo driver only logs it; plug an SMS gateway here for production. */
interface OtpSender
{
    public function send(string $phone, string $code): void;
}
