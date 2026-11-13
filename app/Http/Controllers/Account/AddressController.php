<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Http\Requests\Account\AddressRequest;
use App\Models\Address;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.addresses.index', [
            'addresses' => $request->user()->addresses()
                ->orderByDesc('is_default')
                ->latest()
                ->get(),
            'districts' => config('bitmart.districts', []),
        ]);
    }

    public function store(AddressRequest $request): RedirectResponse
    {
        $isFirst = $request->user()->addresses()->count() === 0;
        $data = $request->safe()->except(['is_default']);

        $address = $request->user()->addresses()->create([
            ...$data,
            'is_default' => $isFirst || $request->boolean('is_default'),
        ]);

        if ($address->is_default) {
            $this->makeDefault($address);
        }

        return back()->with('status', 'Address added.');
    }

    public function update(AddressRequest $request, Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $wasDefault = $address->is_default;
        $address->update($request->safe()->except(['is_default']));

        if ($request->boolean('is_default')) {
            $this->makeDefault($address);
        } elseif ($wasDefault) {
            $this->promoteFallback($address);
        }

        return back()->with('status', 'Address updated.');
    }

    public function destroy(Address $address): RedirectResponse
    {
        $this->authorize('delete', $address);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            $this->promoteFallback($address);
        }

        return back()->with('status', 'Address removed.');
    }

    public function default(Address $address): RedirectResponse
    {
        $this->authorize('update', $address);

        $this->makeDefault($address);

        return back()->with('status', 'Default address updated.');
    }

    private function makeDefault(Address $address): void
    {
        $address->user->addresses()
            ->whereKeyNot($address->id)
            ->update(['is_default' => false]);

        $address->update(['is_default' => true]);
    }

    private function promoteFallback(Address $address): void
    {
        $fallback = Address::where('user_id', $address->user_id)
            ->orderByDesc('updated_at')
            ->first();

        $fallback?->update(['is_default' => true]);
    }
}
