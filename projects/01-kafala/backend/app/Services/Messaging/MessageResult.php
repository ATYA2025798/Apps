<?php

namespace App\Services\Messaging;

final class MessageResult
{
    public function __construct(
        public readonly bool $sent,
        public readonly ?string $actionUrl = null,
        public readonly ?string $error = null,
    ) {}
}
