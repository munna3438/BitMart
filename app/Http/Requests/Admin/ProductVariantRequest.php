<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductVariant;
use App\Support\ColorPalette;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductVariantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_admin === true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var ProductVariant|null $variant */
        $variant = $this->route('variant');
        $productId = $this->route('product')->id;

        return [
            'size' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'max:50'],
            'color_hex' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('product_variants', 'sku')->ignore($variant)],
            'price_override' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'is_active' => ['nullable', 'boolean'],
            'pair' => [
                Rule::unique('product_variants', 'size')->where(fn ($query) => $query
                    ->where('product_id', $productId)
                    ->where('color', $this->input('color')))
                    ->ignore($variant),
            ],
        ];
    }

    protected function prepareForValidation(): void
    {
        $color = trim((string) $this->input('color'));
        $hex = ColorPalette::normalizeHex($this->input('color_hex'))
            ?? ColorPalette::guessHex($color);

        $this->merge([
            'size' => trim((string) $this->input('size')),
            'color' => $color,
            'color_hex' => $hex,
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pair.unique' => 'This size and colour combination already exists for the product.',
        ];
    }
}
