<?php

namespace App\Services\Ai\Providers;

use App\Contracts\Ai\AiProvider;
use App\Services\Ai\Gemini\GeminiSalesAgent;

final class GeminiProvider implements AiProvider
{
    public function __construct(
        private readonly GeminiSalesAgent $agent,
    ) {}

    public function isAvailable(): bool
    {
        return config('bitmart.ai.provider') === 'gemini' && $this->agent->isConfigured();
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{reply?: string, filters?: array<string, mixed>}|null
     */
    public function interpret(string $message, array $history = []): ?array
    {
        $result = $this->agent->chat($message, $history);

        if (! $result) {
            return null;
        }

        return [
            'reply' => $result['reply'],
            'filters' => [],
        ];
    }
}
