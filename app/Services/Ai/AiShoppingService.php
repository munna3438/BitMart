<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProvider;
use App\Models\Product;
use App\Services\Ai\Tools\CatalogSearchTool;
use App\Support\Ai\AiReply;
use App\Support\ProductPresenter;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class AiShoppingService
{
    private const SURFACES = ['assistant', 'search', 'product'];

    public function __construct(
        private readonly AiProvider $provider,
        private readonly IntentParser $parser,
        private readonly RulesBasedResponder $responder,
        private readonly CatalogSearchTool $catalog,
        private readonly ConversationStore $conversation,
    ) {}

    public function chat(string $message, ?string $productSlug = null, string $surface = 'assistant'): AiReply
    {
        $surface = in_array($surface, self::SURFACES, true) ? $surface : 'assistant';
        $history = $this->conversation->history($surface);

        $interpreted = $this->provider->isAvailable()
            ? $this->provider->interpret($message, $history)
            : null;

        $intent = $this->parser->parse($message);
        $filters = array_merge($intent['filters'], $interpreted['filters'] ?? []);
        $filters = array_merge($filters, $this->catalog->taxonomyFor($message));

        [$intent, $filters] = $this->applyFollowUp($message, $history, $intent, $filters);

        $limit = max(1, (int) config('bitmart.ai.max_products', 4));

        if ($surface === 'product' && $productSlug !== null) {
            $product = Product::active()->with(['category', 'brand', 'variants'])->where('slug', $productSlug)->first();

            $isAboutCurrent = $intent['terms'] === []
                || Str::contains(Str::lower($product?->name ?? ''), $intent['terms'])
                || Str::contains(Str::lower($product?->category?->name ?? ''), $intent['terms']);

            if ($product && $isAboutCurrent) {
                $related = $this->catalog
                    ->search(['category' => $product->category?->slug], [], $limit)
                    ->reject(fn (Product $candidate): bool => $candidate->is($product))
                    ->values();

                return $this->finish(
                    $surface,
                    $message,
                    $interpreted['reply'] ?? $this->responder->aboutProduct($product, $related),
                    $related,
                    $intent,
                );
            }
        }

        $products = $this->catalog->search($filters, $intent['terms'], $limit);

        return $this->finish(
            $surface,
            $message,
            $interpreted['reply'] ?? $this->responder->respond($intent, $products),
            $products,
            $intent,
        );
    }

    /**
     * @param  Collection<int, Product>  $products
     * @param  array{filters: array<string, mixed>, terms: array<int, string>, intent: string}  $intent
     */
    private function finish(string $surface, string $message, string $text, Collection $products, array $intent): AiReply
    {
        $this->conversation->push($surface, $message, $text);

        return new AiReply(
            $text,
            $products->map(fn (Product $product): object => ProductPresenter::card($product)),
            $this->responder->suggestions($intent, $products),
            $surface,
        );
    }

    /**
     * Carry the previous shopper turn into follow-ups such as "show cheaper ones".
     *
     * @param  array<int, array{role: string, content: string}>  $history
     * @param  array{filters: array<string, mixed>, terms: array<int, string>, intent: string}  $intent
     * @param  array<string, mixed>  $filters
     * @return array{0: array<string, mixed>, 1: array<string, mixed>}
     */
    private function applyFollowUp(string $message, array $history, array $intent, array $filters): array
    {
        if (! preg_match('/\b(cheaper|more|other|another|show more|similar|instead)\b/u', Str::lower($message))) {
            return [$intent, $filters];
        }

        $previous = collect($history)->last(fn (array $turn): bool => $turn['role'] === 'user');

        if (! $previous) {
            return [$intent, $filters];
        }

        $prior = $this->parser->parse($previous['content']);

        $intent['terms'] = $intent['terms'] !== [] ? $intent['terms'] : $prior['terms'];
        $filters = array_merge($prior['filters'], $filters);

        if (preg_match('/\bcheap\w*\b/u', Str::lower($message))) {
            $filters['sort'] = 'price_asc';
            $intent['intent'] = 'bargain';
        }

        return [$intent, $filters];
    }
}
