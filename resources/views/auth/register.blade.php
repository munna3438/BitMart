<x-layouts.app title="Create account — BitMart" description="Create a BitMart account to save addresses, track orders and check out faster.">

    <div class="mx-auto grid w-full max-w-[1100px] gap-10 px-4 py-10 md:px-6 lg:grid-cols-2 lg:items-center lg:px-8 lg:py-16">

        <div class="hidden lg:block">
            <p class="mb-3 inline-flex items-center gap-2 rounded-full border border-primary-200 bg-primary-50 px-3 py-1 text-xs font-semibold text-primary-800">
                <x-icon name="sparkles" class="size-3.5" />
                Optional account
            </p>
            <h2 class="max-w-md text-3xl font-extrabold leading-tight tracking-tight text-neutral-900">
                A better way to shop across Bangladesh.
            </h2>
            <p class="mt-4 max-w-md text-sm leading-relaxed text-neutral-600">
                Checkout as a guest any time — or create an account to keep your cart, addresses and order history together.
            </p>
            <div class="mt-8 rounded-xl border border-neutral-200 bg-white p-5">
                <p class="text-sm font-semibold text-neutral-900">What you get</p>
                <ul class="mt-3 space-y-2.5 text-sm text-neutral-600">
                    @foreach (['Saved delivery addresses', 'Faster checkout every time', 'Order updates in one place'] as $benefit)
                        <li class="flex items-start gap-2.5">
                            <x-icon name="circle-check" class="mt-0.5 size-4 shrink-0 text-primary-700" />
                            {{ $benefit }}
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <div class="mx-auto w-full max-w-md rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Create account</h1>
            <p class="mt-1.5 text-sm text-neutral-500">It only takes a minute.</p>

            <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
                @csrf

                <x-form-field label="Full name" name="name" placeholder="Arif Hossain" autocomplete="name" required />
                <x-form-field label="Email address" name="email" type="email" placeholder="you@example.com" autocomplete="email" required />
                <x-form-field label="Phone number" name="phone" type="tel" placeholder="01XXXXXXXXX" autocomplete="tel" hint="Optional — helps with delivery updates." />
                <x-form-field label="Password" name="password" type="password" placeholder="At least 8 characters" autocomplete="new-password" required />
                <x-form-field label="Confirm password" name="password_confirmation" type="password" placeholder="Repeat your password" autocomplete="new-password" required />

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary-700 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-800 active:scale-[0.99]">
                    Create account
                    <x-icon name="arrow-right" class="size-4" />
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-neutral-500">
                Already have an account?
                <a href="{{ route('login') }}" class="font-semibold text-primary-700 transition hover:text-primary-800">Sign in</a>
            </p>
        </div>
    </div>

</x-layouts.app>
