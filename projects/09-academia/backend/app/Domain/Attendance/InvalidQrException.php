<?php

namespace App\Domain\Attendance;

use App\Exceptions\BusinessRuleException;

/** A scanned attendance QR was malformed, tampered with or expired. */
class InvalidQrException extends BusinessRuleException
{
    public function __construct(public readonly string $reason)
    {
        parent::__construct(__('academia.qr.'.$reason), 'payload');
    }
}
