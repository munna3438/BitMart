<x-layouts.admin heading="Customers" description="Customer accounts, lifetime spend and order counts.">

    <form method="GET" action="{{ route('admin.customers.index') }}" class="mb-5 flex flex-wrap gap-2 rounded-xl border border-neutral-200 bg-white p-4 shadow-xs">
        <input name="q" value="{{ $term }}" placeholder="Search name, email or phone" class="h-10 min-w-0 flex-1 rounded-md border border-neutral-300 px-3.5 text-sm">
        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">Search</button>
        @if ($term !== '')
            <a href="{{ route('admin.customers.index') }}" class="inline-flex h-10 items-center px-2 text-xs font-semibold text-neutral-500 hover:text-neutral-800">Clear</a>
        @endif
    </form>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        @if ($customers->isEmpty())
            <p class="px-5 py-10 text-center text-sm text-neutral-500">No customer accounts found.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-sm">
                    <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                        <tr>
                            <th class="px-4 py-3 font-semibold">Customer</th>
                            <th class="px-4 py-3 font-semibold">Phone</th>
                            <th class="px-4 py-3 font-semibold">Orders</th>
                            <th class="px-4 py-3 font-semibold">Lifetime spend</th>
                            <th class="px-4 py-3 font-semibold">Joined</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100">
                        @foreach ($customers as $customer)
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="font-semibold text-neutral-900 hover:text-primary-700">{{ $customer->name }}</a>
                                    <p class="text-xs text-neutral-500">{{ $customer->email }}</p>
                                </td>
                                <td class="px-4 py-3 text-neutral-600">{{ $customer->phone ?? '—' }}</td>
                                <td class="px-4 py-3 tabular-nums text-neutral-600">{{ $customer->orders_count }}</td>
                                <td class="px-4 py-3 font-semibold tabular-nums text-neutral-900">{{ \App\Support\Money::format((int) $customer->lifetime_spend) }}</td>
                                <td class="px-4 py-3 text-xs text-neutral-500">{{ $customer->created_at?->format('j M Y') }}</td>
                                <td class="px-4 py-3 text-right">
                                    <a href="{{ route('admin.customers.show', $customer) }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">View</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <div class="mt-5">{{ $customers->links() }}</div>

</x-layouts.admin>
