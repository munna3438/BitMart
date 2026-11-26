@props([
    'action' => route('admin.reports.index'),
    'filters' => [],
    'branches' => collect(),
    'categories' => collect(),
    'showCategory' => false,
    'showBranch' => true,
    'showDates' => true,
])

<form method="GET" action="{{ $action }}" class="mb-5 grid gap-3 rounded-xl border border-neutral-200 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4 items-end">
    @if ($showDates)
        <div>
            <label for="start_date" class="block text-xs font-semibold text-neutral-600">Start date</label>
            <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] ?? '' }}" class="mt-1 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
        </div>
        <div>
            <label for="end_date" class="block text-xs font-semibold text-neutral-600">End date</label>
            <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] ?? '' }}" class="mt-1 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
        </div>
    @endif

    @if ($showBranch && $branches->isNotEmpty())
        <div>
            <label for="branch_id" class="block text-xs font-semibold text-neutral-600">Branch</label>
            <select id="branch_id" name="branch_id" class="mt-1 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
                <option value="">All Branches</option>
                @foreach ($branches as $branch)
                    <option value="{{ $branch->id }}" @selected((int) ($filters['branch_id'] ?? 0) === $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    @if ($showCategory && $categories->isNotEmpty())
        <div>
            <label for="category_id" class="block text-xs font-semibold text-neutral-600">Category</label>
            <select id="category_id" name="category_id" class="mt-1 h-10 w-full rounded-md border border-neutral-300 bg-white px-3 text-sm">
                <option value="">All Categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((int) ($filters['category_id'] ?? 0) === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="flex items-center gap-2">
        <button type="submit" class="inline-flex h-10 items-center justify-center rounded-lg bg-primary-700 px-4 text-sm font-semibold text-white transition hover:bg-primary-800">
            Filter
        </button>
        @if (array_filter($filters))
            <a href="{{ $action }}" class="text-xs font-semibold text-neutral-500 hover:text-neutral-800">Clear</a>
        @endif
    </div>
</form>
