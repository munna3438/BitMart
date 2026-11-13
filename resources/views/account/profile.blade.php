<x-layouts.app title="Profile — BitMart" description="Update your BitMart profile details.">

    <div class="mx-auto w-full max-w-[1320px] px-4 py-6 md:px-6 lg:px-8 lg:py-10">

        <x-breadcrumb :items="[
            ['label' => 'Home', 'href' => route('home')],
            ['label' => 'My account', 'href' => route('account.index')],
            ['label' => 'Profile'],
        ]" />

        <div class="grid gap-6 lg:grid-cols-[240px_minmax(0,1fr)] lg:gap-8">

            <aside>
                @include('partials.account-nav')
            </aside>

            <div class="max-w-2xl">
                <div class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs sm:p-6">
                    <h1 class="text-xl font-extrabold tracking-tight text-neutral-900">Profile details</h1>
                    <p class="mt-1.5 text-sm text-neutral-500">Keep your contact details up to date for delivery updates.</p>

                    <form method="POST" action="{{ route('account.profile.update') }}" class="mt-6 grid gap-4 sm:grid-cols-2">
                        @csrf
                        @method('PATCH')

                        <x-form-field label="Full name" name="name" :value="$user->name" autocomplete="name" required span="sm:col-span-2" />
                        <x-form-field label="Email address" name="email" :value="$user->email" type="email" autocomplete="email" required />
                        <x-form-field label="Phone number" name="phone" :value="$user->phone" type="tel" placeholder="01XXXXXXXXX" autocomplete="tel" />

                        <div class="sm:col-span-2">
                            <button type="submit" class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
                                <x-icon name="check" class="size-4" />
                                Save changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

</x-layouts.app>
