<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $term = trim((string) $request->query('q'));

        $customers = User::query()
            ->where('is_admin', false)
            ->withCount('orders')
            ->withSum('orders as lifetime_spend', 'total')
            ->when($term !== '', function ($query) use ($term): void {
                $query->where(function ($query) use ($term): void {
                    $query->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'term' => $term,
        ]);
    }

    public function show(User $customer): View
    {
        abort_if($customer->is_admin, 404);

        $customer->load(['addresses', 'reviews.product:id,name,slug']);

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $customer->orders()->withCount('items')->latest('id')->paginate(10),
            'lifetimeSpend' => (int) Order::query()->whereBelongsTo($customer)->sum('total'),
        ]);
    }
}
