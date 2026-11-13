<?php

use App\Services\Ai\ConversationStore;
use Illuminate\Support\Facades\Session;
use Tests\TestCase;

pest()->extend(TestCase::class);

test('conversation store records and retrieves turns per surface', function () {
    Session::start();
    $store = new ConversationStore;

    $store->push('assistant', 'Find shirts', 'Here are shirts');

    $history = $store->history('assistant');

    expect($history)->toHaveCount(2)
        ->and($history[0])->toBe(['role' => 'user', 'content' => 'Find shirts'])
        ->and($history[1])->toBe(['role' => 'assistant', 'content' => 'Here are shirts']);

    // Separate surface is isolated
    expect($store->history('search'))->toBeEmpty();
});

test('conversation store caps history to configured limit', function () {
    Session::start();
    config(['bitmart.ai.history_turns' => 2]); // 2 turns = 4 messages max
    $store = new ConversationStore;

    for ($i = 1; $i <= 4; $i++) {
        $store->push('assistant', "User msg {$i}", "Bot reply {$i}");
    }

    $history = $store->history('assistant');

    expect($history)->toHaveCount(4)
        ->and($history[0]['content'])->toBe('User msg 3')
        ->and($history[3]['content'])->toBe('Bot reply 4');
});

test('conversation store forgets history', function () {
    Session::start();
    $store = new ConversationStore;

    $store->push('assistant', 'Hello', 'Hi');
    expect($store->history('assistant'))->not->toBeEmpty();

    $store->forget('assistant');
    expect($store->history('assistant'))->toBeEmpty();
});
