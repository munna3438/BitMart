<?php

namespace App\Http\Requests\Ai;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AiChatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) config('bitmart.ai.enabled', true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:500'],
            'surface' => ['nullable', 'string', Rule::in(['assistant', 'search', 'product'])],
            'product' => ['nullable', 'string', 'exists:products,slug'],
            'context' => ['nullable', 'array'],
            'context.surface' => ['nullable', 'string', Rule::in(['assistant', 'search', 'product'])],
            'context.product' => ['nullable', 'string', 'exists:products,slug'],
        ];
    }

    public function surface(): string
    {
        return (string) ($this->input('context.surface') ?? $this->input('surface') ?? 'assistant');
    }

    public function productSlug(): ?string
    {
        $slug = $this->input('context.product') ?? $this->input('product');

        return $slug !== null && $slug !== '' ? (string) $slug : null;
    }
}
