<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->loadCount('addresses');

        return view('account.dashboard', [
            'user' => $user,
            'addresses' => $user->addresses()
                ->orderByDesc('is_default')
                ->latest()
                ->take(2)
                ->get(),
        ]);
    }
}
