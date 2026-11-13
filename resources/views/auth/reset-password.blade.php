<x-layouts.app title="Choose a new password — BitMart" description="Choose a new password for your BitMart account.">

    <div class="mx-auto w-full max-w-md px-4 py-10 md:px-6 lg:py-16">
        <div class="rounded-2xl border border-neutral-200 bg-white p-6 shadow-sm sm:p-8">
            <h1 class="text-2xl font-extrabold tracking-tight text-neutral-900">Choose a new password</h1>
            <p class="mt-1.5 text-sm text-neutral-500">Make it something you have not used before.</p>

            <form method="POST" action="{{ route('password.store') }}" class="mt-6 space-y-4">
                @csrf
                <input type="hidden" name="token" value="{{ $request->route('token') }}">

                <x-form-field label="Email address" name="email" type="email" :value="$request->email" autocomplete="email" required />
                <x-form-field label="New password" name="password" type="password" autocomplete="new-password" required />
                <x-form-field label="Confirm password" name="password_confirmation" type="password" autocomplete="new-password" required />

                <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-primary-700 px-6 text-sm font-semibold text-white shadow-sm transition hover:bg-primary-800 active:scale-[0.99]">
                    Update password
                    <x-icon name="arrow-right" class="size-4" />
                </button>
            </form>
        </div>
    </div>

</x-layouts.app>
