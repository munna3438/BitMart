<?php

namespace App\Services\Ai\Providers;

use App\Contracts\Ai\AiProvider;

/**
 * The default provider. It performs no external calls and always defers to the
 * rules-based responder, so the assistant works at zero cost and offline.
 */
final class NullProvider implements AiProvider
{
    public function isAvailable(): bool
    {
        return false;
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{reply?: string, filters?: array<string, mixed>}|null
     */
    public function interpret(string $message, array $history = []): ?array
    {
        return null;
    }
}
