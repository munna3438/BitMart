<?php

namespace App\Services\Ai;

use Illuminate\Support\Str;

final class IntentParser
{
    /**
     * Shopper words mapped to a canonical catalog search term.
     *
     * @var array<string, string>
     */
    private const TERMS = [
        't-shirt' => 't-shirt',
        'tshirt' => 't-shirt',
        't shirt' => 't-shirt',
        'tee' => 't-shirt',
        'kurti' => 'kurti',
        'kurta' => 'kurti',
        'panjabi' => 'panjabi',
        'punjabi' => 'panjabi',
        'sneaker' => 'sneakers',
        'sneakers' => 'sneakers',
        'shoe' => 'sneakers',
        'shoes' => 'sneakers',
        'running' => 'sneakers',
        'backpack' => 'backpack',
        'bag' => 'backpack',
        'watch' => 'watch',
        'oxford' => 'oxford',
        'office' => 'shirt',
        'summer' => 'shirt',
        'shirt' => 'shirt',
    ];

    /**
     * @return array{
     *     filters: array<string, mixed>,
     *     terms: array<int, string>,
     *     intent: string
     * }
     */
    public function parse(string $message): array
    {
        $text = Str::lower(trim($message));

        $filters = ['in_stock' => 1];
        $flags = [];

        if (preg_match('/(?:under|below|less than|up ?to|within|max(?:imum)?|budget of)\s*৳?\s*([\d,]+)/u', $text, $matches)) {
            $filters['max_price'] = (int) str_replace(',', '', $matches[1]);
            $flags['budget'] = true;
        }

        if (preg_match('/(?:over|above|more than|at least|min(?:imum)?)\s*৳?\s*([\d,]+)/u', $text, $matches)) {
            $filters['min_price'] = (int) str_replace(',', '', $matches[1]);
        }

        if (preg_match('/\b(cheap|cheaper|budget|affordable|lowest price)\b/u', $text)) {
            $filters['sort'] = 'price_asc';
            $flags['bargain'] = true;
        } elseif (preg_match('/\b(popular|trending|bestsell\w*|best sell\w*|most wanted)\b/u', $text)) {
            $filters['sort'] = 'popular';
            $flags['popular'] = true;
        } elseif (preg_match('/\b(top rated|best reviewed|highest rated|best quality)\b/u', $text)) {
            $filters['sort'] = 'rating';
        } elseif (preg_match('/\b(newest|latest|new arrivals?)\b/u', $text)) {
            $filters['sort'] = 'newest';
        }

        if (preg_match('/\bgifts?\b|\bpresent\b/u', $text)) {
            $flags['gift'] = true;
        }

        if (preg_match('/\boutfit\b|\blook\b|\bevent\b|\bparty\b|\bwedding\b/u', $text)) {
            $flags['occasion'] = true;
        }

        if (preg_match('/\b(order|orders|ordering|buy|buying|purchase|checkout|booking|অর্ডার|কিনব|কিনতে চাই)\b/u', $text)
            || Str::contains($text, ['order korte', 'order dibo', 'kinte chai'])) {
            $flags['order'] = true;
        }

        $terms = $this->terms($text);

        return [
            'filters' => $filters,
            'terms' => $terms,
            'intent' => $this->intent($flags, $terms, $filters),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function terms(string $text): array
    {
        $terms = [];

        foreach (self::TERMS as $needle => $canonical) {
            if (preg_match('/\b'.preg_quote($needle, '/').'\b/u', $text)) {
                $terms[$canonical] = true;
            }
        }

        if (isset($terms['t-shirt'])) {
            unset($terms['shirt']);
        }

        return array_keys($terms);
    }

    /**
     * @param  array<string, bool>  $flags
     * @param  array<int, string>  $terms
     * @param  array<string, mixed>  $filters
     */
    private function intent(array $flags, array $terms, array $filters): string
    {
        return match (true) {
            $flags['order'] ?? false => 'order',
            $flags['gift'] ?? false => 'gift',
            $flags['bargain'] ?? false => 'bargain',
            isset($filters['max_price']) => 'budget',
            $flags['popular'] ?? false => 'popular',
            $terms !== [] => 'category',
            $flags['occasion'] ?? false => 'outfit',
            default => 'general',
        };
    }
}
