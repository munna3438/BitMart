<x-layouts.admin heading="Brands" description="Manage the brands shown across the catalog.">
    <x-slot:actions>
        <a href="{{ route('admin.brands.create') }}" class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-primary-700 px-3.5 text-xs font-semibold text-white transition hover:bg-primary-800">
            <x-icon name="plus" class="size-4" />
            New brand
        </a>
    </x-slot:actions>

    <section class="overflow-hidden rounded-xl border border-neutral-200 bg-white shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[520px] text-left text-sm">
                <thead class="border-b border-neutral-200 bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500">
                    <tr>
                        <th class="px-4 py-3 font-semibold">Brand</th>
                        <th class="px-4 py-3 font-semibold">Slug</th>
                        <th class="px-4 py-3 font-semibold">Products</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100">
                    @forelse ($brands as $brand)
                        <tr class="transition hover:bg-neutral-50">
                            <td class="px-4 py-3 font-semibold text-neutral-900">{{ $brand->name }}</td>
                            <td class="px-4 py-3 text-neutral-600">{{ $brand->slug }}</td>
                            <td class="px-4 py-3 tabular-nums text-neutral-600">{{ $brand->products_count }}</td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.brands.edit', $brand) }}" class="text-xs font-semibold text-primary-700 hover:text-primary-800">Edit</a>
                                    <form method="POST" action="{{ route('admin.brands.destroy', $brand) }}" onsubmit="return confirm('Delete this brand?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-semibold text-error-700 hover:text-error-800">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-4 py-10 text-center text-sm text-neutral-500">No brands yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div class="mt-5">{{ $brands->links() }}</div>

</x-layouts.admin>
