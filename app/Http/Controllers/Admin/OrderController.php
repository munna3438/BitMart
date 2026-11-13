<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderIndexRequest;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\Orders\OrderLifecycleService;
use App\Support\OrderPresenter;
use Illuminate\Http\RedirectResponse;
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
}
