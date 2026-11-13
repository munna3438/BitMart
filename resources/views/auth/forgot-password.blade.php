<x-layouts.app title="Reset password — BitMart" description="Reset the password for your BitMart account.">

    <div class="mx-auto w-full max-w-md px-4 py-10 md:px-6 lg:py-16">
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Forgot password?</h1>
            <p class="mt-1.5 text-sm text-neutral-500">
                Enter your account email and we will send you a reset link.
            </p>

            <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
                @csrf

                <x-form-field label="Email address" name="email" type="email" placeholder="you@example.com" autocomplete="email" required />

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary-700 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-800 active:scale-[0.99]">
                    Email reset link
                    <x-icon name="arrow-right" class="size-4" />
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-neutral-500">
                Remembered it?
                <a href="{{ route('login') }}" class="font-semibold text-primary-700 transition hover:text-primary-800">Back to sign in</a>
            </p>
        </div>
    </div>

</x-layouts.app>
