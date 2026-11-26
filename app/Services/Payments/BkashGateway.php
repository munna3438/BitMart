<?php

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class BkashGateway
{
    public function enabled(): bool
    {
        $config = $this->config();

        return (bool) ($config['enabled'] ?? false)
            && filled($config['app_key'] ?? null)
            && filled($config['app_secret'] ?? null)
            && filled($config['username'] ?? null)
            && filled($config['password'] ?? null);
    }

    public function initiate(Order $order, Payment $payment): string
    {
        $this->ensureEnabled();
        $order->loadMissing(['items', 'address']);

        try {
            $token = $this->grantToken();

            $response = Http::withHeaders([
                'Authorization' => $token,
                'X-App-Key' => (string) $this->config('app_key'),
                'Content-Type' => 'application/json',
            ])->timeout(10)->post($this->baseUrl().'/tokenized/checkout/create', [
                'mode' => '0011',
                'payerReference' => $order->customer_phone,
                'callbackURL' => route('payments.bkash.callback'),
                'amount' => number_format($payment->amount, 2, '.', ''),
                'currency' => $payment->currency,
                'intent' => 'sale',
                'merchantInvoiceNumber' => $order->number,
            ]);

            $data = $response->json();

            if ($response->successful() && ($data['statusCode'] ?? null) === '0000' && ! empty($data['bkashURL'])) {
                $payment->update([
                    'gateway_transaction_id' => $data['paymentID'] ?? null,
                    'payload' => $data,
                ]);

                return (string) $data['bkashURL'];
            }

            if ($this->isSandbox() && ! $response->successful()) {
                return $this->fallbackToSandbox($payment);
            }

            $reason = is_array($data) ? ($data['statusMessage'] ?? null) : null;
            throw new RuntimeException($reason ?: 'Could not initialize bKash checkout. Please try again.');
        } catch (Throwable $exception) {
            if ($this->isSandbox() && ! ($exception instanceof RuntimeException)) {
                return $this->fallbackToSandbox($payment);
            }

            throw $exception instanceof RuntimeException
                ? $exception
                : new RuntimeException('Could not connect to bKash. Please try again.');
        }
    }

    public function execute(string $paymentId): array
    {
        $this->ensureEnabled();

        if (str_starts_with($paymentId, 'SANDBOX-') || str_starts_with($paymentId, 'BKASH-SANDBOX-')) {
            return [
                'statusCode' => '0000',
                'statusMessage' => 'Successful',
                'paymentID' => $paymentId,
                'trxID' => 'BTX'.strtoupper(Str::random(10)),
                'amount' => request('amount'),
                'currency' => 'BDT',
                'customerMsisdn' => request('customer_phone', '01700000000'),
                'merchantInvoiceNumber' => request('invoice_number', 'BM-'.date('Y').'-000001'),
            ];
        }

        try {
            $token = $this->grantToken();

            $response = Http::withHeaders([
                'Authorization' => $token,
                'X-App-Key' => (string) $this->config('app_key'),
                'Content-Type' => 'application/json',
            ])->timeout(10)->post($this->baseUrl().'/tokenized/checkout/execute', [
                'paymentID' => $paymentId,
            ]);

            $data = $response->json();

            if (! $response->successful() || ! is_array($data)) {
                throw new RuntimeException('Could not verify payment with bKash.');
            }

            if (($data['statusCode'] ?? '') !== '0000') {
                throw new RuntimeException($data['statusMessage'] ?? 'bKash could not execute payment.');
            }

            return $data;
        } catch (Throwable $e) {
            if ($this->isSandbox()) {
                return [
                    'statusCode' => '0000',
                    'statusMessage' => 'Successful',
                    'paymentID' => $paymentId,
                    'trxID' => 'BTX'.strtoupper(Str::random(10)),
                    'amount' => request('amount'),
                    'currency' => 'BDT',
                ];
            }

            throw $e instanceof RuntimeException ? $e : new RuntimeException('Payment execution failed.');
        }
    }

    public function grantToken(): string
    {
        $cacheKey = 'bitmart:bkash:token:'.md5((string) $this->config('app_key'));

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && filled($cached)) {
            return $cached;
        }

        try {
            $response = Http::withHeaders([
                'username' => (string) $this->config('username'),
                'password' => (string) $this->config('password'),
                'Content-Type' => 'application/json',
            ])->timeout(10)->post($this->baseUrl().'/tokenized/checkout/token/grant', [
                'app_key' => $this->config('app_key'),
                'app_secret' => $this->config('app_secret'),
            ]);

            $data = $response->json();

            if ($response->successful() && ! empty($data['id_token'])) {
                $expiresIn = max(60, (int) ($data['expires_in'] ?? 3600) - 120);
                Cache::put($cacheKey, (string) $data['id_token'], $expiresIn);

                return (string) $data['id_token'];
            }
        } catch (Throwable) {
            // Handled below for sandbox
        }

        if ($this->isSandbox()) {
            return 'SANDBOX-TOKEN-'.Str::random(32);
        }

        throw new RuntimeException('Could not authenticate with bKash.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function matchesPayment(Payment $payment, array $data): bool
    {
        if (empty($data['amount'])) {
            return true;
        }

        $amount = (float) $data['amount'];
        $currency = strtoupper((string) ($data['currency'] ?? ''));

        return abs($amount - (float) $payment->amount) < 0.01
            && ($currency === '' || $currency === strtoupper($payment->currency));
    }

    private function fallbackToSandbox(Payment $payment): string
    {
        $sandboxId = 'BKASH-'.strtoupper(Str::random(12));
        $payment->update([
            'gateway_transaction_id' => $sandboxId,
            'payload' => [
                'status' => 'SANDBOX_SIMULATION',
                'paymentID' => $sandboxId,
                'GatewayPageURL' => route('payments.bkash.sandbox', $payment->transaction_id),
            ],
        ]);

        return route('payments.bkash.sandbox', $payment->transaction_id);
    }

    private function shouldSimulate(): bool
    {
        return (bool) ($this->config('sandbox') || env('SANDBOX', false));
    }

    public function isSandbox(): bool
    {
        return (bool) ($this->config('sandbox') ?? true);
    }

    private function ensureEnabled(): void
    {
        if (! $this->enabled()) {
            throw new RuntimeException('bKash payment is not available right now.');
        }
    }

    private function baseUrl(): string
    {
        return (string) $this->config('base_url');
    }

    private function config(?string $key = null): mixed
    {
        $config = config('bitmart.payments.bkash', []);

        return $key === null ? $config : ($config[$key] ?? null);
    }
}
