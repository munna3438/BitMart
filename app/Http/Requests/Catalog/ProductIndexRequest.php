<?php

namespace App\Http\Requests\Catalog;

use App\Services\Catalog\ProductBrowser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'exists:categories,slug'],
            'brand' => ['nullable', 'string', 'exists:brands,slug'],
            'min_price' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_price' => [
                'nullable',
                'integer',
                'min:0',
                'max:1000000',
                Rule::when($this->filled('min_price'), ['gte:min_price']),
            ],
            'rating' => ['nullable', 'numeric', 'in:1,2,3,4,5'],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', Rule::in(array_keys(ProductBrowser::SORTS))],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
