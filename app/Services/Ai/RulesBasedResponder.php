<?php

namespace App\Services\Ai;

use App\Models\Product;
use App\Support\Money;
use Illuminate\Support\Collection;

final class RulesBasedResponder
{
    /**
     * @param  array{filters: array<string, mixed>, terms: array<int, string>, intent: string}  $intent
     * @param  Collection<int, Product>  $products
     */
    public function respond(array $intent, Collection $products): string
    {
        if ($products->isEmpty()) {
            return $this->emptyMessage($intent);
        }

        $max = $intent['filters']['max_price'] ?? null;

        return match ($intent['intent']) {
            'order' => 'I would love to help you order! Click below to view options and proceed directly to checkout, or add it to your cart:',
            'gift' => 'Here are thoughtful gift ideas shoppers love:',
            'bargain' => 'Here are some budget-friendly picks:',
            'budget' => $max
                ? 'Great picks under '.Money::format((int) $max).':'
                : 'Great picks within your budget:',
            'popular' => "Here's what's trending with shoppers right now:",
            'outfit' => 'A relaxed outfit that works well together:',
            'category' => 'Here are the closest matches I found:',
            default => 'Here are some picks you might like:',
        };
    }

    /**
     * @param  Collection<int, Product>  $related
     */
    public function aboutProduct(Product $product, Collection $related): string
    {
        $specs = collect($product->specs)
            ->filter(fn ($spec): bool => is_array($spec) && isset($spec[0], $spec[1]))
            ->take(3)
            ->map(fn (array $spec): string => "{$spec[0]}: {$spec[1]}")
            ->implode(', ');

        $text = "The {$product->name} is priced at ".Money::format($product->price).'.';

        if ($product->short_description) {
            $text .= ' '.$product->short_description;
        }

        if ($specs !== '') {
            $text .= " Key details — {$specs}.";
        }

        if ($product->delivery_days) {
            $text .= " It ships in {$product->delivery_days}.";
        }

        if ($related->isNotEmpty()) {
            $text .= ' You may also like the options below.';
        }

        return $text;
    }

    /**
     * @param  array{filters: array<string, mixed>, terms: array<int, string>, intent: string}  $intent
     * @return array<int, string>
     */
    public function suggestions(array $intent, Collection $products): array
    {
        return match ($intent['intent']) {
            'order' => ['Go to Checkout', 'View Cart', 'Show popular products'],
            'gift' => ['Gift under ৳2,000', 'Show popular products', 'Find something under ৳1,500'],
            'budget' => ['Show cheaper options', 'Show popular products', 'Help me choose a gift'],
            'bargain' => ['Show popular products', 'Find something under ৳1,500'],
            'category', 'outfit' => ['Show cheaper options', 'Show popular products'],
            default => ['Find something under ৳1,500', 'Help me choose a gift', 'Show popular products'],
        };
    }

    /**
     * @param  array{filters: array<string, mixed>, terms: array<int, string>, intent: string}  $intent
     */
    private function emptyMessage(array $intent): string
    {
        $max = $intent['filters']['max_price'] ?? null;

        if ($intent['intent'] === 'order') {
            return "Tell me which product you'd like to order, or browse categories like T-shirts, kurti or sneakers.";
        }

        if ($intent['intent'] === 'gift') {
            return "I couldn't find a gift match right now. Tell me a budget, or try watches, backpacks or panjabi.";
        }

        if ($max) {
            return "I couldn't find anything under ".Money::format((int) $max).'. Want me to raise the budget a little?';
        }

        return "I couldn't find an exact match. Try a category like T-shirts, kurti or sneakers, or tell me your budget.";
    }
}
