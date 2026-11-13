<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\Sms\SmsGateway;
use App\Support\Sms\SmsMessage;
use Illuminate\Support\Facades\Log;

final class LogSmsGateway implements SmsGateway
{
    public function send(string $to, SmsMessage $message): void
    {
        Log::info('SMS notification dispatched.', [
            'to' => $to,
            'from' => $message->from,
            'body' => $message->body,
        ]);
    }
}
