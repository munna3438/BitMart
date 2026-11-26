<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesOrders;
use App\Services\Payments\PaymentService;
use App\Services\Payments\SslcommerzGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use RuntimeException;

class SslcommerzController extends Controller
{
    use AuthorizesOrders;

    public function sandbox(string $tran_id, PaymentService $payments): View
    {
        $payment = $payments->findByTransaction($tran_id);
        abort_unless($payment, 404);

        $order = $payment->order()->with(['items', 'address'])->firstOrFail();

        return view('payments.sslcommerz-sandbox', [
            'payment' => $payment,
            'order' => $order,
        ]);
    }

    public function success(
        Request $request,
        PaymentService $payments,
        SslcommerzGateway $gateway,
    ): RedirectResponse {
        $payment = $payments->findByTransaction((string) $request->input('tran_id'));
        abort_unless($payment, 404);

        $order = $payment->order()->firstOrFail();
        $this->grantOrderAccess($request, $order);

        $validationId = (string) $request->input('val_id');

        if ($validationId === '') {
            $payments->markFailed($payment, $request->all());

            return redirect()
                ->route('order.failed', $order->number)
                ->with('status', 'The payment was not completed. You can try again.');
        }

        try {
            $data = $gateway->validate($validationId);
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
                ->with('status', 'The paid amount did not match this order. Please contact support.');
        }

        $payments->markPaid($payment, $data);

        return redirect()
            ->route('order.success', $order->number)
            ->with('status', 'Payment received. Your order is confirmed.');
    }

    public function fail(Request $request, PaymentService $payments): RedirectResponse
    {
        $payment = $payments->findByTransaction((string) $request->input('tran_id'));
        abort_unless($payment, 404);

        $order = $payment->order()->firstOrFail();
        $this->grantOrderAccess($request, $order);

        $payments->markFailed($payment, $request->all());

        return redirect()
            ->route('order.failed', $order->number)
            ->with('status', 'The payment was declined. No money has been taken.');
    }

    public function cancel(Request $request, PaymentService $payments): RedirectResponse
    {
        $payment = $payments->findByTransaction((string) $request->input('tran_id'));
        abort_unless($payment, 404);

        $order = $payment->order()->firstOrFail();
        $this->grantOrderAccess($request, $order);

        $payments->markFailed($payment, $request->all());

        return redirect()
            ->route('order.failed', $order->number)
            ->with('status', 'The payment was cancelled. Your order is still waiting for payment.');
    }

    public function ipn(
        Request $request,
        PaymentService $payments,
        SslcommerzGateway $gateway,
    ): Response {
        $payment = $payments->findByTransaction((string) $request->input('tran_id'));

        if (! $payment) {
            return response('Invalid transaction', 404);
        }

        $validationId = (string) $request->input('val_id');

        if ($validationId === '') {
            return response('Missing validation id', 422);
        }

        try {
            $data = $gateway->validate($validationId);
        } catch (RuntimeException) {
            return response('Payment validation failed', 422);
        }

        if (! $gateway->matchesPayment($payment, $data)) {
            return response('Payment amount mismatch', 422);
        }

        $payments->markPaid($payment, $data);

        return response('OK');
    }
}
