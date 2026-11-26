<?php

namespace App\Services\Payments;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Orders\OrderLifecycleService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class PaymentService
{
    public function __construct(
        private readonly SslcommerzGateway $sslcommerz,
        private readonly BkashGateway $bkash,
        private readonly OrderLifecycleService $lifecycle,
    ) {}

    public function createForOrder(Order $order, ?PaymentMethod $method = null): Payment
    {
        $method ??= $order->payment_method ?? PaymentMethod::Cod;

        $gateway = match ($method) {
            PaymentMethod::Bkash => 'bkash',
            PaymentMethod::Sslcommerz => 'sslcommerz',
            default => null,
        };

        return $order->payments()->create([
            'method' => $method,
            'gateway' => $gateway,
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
            'currency' => $order->currency,
            'transaction_id' => $this->transactionId(),
        ]);
    }

    public function startOnlinePayment(Order $order): string
    {
        if ($order->isPaid()) {
            throw new RuntimeException('This order has already been paid.');
        }

        if ($order->status->isTerminal()) {
            throw new RuntimeException('This order can no longer be paid.');
        }

        $method = $order->payment_method;
        if (! $method || ! $method->isOnline()) {
            $method = PaymentMethod::Sslcommerz;
            $order->update(['payment_method' => $method]);
        }

        $payment = $order->payments()
            ->where('method', $method)
            ->where('status', PaymentStatus::Pending)
            ->latest()
            ->first();

        if (! $payment) {
            $payment = $this->createForOrder($order, $method);
        }

        $payment->update(['status' => PaymentStatus::Pending, 'failed_at' => null]);

        $url = match ($method) {
            PaymentMethod::Bkash => $this->bkash->initiate($order, $payment),
            default => $this->sslcommerz->initiate($order, $payment),
        };

        $order->update(['payment_status' => PaymentStatus::Pending]);

        return $url;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function markPaid(Payment $payment, array $data): void
    {
        if ($payment->status === PaymentStatus::Paid) {
            return;
        }

        DB::transaction(function () use ($payment, $data): void {
            $gatewayTrxId = $data['val_id']
                ?? $data['trxID']
                ?? $data['bank_tran_id']
                ?? $data['paymentID']
                ?? $payment->gateway_transaction_id;

            $payment->update([
                'status' => PaymentStatus::Paid,
                'gateway_transaction_id' => $gatewayTrxId,
                'payload' => $data,
                'paid_at' => now(),
                'failed_at' => null,
            ]);

            $order = $payment->order()->firstOrFail();
            $order->update(['payment_status' => PaymentStatus::Paid]);

            if ($order->status === OrderStatus::Pending) {
                $gatewayLabel = $payment->method === PaymentMethod::Bkash ? 'bKash' : 'SSLCommerz';
                $this->lifecycle->confirm($order, "Payment received via {$gatewayLabel} ({$payment->transaction_id}).");
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function markFailed(Payment $payment, array $data = []): void
    {
        if ($payment->status === PaymentStatus::Paid) {
            return;
        }

        DB::transaction(function () use ($payment, $data): void {
            $payment->update([
                'status' => PaymentStatus::Failed,
                'payload' => $data ?: $payment->payload,
                'failed_at' => now(),
            ]);

            $order = $payment->order()->firstOrFail();

            if (! $order->isPaid()) {
                $order->update(['payment_status' => PaymentStatus::Failed]);
            }
        });
    }

    public function findByTransaction(string $transactionId): ?Payment
    {
        return Payment::where('transaction_id', $transactionId)->first();
    }

    private function transactionId(): string
    {
        do {
            $id = 'BM'.now()->format('ymdHis').strtoupper(Str::random(8));
        } while (Payment::where('transaction_id', $id)->exists());

        return $id;
    }
}
