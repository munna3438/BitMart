<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesOrders;
use App\Models\Payment;
use App\Services\Payments\BkashGateway;
use App\Services\Payments\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class BkashController extends Controller
{
    use AuthorizesOrders;

    public function sandbox(string $tran_id, PaymentService $payments): View
    {
        $payment = $payments->findByTransaction($tran_id);
        abort_unless($payment, 404);

        $order = $payment->order()->with(['items', 'address'])->firstOrFail();

        return view('payments.bkash-sandbox', [
            'payment' => $payment,
            'order' => $order,
        ]);
    }

    public function callback(
        Request $request,
        PaymentService $payments,
        BkashGateway $gateway,
    ): RedirectResponse {
        $paymentId = (string) $request->input('paymentID', $request->input('payment_id'));
        $tranId = (string) $request->input('tran_id');
        $status = strtolower((string) $request->input('status', ''));

        // Locate payment record
        $payment = null;
        if ($tranId !== '') {
            $payment = $payments->findByTransaction($tranId);
        }

        if (! $payment && $paymentId !== '') {
            $payment = Payment::where('gateway_transaction_id', $paymentId)
                ->orWhere('payload->paymentID', $paymentId)
                ->latest()
                ->first();
        }

        abort_unless($payment, 404);

        $order = $payment->order()->firstOrFail();
        $this->grantOrderAccess($request, $order);

        if ($status === 'cancel') {
            $payments->markFailed($payment, $request->all());

            return redirect()
                ->route('order.failed', $order->number)
                ->with('status', 'bKash payment was cancelled. Your order is waiting for payment.');
        }

        if ($status === 'failure' || $status === 'failed') {
            $payments->markFailed($payment, $request->all());

            return redirect()
                ->route('order.failed', $order->number)
                ->with('status', 'bKash payment was declined. No money has been deducted.');
        }

        if ($status !== 'success') {
            $payments->markFailed($payment, $request->all());

            return redirect()
                ->route('order.failed', $order->number)
                ->with('status', 'bKash payment could not be completed.');
        }

        try {
            $data = $gateway->execute($paymentId);
        } catch (RuntimeException $exception) {
            $payments->markFailed($payment, $request->all());

            return redirect()
                ->route('order.failed', $order->number)
                ->with('status', $exception->getMessage());
        }

        if (! $gateway->matchesPayment($payment, $data)) {
            $payments->markFailed($payment, $data);

            return redirect()
                ->route('order.failed', $order->number)
                ->with('status', 'The payment amount did not match this order. Please contact support.');
        }

        $payments->markPaid($payment, $data);

        return redirect()
            ->route('order.success', $order->number)
            ->with('status', 'Payment received via bKash. Your order is confirmed.');
    }
}
