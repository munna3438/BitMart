@props([
    'action',
    'method' => 'POST',
    'address' => null,
    'districts' => [],
    'submitLabel' => 'Save address',
])

<form method="POST" action="{{ $action }}" class="grid gap-4 sm:grid-cols-2">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <x-form-field label="Label" name="label" :value="$address?->label" placeholder="Home / Office" span="sm:col-span-2" />
    <x-form-field label="Full name" name="name" :value="$address?->name" placeholder="Arif Hossain" autocomplete="name" required />
    <x-form-field label="Phone number" name="phone" :value="$address?->phone" type="tel" placeholder="01XXXXXXXXX" autocomplete="tel" required />
    <x-form-field label="Address line" name="address_line" :value="$address?->address_line" placeholder="House 42, Road 7, Dhanmondi" autocomplete="street-address" required span="sm:col-span-2" />
    <x-form-field label="Area / Thana" name="area" :value="$address?->area" placeholder="Dhanmondi" autocomplete="address-level3" required />
    <x-form-select label="District" name="district" :options="$districts" :selected="$address?->district" placeholder="Select district" required />
    <x-form-field label="Postal code" name="postal_code" :value="$address?->postal_code" placeholder="1209" autocomplete="postal-code" span="sm:col-span-2" />

    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-neutral-600 sm:col-span-2">
        <input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address?->is_default)) class="size-4 rounded accent-primary-700">
        Make this my default delivery address
    </label>

    <div class="sm:col-span-2">
        <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
            <x-icon name="check" class="size-4" />
            {{ $submitLabel }}
        </button>
    </div>
</form>
