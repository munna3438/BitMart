<?php

namespace App\Services\Notifications\Sms;

use App\Contracts\Sms\SmsGateway;
use App\Support\Sms\SmsMessage;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class HttpSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly string $endpoint,
        private readonly ?string $apiKey = null,
    ) {}

    public function send(string $to, SmsMessage $message): void
    {
        if ($this->endpoint === '') {
            throw new RuntimeException('No SMS gateway endpoint has been configured.');
        }

        $response = Http::acceptJson()
            ->when($this->apiKey, fn ($request) => $request->withToken($this->apiKey))
            ->post($this->endpoint, [
                'to' => $to,
                'from' => $message->from,
                'message' => $message->body,
            ]);

        if ($response->failed()) {
            throw new RuntimeException("SMS gateway responded with status {$response->status()}.");
        }
    }
}
