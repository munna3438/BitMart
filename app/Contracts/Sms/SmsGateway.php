<?php

namespace App\Contracts\Sms;

use App\Support\Sms\SmsMessage;

interface SmsGateway
{
    public function send(string $to, SmsMessage $message): void;
}
