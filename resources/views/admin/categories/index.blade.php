<x-layouts.admin heading="Categories" description="Organise the catalog and storefront navigation.">
    <x-slot:actions>
        <a href="{{ route('admin.categories.create') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary-700 px-3.5 text-xs font-semibold text-white transition hover:bg-primary-800">
            <x-icon name="plus" class="size-4" />
            New category
        </a>
    </x-slot:actions>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Name</th>
                        <th class="px-4 py-3 font-semibold">Parent</th>
                        <th class="px-4 py-3 font-semibold">Products</th>
                        <th class="px-4 py-3 font-semibold">Order</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($categories as $category)
                        <tr class="transition hover:bg-neutral-50">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-neutral-200 bg-neutral-50 text-neutral-500">
                                        @if ($category->image)
                                            <img src="{{ asset($category->image) }}" alt="{{ $category->name }}" class="h-full w-full object-cover">
                                        @else
                                            <x-icon :name="$category->icon ?? 'grid'" class="size-4.5" />
                                        @endif
                                    </span>
                                    <div class="min-w-0">
                                        <a href="{{ route('admin.categories.edit', $category) }}" class="font-semibold text-neutral-900 hover:text-primary-700">{{ $category->name }}</a>
                                        <p class="text-xs text-neutral-500">{{ $category->slug }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3 text-neutral-600">{{ $category->parent?->name ?? '—' }}</td>
                            <td class="px-4 py-3 tabular-nums text-neutral-600">{{ $category->products_count }}</td>
                            <td class="px-4 py-3 tabular-nums text-neutral-600">{{ $category->sort_order }}</td>
                            <td class="px-4 py-3">
                                <span @class([
                                    'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                    'bg-success-50 text-success-700' => $category->is_active,
                                    'bg-neutral-100 text-neutral-500' => ! $category->is_active,
                                ])>{{ $category->is_active ? 'Active' : 'Hidden' }}</span>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">Edit</a>
                                    <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-error-700 hover:text-error-800">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-sm text-neutral-500">No categories yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-5">{{ $categories->links() }}</div>

</x-layouts.admin>
