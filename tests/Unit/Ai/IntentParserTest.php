<?php

use App\Services\Ai\IntentParser;

test('intent parser extracts budget under maximum price', function () {
    $parser = new IntentParser;

    $parsed = $parser->parse('Looking for a black t-shirt under ৳1,500');

    expect($parsed['filters'])->toHaveKey('max_price', 1500)
        ->and($parsed['terms'])->toContain('t-shirt')
        ->and($parsed['intent'])->toBe('budget');
});

test('intent parser extracts gift intent', function () {
    $parser = new IntentParser;

    $parsed = $parser->parse('Need a gift for my brother under 2000');

    expect($parsed['intent'])->toBe('gift')
        ->and($parsed['filters'])->toHaveKey('max_price', 2000);
});

test('intent parser detects cheaper or bargain intent', function () {
    $parser = new IntentParser;

    $parsed = $parser->parse('show me cheaper alternatives');

    expect($parsed['intent'])->toBe('bargain')
        ->and($parsed['filters'])->toHaveKey('sort', 'price_asc');
});

test('intent parser detects popular intent', function () {
    $parser = new IntentParser;

    $parsed = $parser->parse('what are the most popular trending picks');

    expect($parsed['intent'])->toBe('popular')
        ->and($parsed['filters'])->toHaveKey('sort', 'popular');
});

test('intent parser detects occasion or outfit intent', function () {
    $parser = new IntentParser;

    $parsed = $parser->parse('find an outfit for a casual party');

    expect($parsed['intent'])->toBe('outfit');
});

test('intent parser detects order intent', function () {
    $parser = new IntentParser;

    $parsed = $parser->parse('Hi, I want to order the Premium Cotton T-Shirt in Navy, size M.');

    expect($parsed['intent'])->toBe('order')
        ->and($parsed['terms'])->toContain('t-shirt');

    $parsedBn = $parser->parse('ami ei sneaker ta order korte chai');
    expect($parsedBn['intent'])->toBe('order');
});

test('intent parser extracts multiple terms correctly', function () {
    $parser = new IntentParser;

    $parsed = $parser->parse('running sneakers and cotton backpack');

    expect($parsed['terms'])->toContain('sneakers')
        ->and($parsed['terms'])->toContain('backpack');
});
