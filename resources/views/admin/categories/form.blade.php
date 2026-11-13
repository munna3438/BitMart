@php($isEdit = $category->exists)

<x-layouts.admin :heading="$isEdit ? 'Edit category' : 'New category'">
    <x-slot:actions>
        <a href="{{ route('admin.categories.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="chevron-left" class="size-4" />
            Categories
        </a>
    </x-slot:actions>

    <form method="POST" action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="space-y-5">
        @csrf
        @if ($isEdit)
            @method('PATCH')
        @endif

        <section class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form-field label="Name" name="name" :value="$category->name" required />
                <x-form-field label="URL slug" name="slug" :value="$category->slug" hint="Leave blank to generate from the name." />
                <div>
                    <label for="parent_id" class="block text-sm font-semibold text-neutral-900">Parent category</label>
                    <select id="parent_id" name="parent_id" class="mt-2 h-11 w-full rounded-md border border-neutral-300 bg-white px-3.5 text-sm">
                        <option value="">Top level</option>
                        @foreach ($categories as $option)
                            <option value="{{ $option->id }}" @selected((int) old('parent_id', $category->parent_id) === $option->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                </div>
                <x-form-field label="Icon name" name="icon" :value="$category->icon" hint="Lucide icon, e.g. shirt." />
                <x-form-field label="Sort order" name="sort_order" type="number" :value="$category->sort_order" inputmode="numeric" />
                <x-form-field label="Image path" name="image" :value="$category->image" hint="Optional path for category imagery." />
            </div>

            <label class="mt-4 flex cursor-pointer items-center gap-2 text-sm text-neutral-700">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $category->is_active)) class="size-4 rounded border-neutral-300 accent-primary-700">
                Show in storefront navigation
            </label>
        </section>

        <button type="submit" class="inline-flex h-10 items-center rounded-lg bg-primary-700 px-5 text-sm font-semibold text-white transition hover:bg-primary-800">
            {{ $isEdit ? 'Save category' : 'Create category' }}
        </button>
    </form>

</x-layouts.admin>
