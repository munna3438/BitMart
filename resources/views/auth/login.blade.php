<x-layouts.app title="Sign in — BitMart" description="Sign in to your BitMart account to track orders, save addresses and check out faster.">

    <div class="mx-auto grid w-full max-w-[1100px] gap-10 px-4 py-10 md:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-16">

        <div class="hidden lg:block">
            <p class="mb-3 inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-800">
                <x-icon name="shield-check" class="size-3.5" />
                Secure account
            </p>
            <h2 class="max-w-md text-3xl font-extrabold leading-tight tracking-tight text-neutral-900">
                Shop faster with your BitMart account.
            </h2>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-neutral-600">
                Save delivery addresses, keep your cart across devices and follow every order from one place.
            </p>
            <div class="mt-8 space-y-3">
                @foreach ([
                    ['truck', 'Fast checkout', 'Your saved addresses are ready when you are.'],
                    ['rotate-ccw', 'Easy returns', '7-day returns on eligible items.'],
                    ['banknote', 'Cash on delivery', 'Pay when your order arrives.'],
                ] as [$icon, $title, $text])
                    <div class="flex items-start gap-3">
                        <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-primary-50 text-primary-700">
                            <x-icon :name="$icon" class="size-4.5" />
                        </span>
                        <div>
                            <p class="text-sm font-semibold text-neutral-900">{{ $title }}</p>
                            <p class="mt-0.5 text-xs text-neutral-500">{{ $text }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="mx-auto w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Sign in</h1>
            <p class="mt-1.5 text-sm text-neutral-500">Welcome back to BitMart.</p>

            <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
                @csrf

                <x-form-field label="Email address" name="email" type="email" placeholder="you@example.com" autocomplete="email" required />
                <x-form-field label="Password" name="password" type="password" placeholder="Your password" autocomplete="current-password" required />

                <div class="flex items-center justify-between gap-4">
                    <label class="flex cursor-pointer items-center gap-2 text-sm text-neutral-600">
                        <input type="checkbox" name="remember" value="1" class="size-4 rounded accent-primary-700">
                        Remember me
                    </label>
                    <a href="{{ route('password.request') }}" class="text-sm font-semibold text-primary-700 transition hover:text-primary-800">Forgot password?</a>
                </div>

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary-700 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-800 active:scale-[0.99]">
                    Sign in
                    <x-icon name="arrow-right" class="size-4" />
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-neutral-500">
                New to BitMart?
                <a href="{{ route('register') }}" class="font-semibold text-primary-700 transition hover:text-primary-800">Create an account</a>
            </p>
        </div>
    </div>

</x-layouts.app>
