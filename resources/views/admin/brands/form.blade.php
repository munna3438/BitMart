@php($isEdit = $brand->exists)

<x-layouts.admin :heading="$isEdit ? 'Edit brand' : 'New brand'">
    <x-slot:actions>
        <a href="{{ route('admin.brands.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="chevron-left" class="size-4" />
            Brands
        </a>
    </x-slot:actions>

    <form method="POST" action="{{ $isEdit ? route('admin.brands.update', $brand) : route('admin.brands.store') }}" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form-field label="Name" name="name" :value="$brand->name" required />
                <x-form-field label="URL slug" name="slug" :value="$brand->slug" hint="Leave blank to generate from the name." />
                <x-form-field label="Logo path" name="logo" :value="$brand->logo" span="sm:col-span-2" />
            </div>
        </section>

        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
            {{ $isEdit ? 'Save brand' : 'Create brand' }}
        </button>
    </form>

</x-layouts.admin>
