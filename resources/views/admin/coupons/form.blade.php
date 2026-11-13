@php($isEdit = $coupon->exists)

<x-layouts.admin :heading="$isEdit ? 'Edit coupon' : 'New coupon'">
    <x-slot:actions>
        <a href="{{ route('admin.coupons.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="chevron-left" class="size-4" />
            Coupons
        </a>
    </x-slot:actions>

    <form method="POST" action="{{ $isEdit ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form-field label="Code" name="code" :value="$coupon->code" required hint="Customers enter this at cart or checkout." />
                <div>
                    <label for="type" class="block text-sm font-semibold text-neutral-900">Type <span class="text-error-700">*</span></label>
                    <select id="type" name="type" class="mt-2 h-11 w-full rounded-md border border-neutral-300 bg-white px-3.5 text-sm">
                        @foreach ($types as $type)
                            <option value="{{ $type->value }}" @selected(old('type', $coupon->type?->value) === $type->value)>{{ $type->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-form-field label="Value" name="value" type="number" :value="$coupon->value" required inputmode="numeric" hint="Percentage points or taka amount." />
                <x-form-field label="Minimum subtotal (৳)" name="minimum_subtotal" type="number" :value="$coupon->minimum_subtotal ?? 0" inputmode="numeric" />
                <x-form-field label="Maximum discount (৳)" name="maximum_discount" type="number" :value="$coupon->maximum_discount" inputmode="numeric" hint="Optional cap for percentage coupons." />
                <x-form-field label="Usage limit" name="usage_limit" type="number" :value="$coupon->usage_limit" inputmode="numeric" hint="Leave blank for unlimited." />
                <x-form-field label="Starts at" name="starts_at" type="datetime-local" :value="$coupon->starts_at?->format('Y-m-d\TH:i')" />
                <x-form-field label="Ends at" name="ends_at" type="datetime-local" :value="$coupon->ends_at?->format('Y-m-d\TH:i')" />
            </div>

            <label class="mt-4 flex cursor-pointer items-center gap-2 text-sm text-neutral-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active)) class="size-4 rounded border-neutral-300 accent-primary-700">
                Coupon is active
            </label>
        </section>

        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
            {{ $isEdit ? 'Save coupon' : 'Create coupon' }}
        </button>
    </form>

</x-layouts.admin>
