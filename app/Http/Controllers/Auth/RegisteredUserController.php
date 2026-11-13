<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Services\Cart\CartService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, CartService $cart): RedirectResponse
    {
        $guestSessionId = $request->session()->getId();

        $user = User::create($request->safe()->only([
            'name',
            'email',
            'phone',
            'password',
        ]));

        Auth::login($user);
        $request->session()->regenerate();

        $cart->mergeGuestCart($user, $guestSessionId);

        return redirect()
            ->route('account.index')
            ->with('status', 'Welcome to BitMart, '.$user->name.'.');
    }
}
