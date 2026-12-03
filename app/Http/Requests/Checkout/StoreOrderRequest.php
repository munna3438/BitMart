<?php

namespace App\Http\Requests\Checkout;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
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
        $paymentMethods = ['cod'];

        if (config('bitmart.payments.sslcommerz.enabled')) {
            $paymentMethods[] = 'sslcommerz';
        }

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^01[3-9]\d{8}$/'],
            'address_phone' => ['required', 'string', 'max:20', 'regex:/^01[3-9]\d{8}$/'],
            'address' => ['required', 'string', 'max:255'],
            'area' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', Rule::in(config('bitmart.districts', []))],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'delivery_method' => ['required', 'string', Rule::in(array_keys(config('bitmart.delivery', [])))],
            'payment_method' => ['required', 'string', Rule::in($paymentMethods)],
            'note' => ['nullable', 'string', 'max:1000'],
            'email_updates' => ['nullable', 'boolean'],
            'save_address' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'phone' => $this->digits($this->input('phone')),
            'address_phone' => $this->digits($this->input('address_phone')),
            'postal_code' => filled($this->input('postal_code')) ? trim((string) $this->input('postal_code')) : null,
            'email_updates' => $this->boolean('email_updates'),
            'save_address' => $this->boolean('save_address'),
        ]);
    }

    private function digits(mixed $value): string
    {
        if (! is_string($value)) {
            return '';
        }

        $digits = preg_replace('/\D+/', '', $value) ?: '';

        if (strlen($digits) === 13 && str_starts_with($digits, '8801')) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }
}
