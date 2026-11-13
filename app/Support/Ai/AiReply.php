<?php

namespace App\Support\Ai;

use Illuminate\Support\Collection;

final readonly class AiReply
{
    /**
     * @param  Collection<int, object>  $products  Product cards from ProductPresenter::card()
     * @param  array<int, string>  $suggestions
     */
    public function __construct(
        public string $text,
        public Collection $products,
        public array $suggestions = [],
        public string $surface = 'assistant',
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'reply' => $this->text,
            'products' => $this->products->values()->all(),
            'suggestions' => $this->suggestions,
            'meta' => [
                'surface' => $this->surface,
            ],
        ];
    }
}
