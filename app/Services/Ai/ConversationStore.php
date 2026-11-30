<?php

namespace App\Services\Ai;

use Illuminate\Support\Facades\Session;

final class ConversationStore
{
    public function history(string $surface): array
    {
        return Session::get($this->key($surface), []);
    }

    public function push(string $surface, string $userMessage, string $reply): void
    {
        $turns = $this->history($surface);
        $turns[] = ['role' => 'user', 'content' => mb_substr($userMessage, 0, 2000)];
        $turns[] = ['role' => 'assistant', 'content' => mb_substr($reply, 0, 3000)];

        $limit = max(1, (int) config('bitmart.ai.history_turns', 10)) * 2;

        Session::put($this->key($surface), array_slice($turns, -$limit));
    }

    public function forget(string $surface): void
    {
        Session::forget($this->key($surface));
    }

    private function key(string $surface): string
    {
        return "ai.history.{$surface}";
    }
}
