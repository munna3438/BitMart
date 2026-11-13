<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class SslcommerzGateway
{
    public function enabled(): bool
    {
        $config = $this->config();

        return (bool) ($config['enabled'] ?? false)
            && filled($config['store_id'] ?? null)
            && filled($config['store_password'] ?? null);
    }

    public function initiate(Order $order, Payment $payment): string
    {
        $this->ensureEnabled();
        $order->loadMissing(['items', 'address']);

        $response = Http::asForm()
            ->timeout(30)
            ->post($this->baseUrl().'/gwprocess/v4/api.php', [
                'store_id' => $this->config('store_id'),
                'store_passwd' => $this->config('store_password'),
                'total_amount' => number_format($payment->amount, 2, '.', ''),
                'currency' => $payment->currency,
                'tran_id' => $payment->transaction_id,
                'success_url' => route('payments.sslcommerz.success'),
                'fail_url' => route('payments.sslcommerz.fail'),
                'cancel_url' => route('payments.sslcommerz.cancel'),
                'ipn_url' => route('payments.sslcommerz.ipn'),
                'cus_name' => $order->customer_name,
                'cus_email' => $order->customer_email,
                'cus_phone' => $order->customer_phone,
                'cus_add1' => $order->address?->address_line ?? 'Dhaka',
                'cus_city' => $order->address?->area ?? 'Dhaka',
                'cus_postcode' => $order->address?->postal_code ?? '1000',
                'cus_country' => 'Bangladesh',
                'shipping_method' => 'NO',
                'num_of_item' => (int) $order->items->sum('quantity'),
                'product_name' => $order->items->first()?->product_name ?? 'BitMart order',
                'product_category' => 'Ecommerce',
                'product_profile' => 'general',
            ]);

        $data = $response->json();

        if (! $response->successful() || ($data['status'] ?? null) !== 'SUCCESS' || empty($data['GatewayPageURL'])) {
            $reason = is_array($data) ? ($data['failedreason'] ?? $data['error'] ?? null) : null;

            throw new RuntimeException($reason ?: 'Could not start the online payment. Please try again.');
        }

        $payment->update(['payload' => $data]);

        return (string) $data['GatewayPageURL'];
    }

    /**
     * @return array<string, mixed>
     */
    public function validate(string $validationId): array
    {
        $this->ensureEnabled();

        $response = Http::timeout(30)->get($this->baseUrl().'/validator/api/validationserverAPI.php', [
            'val_id' => $validationId,
            'store_id' => $this->config('store_id'),
            'store_passwd' => $this->config('store_password'),
            'format' => 'json',
        ]);

        $data = $response->json();

        if (! $response->successful() || ! is_array($data)) {
            throw new RuntimeException('Could not verify the payment with SSLCommerz.');
        }

        $status = strtoupper((string) ($data['status'] ?? ''));

        if (! in_array($status, ['VALID', 'VALIDATED'], true)) {
            throw new RuntimeException('SSLCommerz did not validate this payment.');
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function matchesPayment(Payment $payment, array $data): bool
    {
        $amount = (float) ($data['amount'] ?? 0);
        $currency = strtoupper((string) ($data['currency'] ?? ''));

        return abs($amount - (float) $payment->amount) < 0.01
            && ($currency === '' || $currency === strtoupper($payment->currency));
    }

    private function ensureEnabled(): void
    {
        if (! $this->enabled()) {
            throw new RuntimeException('Online payment is not available right now.');
        }
    }

    private function baseUrl(): string
    {
        return $this->config('sandbox') ? 'https://sandbox.sslcommerz.com' : 'https://securepay.sslcommerz.com';
    }

    private function config(?string $key = null): mixed
    {
        $config = config('bitmart.payments.sslcommerz', []);

        return $key === null ? $config : ($config[$key] ?? null);
    }
}
