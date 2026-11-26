<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SSLCommerz Secure Payment — BitMart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-neutral-100 font-sans text-neutral-800 antialiased min-h-screen flex flex-col justify-between">

    {{-- Top navigation bar --}}
    <header class="border-b border-neutral-200 bg-white py-3.5 shadow-xs">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 sm:px-6">
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="rounded bg-primary-700 px-2 py-1 text-xs font-black tracking-wider text-white">SSLCOMMERZ</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-neutral-400">Secure Gateway</span>
                </div>
            </div>
            <div class="flex items-center gap-2 text-xs font-medium text-neutral-600">
                <x-icon name="lock" class="size-3.5 text-success-700" />
                <span>256-Bit SSL Encrypted</span>
            </div>
        </div>
    </header>

    {{-- Main payment container --}}
    <main class="mx-auto w-full max-w-5xl px-4 py-8 sm:px-6 flex-1">

        {{-- Sandbox Notice Banner --}}
        <div class="mb-6 rounded-xl border border-warning-200 bg-amber-50 p-4 text-xs sm:text-sm text-amber-900 shadow-xs flex items-start gap-3">
            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-amber-200 text-amber-900 font-bold">i</span>
            <div class="flex-1">
                <p class="font-bold">SSLCommerz Sandbox Test Environment</p>
                <p class="mt-0.5 text-xs text-amber-800">You are in sandbox simulation mode. No real money will be charged. Click "Pay Successfully" to simulate a validated transaction or test failure/cancel cases.</p>
            </div>
            <span class="rounded bg-amber-200/80 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-900">Sandbox</span>
        </div>

        <div class="grid gap-6 lg:grid-cols-[1fr_340px]">

            {{-- Left column: payment tabs & forms --}}
            <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-7">
                
                {{-- Payment method tab selector --}}
                <div class="border-b border-neutral-200" x-data="{ tab: 'cards' }">
                    <div class="flex space-x-6 text-sm font-semibold text-neutral-600">
                        <button type="button" @click="tab = 'cards'" :class="tab === 'cards' ? 'border-primary-700 text-primary-700 border-b-2 pb-3' : 'pb-3 text-neutral-500 hover:text-neutral-900'">
                            Cards & Net Banking
                        </button>
                        <button type="button" @click="tab = 'mobile'" :class="tab === 'mobile' ? 'border-primary-700 text-primary-700 border-b-2 pb-3' : 'pb-3 text-neutral-500 hover:text-neutral-900'">
                            Mobile Banking
                        </button>
                    </div>

                    {{-- CARDS TAB --}}
                    <div x-show="tab === 'cards'" class="pt-6 space-y-6">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-500">Accepted Cards</label>
                            <div class="mt-2.5 flex flex-wrap gap-2.5">
                                <span class="rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-800">VISA</span>
                                <span class="rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-800">MasterCard</span>
                                <span class="rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-800">Amex</span>
                                <span class="rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-800">DBBL Nexus</span>
                            </div>
                        </div>

                        {{-- Card form (Simulation) --}}
                        <div class="space-y-4 rounded-xl border border-neutral-200 bg-neutral-50/50 p-4 sm:p-5">
                            <div>
                                <label class="block text-xs font-semibold text-neutral-700">Card Number</label>
                                <div class="mt-1 flex items-center rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm shadow-2xs">
                                    <input type="text" readonly value="4111 •••• •••• 1111" class="w-full bg-transparent font-mono text-neutral-800 focus:outline-none">
                                    <span class="rounded bg-neutral-100 px-1.5 py-0.5 text-[10px] font-bold text-neutral-600">VISA</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-neutral-700">Expires</label>
                                    <input type="text" readonly value="12/28" class="mt-1 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-mono text-neutral-800 focus:outline-none shadow-2xs">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-neutral-700">CVV / CVC</label>
                                    <input type="password" readonly value="•••" class="mt-1 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm font-mono text-neutral-800 focus:outline-none shadow-2xs">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-neutral-700">Cardholder Name</label>
                                <input type="text" readonly value="{{ $order->customer_name }}" class="mt-1 w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm text-neutral-800 focus:outline-none shadow-2xs">
                            </div>
                        </div>
                    </div>

                    {{-- MOBILE BANKING TAB --}}
                    <div x-show="tab === 'mobile'" class="pt-6 space-y-4" style="display: none;">
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-500">Select Provider</label>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div class="flex flex-col items-center justify-center rounded-xl border-2 border-primary-600 bg-primary-50/40 p-3 text-center">
                                <span class="size-8 rounded-full bg-[#D12053] flex items-center justify-center text-white font-black text-sm">b</span>
                                <span class="mt-2 text-xs font-bold text-neutral-900">bKash</span>
                            </div>
                            <div class="flex flex-col items-center justify-center rounded-xl border border-neutral-200 bg-white p-3 text-center opacity-80">
                                <span class="size-8 rounded-full bg-[#F7941D] flex items-center justify-center text-white font-black text-sm">N</span>
                                <span class="mt-2 text-xs font-bold text-neutral-900">Nagad</span>
                            </div>
                            <div class="flex flex-col items-center justify-center rounded-xl border border-neutral-200 bg-white p-3 text-center opacity-80">
                                <span class="size-8 rounded-full bg-[#8C3494] flex items-center justify-center text-white font-black text-sm">R</span>
                                <span class="mt-2 text-xs font-bold text-neutral-900">Rocket</span>
                            </div>
                            <div class="flex flex-col items-center justify-center rounded-xl border border-neutral-200 bg-white p-3 text-center opacity-80">
                                <span class="size-8 rounded-full bg-[#0089D0] flex items-center justify-center text-white font-black text-sm">U</span>
                                <span class="mt-2 text-xs font-bold text-neutral-900">Upay</span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Action Triggers --}}
                <div class="mt-8 border-t border-neutral-200 pt-6">
                    <p class="text-xs font-bold uppercase tracking-wider text-neutral-500 mb-3">Complete Sandbox Action</p>
                    
                    {{-- Success Form --}}
                    <form method="POST" action="{{ route('payments.sslcommerz.success') }}">
                        @csrf
                        <input type="hidden" name="tran_id" value="{{ $payment->transaction_id }}">
                        <input type="hidden" name="val_id" value="VAL-SANDBOX-{{ strtoupper(Str::random(10)) }}">
                        <input type="hidden" name="amount" value="{{ number_format($payment->amount, 2, '.', '') }}">
                        <input type="hidden" name="currency" value="{{ $payment->currency }}">
                        <input type="hidden" name="card_type" value="VISA-SSLCommerz">
                        
                        <button type="submit" class="w-full flex items-center justify-center gap-2 rounded-xl bg-primary-700 px-6 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-primary-800 active:scale-[0.99]">
                            <x-icon name="check" class="size-4" />
                            Pay ৳{{ number_format($payment->amount) }} (Simulate Success)
                        </button>
                    </form>

                    <div class="mt-3 grid grid-cols-2 gap-3">
                        {{-- Fail form --}}
                        <form method="POST" action="{{ route('payments.sslcommerz.fail') }}">
                            @csrf
                            <input type="hidden" name="tran_id" value="{{ $payment->transaction_id }}">
                            <input type="hidden" name="status" value="FAILED">
                            <button type="submit" class="w-full rounded-xl border border-neutral-300 bg-white px-4 py-2.5 text-xs font-semibold text-error-700 transition hover:bg-neutral-50">
                                Simulate Failure
                            </button>
                        </form>

                        {{-- Cancel form --}}
                        <form method="POST" action="{{ route('payments.sslcommerz.cancel') }}">
                            @csrf
                            <input type="hidden" name="tran_id" value="{{ $payment->transaction_id }}">
                            <button type="submit" class="w-full rounded-xl border border-neutral-300 bg-white px-4 py-2.5 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
                                Cancel Payment
                            </button>
                        </form>
                    </div>
                </div>

            </div>

            {{-- Right column: Order summary --}}
            <div class="space-y-4">
                <div class="rounded-2xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-500">Order Summary</h3>

                    <div class="mt-4 border-b border-neutral-100 pb-4">
                        <p class="text-xs text-neutral-500">Merchant</p>
                        <p class="text-sm font-bold text-neutral-900">BitMart Bangladesh</p>
                        <p class="mt-2 text-xs text-neutral-500">Invoice Number</p>
                        <p class="text-sm font-mono font-semibold text-neutral-800">{{ $order->number }}</p>
                        <p class="mt-2 text-xs text-neutral-500">Customer</p>
                        <p class="text-xs font-semibold text-neutral-800">{{ $order->customer_name }} · {{ $order->customer_phone }}</p>
                    </div>

                    <div class="mt-4 flex items-center justify-between">
                        <span class="text-sm font-semibold text-neutral-600">Total Payable</span>
                        <span class="text-xl font-extrabold text-neutral-900">৳{{ number_format($payment->amount) }}</span>
                    </div>

                    <div class="mt-4 rounded-lg bg-neutral-50 p-3 text-[11px] text-neutral-500 flex items-center gap-2">
                        <x-icon name="shield-check" class="size-4 shrink-0 text-primary-700" />
                        <span>Protected by SSLCommerz PCI-DSS Level 1 Security</span>
                    </div>
                </div>
            </div>

        </div>

    </main>

    {{-- Footer --}}
    <footer class="border-t border-neutral-200 bg-white py-4 text-center text-xs text-neutral-500">
        <p>© {{ date('Y') }} SSLCommerz Sandbox Gateway. Integrated with BitMart.</p>
    </footer>

</body>
</html>
