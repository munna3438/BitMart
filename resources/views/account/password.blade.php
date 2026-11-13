<x-layouts.app title="Password — BitMart" description="Change the password for your BitMart account.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'My account', 'href' => route('account.index')],
            ['label' => 'Password'],
        ]" />

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">

            <aside>
                @include('partials.account-nav')
            </aside>

            <div class="max-w-2xl">
                <div class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <h1 class="text-xl font-extrabold tracking-tight text-neutral-900">Change password</h1>
                    <p class="mt-1.5 text-sm text-neutral-500">Use a strong password you do not use anywhere else.</p>

                    <form method="POST" action="{{ route('account.password.update') }}" class="mt-6 space-y-4">
                        @csrf
                        @method('PUT')

                        <x-form-field label="Current password" name="current_password" type="password" autocomplete="current-password" required />
                        <x-form-field label="New password" name="password" type="password" autocomplete="new-password" required />
                        <x-form-field label="Confirm new password" name="password_confirmation" type="password" autocomplete="new-password" required />

                        <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
                            <x-icon name="lock" class="size-4" />
                            Update password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

</x-layouts.app>
