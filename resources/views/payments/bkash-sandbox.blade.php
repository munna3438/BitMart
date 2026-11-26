<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>bKash Tokenized Payment — BitMart</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="bg-[#F4F4F6] font-sans text-neutral-800 antialiased min-h-screen flex flex-col justify-between">

    {{-- Main wrapper --}}
    <div class="flex-1 flex flex-col items-center justify-center p-4 sm:p-6">

        {{-- bKash checkout card modal --}}
        <div class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-xl border border-neutral-200">
            
            {{-- bKash Pink Header --}}
            <div class="bg-[#D12053] px-6 py-5 text-white flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-lg bg-white text-[#D12053] font-black text-lg shadow-xs">
                        b
                    </span>
                    <div>
                        <h1 class="text-lg font-bold leading-none">bKash Payment</h1>
                        <p class="mt-1 text-xs text-pink-100">Tokenized Checkout Sandbox</p>
                    </div>
                </div>
                <div class="text-right">
                    <span class="rounded bg-white/20 px-2 py-0.5 text-[10px] font-bold tracking-wider uppercase">Sandbox</span>
                </div>
            </div>

            {{-- Merchant and Order Details Header --}}
            <div class="border-b border-neutral-100 bg-pink-50/40 px-6 py-3.5 flex items-center justify-between text-xs">
                <div>
                    <span class="text-neutral-500">Merchant:</span>
                    <strong class="text-neutral-900 ml-1">BitMart Store</strong>
                </div>
                <div>
                    <span class="text-neutral-500">Invoice:</span>
                    <strong class="text-neutral-900 font-mono ml-1">{{ $order->number }}</strong>
                </div>
            </div>

            {{-- Amount display --}}
            <div class="px-6 py-4 bg-white text-center border-b border-neutral-100">
                <span class="text-xs uppercase font-bold tracking-wider text-neutral-500">Amount to Pay</span>
                <div class="mt-1 text-3xl font-extrabold text-[#D12053]">
                    ৳{{ number_format($payment->amount) }}
                </div>
            </div>

            {{-- Interactive simulation steps --}}
            <div class="p-6 space-y-5" x-data="{ step: 1, phone: '{{ $order->customer_phone }}', otp: '123456', pin: '12345' }">
                
                {{-- STEP 1: Phone number --}}
                <div x-show="step === 1" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600">Your bKash Account Number</label>
                        <div class="mt-1.5 flex items-center rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 shadow-2xs focus-within:border-[#D12053] focus-within:ring-2 focus-within:ring-[#D12053]/20">
                            <span class="text-xs font-bold text-neutral-400 mr-2">+88</span>
                            <input type="tel" x-model="phone" class="w-full text-sm font-semibold text-neutral-900 focus:outline-none" placeholder="01XXXXXXXXX">
                        </div>
                        <p class="mt-1 text-[11px] text-neutral-500">By clicking Confirm, you agree to the bKash terms & conditions.</p>
                    </div>

                    <button type="button" @click="step = 2" class="w-full rounded-xl bg-[#D12053] py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#b01742] active:scale-[0.99]">
                        Next
                    </button>
                </div>

                {{-- STEP 2: OTP --}}
                <div x-show="step === 2" class="space-y-4" style="display: none;">
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600">Verification Code (OTP)</label>
                            <span class="text-[11px] font-semibold text-[#D12053]">Test OTP: 123456</span>
                        </div>
                        <div class="mt-1.5 flex items-center rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 shadow-2xs focus-within:border-[#D12053] focus-within:ring-2 focus-within:ring-[#D12053]/20">
                            <input type="text" x-model="otp" maxlength="6" class="w-full text-center tracking-widest text-base font-bold font-mono text-neutral-900 focus:outline-none" placeholder="123456">
                        </div>
                        <p class="mt-1 text-[11px] text-neutral-500 text-center">A verification code has been sent to <span x-text="phone"></span></p>
                    </div>

                    <div class="flex gap-2">
                        <button type="button" @click="step = 1" class="w-1/3 rounded-xl border border-neutral-300 bg-white py-3 text-xs font-bold text-neutral-700 hover:bg-neutral-50">
                            Back
                        </button>
                        <button type="button" @click="step = 3" class="w-2/3 rounded-xl bg-[#D12053] py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#b01742] active:scale-[0.99]">
                            Confirm OTP
                        </button>
                    </div>
                </div>

                {{-- STEP 3: PIN --}}
                <div x-show="step === 3" class="space-y-4" style="display: none;">
                    <div>
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-600">Enter bKash PIN</label>
                            <span class="text-[11px] font-semibold text-[#D12053]">Test PIN: 12345</span>
                        </div>
                        <div class="mt-1.5 flex items-center rounded-lg border border-neutral-300 bg-white px-3.5 py-2.5 shadow-2xs focus-within:border-[#D12053] focus-within:ring-2 focus-within:ring-[#D12053]/20">
                            <input type="password" x-model="pin" maxlength="5" class="w-full text-center tracking-widest text-lg font-bold font-mono text-neutral-900 focus:outline-none" placeholder="•••••">
                        </div>
                        <p class="mt-1 text-[11px] text-neutral-500 text-center">Never share your bKash PIN with anyone.</p>
                    </div>

                    {{-- Form submission to execute / callback --}}
                    <form method="POST" action="{{ route('payments.bkash.callback') }}">
                        @csrf
                        <input type="hidden" name="tran_id" value="{{ $payment->transaction_id }}">
                        <input type="hidden" name="paymentID" value="{{ $payment->gateway_transaction_id ?: 'BKASH-'.$payment->transaction_id }}">
                        <input type="hidden" name="status" value="success">
                        <input type="hidden" name="amount" value="{{ number_format($payment->amount, 2, '.', '') }}">
                        <input type="hidden" name="customer_phone" :value="phone">

                        <button type="submit" class="w-full rounded-xl bg-[#D12053] py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#b01742] active:scale-[0.99]">
                            Confirm Payment (৳{{ number_format($payment->amount) }})
                        </button>
                    </form>
                </div>

                {{-- Bottom Alternative Actions --}}
                <div class="border-t border-neutral-100 pt-4 flex items-center justify-between text-xs">
                    {{-- Cancel action --}}
                    <form method="POST" action="{{ route('payments.bkash.callback') }}">
                        @csrf
                        <input type="hidden" name="tran_id" value="{{ $payment->transaction_id }}">
                        <input type="hidden" name="paymentID" value="{{ $payment->gateway_transaction_id ?: 'BKASH-'.$payment->transaction_id }}">
                        <input type="hidden" name="status" value="cancel">
                        <button type="submit" class="text-neutral-500 hover:text-neutral-900 font-semibold transition">
                            Cancel
                        </button>
                    </form>

                    {{-- Fail action --}}
                    <form method="POST" action="{{ route('payments.bkash.callback') }}">
                        @csrf
                        <input type="hidden" name="tran_id" value="{{ $payment->transaction_id }}">
                        <input type="hidden" name="paymentID" value="{{ $payment->gateway_transaction_id ?: 'BKASH-'.$payment->transaction_id }}">
                        <input type="hidden" name="status" value="failure">
                        <button type="submit" class="text-error-600 hover:text-error-800 font-semibold transition">
                            Simulate Failure
                        </button>
                    </form>
                </div>

            </div>

            {{-- Footer helpline --}}
            <div class="bg-neutral-50 px-6 py-3 text-center border-t border-neutral-100 text-[11px] text-neutral-500">
                <span>Dial 16247 for bKash Support · BitMart Secure Gateway</span>
            </div>

        </div>

    </div>

</body>
</html>
