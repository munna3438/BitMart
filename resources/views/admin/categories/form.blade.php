@php($isEdit = $category->exists)

<x-layouts.admin :heading="$isEdit ? 'Edit category' : 'New category'">
    <x-slot:actions>
        <a href="{{ route('admin.categories.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">
            <x-icon name="chevron-left" class="size-4" />
            Categories
        </a>
    </x-slot:actions>

    <form method="POST" action="{{ $isEdit ? route('admin.categories.update', $category) : route('admin.categories.store') }}" enctype="multipart/form-data" class="space-y-5">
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
                <x-form-field label="Icon name" name="icon" :value="$category->icon" hint="Fallback Lucide icon, e.g. shirt." />
                <x-form-field label="Sort order" name="sort_order" type="number" :value="$category->sort_order" inputmode="numeric" />

                <div class="sm:col-span-2">
                    <label for="category_image_file" class="block text-sm font-semibold text-neutral-900">Category image</label>
                    <div class="mt-2 flex flex-wrap items-center gap-4 rounded-lg border border-neutral-200 bg-neutral-50/70 p-4">
                        <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-neutral-200 bg-white text-neutral-400">
                            @if ($category->image)
                                <img src="{{ asset($category->image) }}" alt="{{ $category->name }}" class="h-full w-full object-cover" data-cat-preview-img>
                                <x-icon :name="$category->icon ?? 'grid'" class="hidden size-7" data-cat-preview-icon />
                            @else
                                <img src="" alt="" class="hidden h-full w-full object-cover" data-cat-preview-img>
                                <x-icon :name="$category->icon ?? 'grid'" class="size-7" data-cat-preview-icon />
                            @endif
                        </div>
                        <div class="min-w-0 flex-1 space-y-2">
                            <input
                                id="category_image_file"
                                name="image_file"
                                type="file"
                                accept="image/jpeg,image/png,image/webp,image/avif"
                                data-cat-image-input
                                class="block w-full text-xs text-neutral-600 file:mr-3 file:cursor-pointer file:rounded-md file:border file:border-neutral-300 file:bg-white file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-neutral-700 hover:file:bg-neutral-50"
                            >
                            <p class="text-xs text-neutral-500">Shown on the homepage category strip and categories page. JPG, PNG, WebP up to 4 MB.</p>
                            @if ($category->image)
                                <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-medium text-error-700">
                                    <input type="checkbox" name="remove_image" value="1" class="size-3.5 rounded border-neutral-300 accent-error-700">
                                    Remove current image
                                </label>
                            @endif
                            @error('image_file')
                                <p class="text-xs font-medium text-error-700">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>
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

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.querySelector('[data-cat-image-input]');
            const img = document.querySelector('[data-cat-preview-img]');
            const icon = document.querySelector('[data-cat-preview-icon]');

            input?.addEventListener('change', () => {
                const file = input.files?.[0];
                if (!file || !img) return;
                img.src = URL.createObjectURL(file);
                img.classList.remove('hidden');
                icon?.classList.add('hidden');
            });
        });
    </script>

</x-layouts.admin>
