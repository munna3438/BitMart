<?php

namespace App\Support\Sms;

final readonly class SmsMessage
{
    public function __construct(
        public string $body,
        public ?string $from = null,
    ) {}
}
