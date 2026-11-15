<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderIndexRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Orders\OrderLifecycleService;
use App\Support\OrderPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request): View
    {
        $filters = $request->validated();

        $orders = Order::query()
            ->withCount('items')
            ->when($filters['q'] ?? null, function ($query, string $term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('number', 'like', "%{$term}%")
                        ->orWhere('customer_name', 'like', "%{$term}%")
                        ->orWhere('customer_phone', 'like', "%{$term}%")
                        ->orWhere('customer_email', 'like', "%{$term}%");
                });
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['payment_status'] ?? null, fn ($query, string $status) => $query->where('payment_status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => OrderStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'address', 'payments', 'statusHistories.user']);

        return view('admin.orders.show', [
            'order' => $order,
            'detail' => OrderPresenter::detail($order),
            'transitions' => $order->status->allowedTransitions(),
        ]);
    }

    public function updateStatus(
        UpdateOrderStatusRequest $request,
        Order $order,
        OrderLifecycleService $lifecycle,
    ): RedirectResponse {
        $data = $request->validated();
        $status = OrderStatus::from($data['status']);

        try {
            if ($status === OrderStatus::Shipped) {
                $lifecycle->markShipped(
                    $order,
                    $data['carrier'] ?? null,
                    $data['tracking_number'] ?? null,
                    $data['note'] ?? null,
                    $request->user(),
                );
            } else {
                $lifecycle->transition($order, $status, $data['note'] ?? null, $request->user());
            }
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        }

        return back()->with('status', "Order {$order->number} marked {$status->label()}.");
    }

    public function updatePaymentStatus(
        Request $request,
        Order $order,
    ): RedirectResponse {
        $data = $request->validate([
            'payment_status' => ['required', 'string', Rule::enum(PaymentStatus::class)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $status = PaymentStatus::from($data['payment_status']);

        DB::transaction(function () use ($order, $status, $data, $request): void {
            $order->update(['payment_status' => $status]);

            $payments = $order->payments();
            if ($payments->exists()) {
                $payments->update([
                    'status' => $status,
                    'paid_at' => $status === PaymentStatus::Paid ? now() : null,
                    'failed_at' => $status === PaymentStatus::Failed ? now() : null,
                ]);
            } else {
                $order->payments()->create([
                    'method' => $order->payment_method ?? PaymentMethod::Cod,
                    'gateway' => null,
                    'status' => $status,
                    'amount' => $order->total,
                    'currency' => $order->currency,
                    'transaction_id' => 'BM'.now()->format('ymdHis').strtoupper(Str::random(8)),
                    'paid_at' => $status === PaymentStatus::Paid ? now() : null,
                    'failed_at' => $status === PaymentStatus::Failed ? now() : null,
                ]);
            }

            $note = "Payment status updated to {$status->label()} by admin (".($request->user()?->name ?? 'Admin').').';
            if (! empty($data['note'])) {
                $note .= ' Note: '.$data['note'];
            }

            $order->statusHistories()->create([
                'status' => $order->status,
                'note' => $note,
                'user_id' => $request->user()?->id,
            ]);
        });

        return back()->with('status', "Payment status for order {$order->number} updated to {$status->label()}.");
    }
}
