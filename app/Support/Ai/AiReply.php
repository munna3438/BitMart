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
        public ?string $sslcommerzPaymentUrl = null,
        public ?string $orderId = null,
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
            'sslcommerz_payment_url' => $this->sslcommerzPaymentUrl,
            'order_id' => $this->orderId,
            'meta' => [
                'surface' => $this->surface,
            ],
        ];
    }
}
