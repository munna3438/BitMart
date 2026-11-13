<x-layouts.admin heading="Coupons" description="Promo codes applied at cart and checkout.">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.create') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary-700 px-3.5 text-xs font-semibold text-white transition hover:bg-primary-800">
            <x-icon name="plus" class="size-4" />
            New coupon
        </a>
    </x-slot:actions>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Code</th>
                        <th class="px-4 py-3 font-semibold">Discount</th>
                        <th class="px-4 py-3 font-semibold">Minimum</th>
                        <th class="px-4 py-3 font-semibold">Used</th>
                        <th class="px-4 py-3 font-semibold">Window</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($coupons as $coupon)
                        <tr class="transition hover:bg-neutral-50">
                            <td class="px-4 py-3">
                                <a href="{{ route('admin.coupons.edit', $coupon) }}" class="font-mono text-sm font-bold text-neutral-900 hover:text-primary-700">{{ $coupon->code }}</a>
                            </td>
                            <td class="px-4 py-3 text-neutral-700">
                                {{ $coupon->type === \App\Enums\CouponType::Percentage ? $coupon->value.'%' : \App\Support\Money::format($coupon->value) }}
                                @if ($coupon->maximum_discount)
                                    <span class="block text-[11px] text-neutral-400">max {{ \App\Support\Money::format($coupon->maximum_discount) }}</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 tabular-nums text-neutral-600">{{ \App\Support\Money::format($coupon->minimum_subtotal) }}</td>
                            <td class="px-4 py-3 tabular-nums text-neutral-600">{{ $coupon->used_count }}@if ($coupon->usage_limit) / {{ $coupon->usage_limit }}@endif</td>
                            <td class="px-4 py-3 text-xs text-neutral-500">
                                {{ $coupon->starts_at?->format('j M Y') ?? 'Any time' }}<br>
                                {{ $coupon->ends_at?->format('j M Y') ?? 'No expiry' }}
                            </td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                    'bg-success-50 text-success-700' => $coupon->is_active,
                                    'bg-neutral-100 text-neutral-500' => ! $coupon->is_active,
                                ])>{{ $coupon->is_active ? 'Active' : 'Inactive' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.coupons.edit', $coupon) }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">Edit</a>
                                    <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete this coupon?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-error-700 hover:text-error-800">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-neutral-500">No coupons yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-5">{{ $coupons->links() }}</div>

</x-layouts.admin>
