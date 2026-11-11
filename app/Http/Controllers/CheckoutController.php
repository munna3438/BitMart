<?php

namespace App\Http\Controllers;

use App\Support\DemoStorefront;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function index(): View
    {
        $lines = DemoStorefront::cart();

        return view('checkout', [
            'lines' => $lines,
            'summary' => DemoStorefront::summary($lines),
            'districts' => DemoStorefront::districts(),
        ]);
    }
}
