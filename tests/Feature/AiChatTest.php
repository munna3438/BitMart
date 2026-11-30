<?php

use App\Contracts\Ai\AiProvider;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed();
    RateLimiter::clear('ai');
});

test('it returns grounded active in-stock products from the database', function () {
    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Show me popular products',
        'surface' => 'assistant',
    ])->assertOk();

    $data = $response->json();

    expect($data)->toHaveKeys(['reply', 'products', 'suggestions', 'meta'])
        ->and($data['meta']['surface'])->toBe('assistant')
        ->and($data['products'])->not->toBeEmpty();

    foreach ($data['products'] as $card) {
        $dbProduct = Product::where('slug', $card['slug'])->firstOrFail();
        expect($card['name'])->toBe($dbProduct->name)
            ->and($card['price'])->toBe($dbProduct->price)
            ->and($card['available'])->toBeTrue()
            ->and($card['stock'])->toBeGreaterThan(0);
    }
});

test('it parses budget constraints and filters products by max price', function () {
    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Find a black T-shirt under ৳1,500',
    ])->assertOk();

    $data = $response->json();

    expect($data['reply'])->toContain('under ৳1,500')
        ->and($data['products'])->not->toBeEmpty();

    foreach ($data['products'] as $product) {
        expect($product['price'])->toBeLessThanOrEqual(1500);
    }
});

test('it parses gifts and returns thoughtful suggestions', function () {
    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Help me choose a gift under ৳2,000',
    ])->assertOk();

    $data = $response->json();

    expect($data['reply'])->toContain('gift')
        ->and($data['suggestions'])->toContain('Gift under ৳2,000');
});

test('it provides friendly approved guidance copy when no products match', function () {
    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Find something under ৳10',
    ])->assertOk();

    $data = $response->json();

    expect($data['products'])->toBeEmpty()
        ->and($data['reply'])->toContain("I couldn't find anything under ৳10");
});

test('it falls back to rules-based responder when external provider is unavailable or null', function () {
    config(['bitmart.ai.provider' => 'null']);

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Show me cotton t-shirts',
    ])->assertOk();

    $data = $response->json();

    expect($data['products'])->not->toBeEmpty()
        ->and(collect($data['products'])->pluck('slug'))->toContain('premium-cotton-t-shirt');
});

test('it supports product Q&A surface with product context and related products', function () {
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Tell me about the fabric and delivery for this shirt',
        'surface' => 'product',
        'product' => $product->slug,
    ])->assertOk();

    $data = $response->json();

    expect($data['reply'])->toContain($product->name)
        ->and($data['reply'])->toContain('combed cotton')
        ->and($data['meta']['surface'])->toBe('product');

    // Related products should exclude the current product
    expect(collect($data['products'])->pluck('slug'))->not->toContain($product->slug);
});

test('it supports search surface for natural-language queries', function () {
    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Running shoes',
        'surface' => 'search',
    ])->assertOk();

    $data = $response->json();

    expect($data['meta']['surface'])->toBe('search')
        ->and(collect($data['products'])->pluck('slug'))->toContain('casual-sneakers');
});

test('it supports context object payload matching the spec', function () {
    $product = Product::where('slug', 'womens-kurti')->firstOrFail();

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'What is the sizing and return policy?',
        'context' => [
            'surface' => 'product',
            'product' => $product->slug,
        ],
    ])->assertOk();

    $data = $response->json();

    expect($data['meta']['surface'])->toBe('product')
        ->and($data['reply'])->toContain($product->name);
});

test('it carries prior turn into follow-ups such as show cheaper options', function () {
    $this->postJson(route('ai.chat'), [
        'message' => 'Show me t-shirts',
        'surface' => 'assistant',
    ])->assertOk();

    $followUp = $this->postJson(route('ai.chat'), [
        'message' => 'Show cheaper ones',
        'surface' => 'assistant',
    ])->assertOk();

    $data = $followUp->json();

    expect($data['products'])->not->toBeEmpty();

    $prices = collect($data['products'])->pluck('price');
    expect($prices->all())->toEqual($prices->sort()->values()->all());
});

test('out-of-stock and inactive products are excluded from recommendations', function () {
    $inactive = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();
    $inactive->update(['is_active' => false]);

    $outOfStock = Product::where('slug', 'casual-sneakers')->firstOrFail();
    ProductVariant::where('product_id', $outOfStock->id)->update(['stock' => 0]);

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Show popular products',
    ])->assertOk();

    $slugs = collect($response->json('products'))->pluck('slug');

    expect($slugs)->not->toContain($inactive->slug)
        ->and($slugs)->not->toContain($outOfStock->slug);
});

test('it respects rate limits on the ai endpoint', function () {
    config(['bitmart.ai.rate_limit' => 3]);

    $payload = ['message' => 'Hello AI'];

    $this->postJson(route('ai.chat'), $payload)->assertOk();
    $this->postJson(route('ai.chat'), $payload)->assertOk();
    $this->postJson(route('ai.chat'), $payload)->assertOk();

    $this->postJson(route('ai.chat'), $payload)->assertStatus(429);
});

test('it validates request input', function () {
    $this->postJson(route('ai.chat'), [])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);

    $this->postJson(route('ai.chat'), [
        'message' => str_repeat('a', 501),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['message']);

    $this->postJson(route('ai.chat'), [
        'message' => 'Hello',
        'surface' => 'invalid_surface',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['surface']);

    $this->postJson(route('ai.chat'), [
        'message' => 'Hello',
        'product' => 'non-existent-product-slug',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['product']);
});

test('it returns 403 when ai is disabled in config', function () {
    config(['bitmart.ai.enabled' => false]);

    $this->postJson(route('ai.chat'), [
        'message' => 'Hello',
    ])->assertForbidden();
});

test('it gracefully handles order intent in fallback mode with direct checkout guidance', function () {
    config(['bitmart.ai.provider' => 'null']);

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Hi, I want to order the Premium Cotton T-Shirt in Navy, size M.',
        'surface' => 'assistant',
    ])->assertOk();

    $data = $response->json();

    expect($data['reply'])->toContain('help you order')
        ->and($data['suggestions'])->toContain('Go to Checkout')
        ->and($data['suggestions'])->toContain('View Cart')
        ->and(collect($data['products'])->pluck('slug'))->toContain('premium-cotton-t-shirt');
});

test('it handles order intent on product page with contextual buy instructions', function () {
    config(['bitmart.ai.provider' => 'null']);
    $product = Product::where('slug', 'premium-cotton-t-shirt')->firstOrFail();

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'I want to order this t-shirt now',
        'surface' => 'product',
        'product' => $product->slug,
    ])->assertOk();

    $data = $response->json();

    expect($data['reply'])->toContain('Buy Now')
        ->and($data['reply'])->toContain($product->name);
});

test('it works with custom ai provider implementation', function () {
    $customProvider = new class implements AiProvider
    {
        public function isAvailable(): bool
        {
            return true;
        }

        public function interpret(string $message, array $history = []): ?array
        {
            return [
                'reply' => 'Custom AI interpreted response',
                'filters' => ['max_price' => 1000],
            ];
        }
    };

    $this->app->instance(AiProvider::class, $customProvider);

    $response = $this->postJson(route('ai.chat'), [
        'message' => 'Any recommendation',
    ])->assertOk();

    $data = $response->json();

    expect($data['reply'])->toBe('Custom AI interpreted response');
});
