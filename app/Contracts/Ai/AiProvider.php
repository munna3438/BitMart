<?php

namespace App\Contracts\Ai;

interface AiProvider
{
    public function isAvailable(): bool;

    /**
     * Interpret a shopper message into reply copy and catalog filters.
     *
     * Returning `null` signals that the caller should fall back to the
     * rules-based responder. Implementations must never fabricate prices,
     * stock or product links; only filters are trusted.
     *
     * @param  array<int, array{role: string, content: string}>  $history
     * @return array{reply?: string, filters?: array<string, mixed>}|null
     */
    public function interpret(string $message, array $history = []): ?array;
}
