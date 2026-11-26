@props(['active' => 'sales'])

<nav class="mb-5 flex flex-wrap gap-2 border-b border-neutral-200 pb-3" aria-label="Reports navigation">
    <a href="{{ route('admin.reports.index') }}" @class([
        'inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition',
        'bg-primary-700 text-white' => $active === 'sales',
        'bg-white text-neutral-600 border border-neutral-200 hover:bg-neutral-50 hover:text-neutral-900' => $active !== 'sales',
    ])>
        <x-icon name="banknote" class="size-4" />
        Sales & Revenue
    </a>
    <a href="{{ route('admin.reports.profit_loss') }}" @class([
        'inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition',
        'bg-primary-700 text-white' => $active === 'profit_loss',
        'bg-white text-neutral-600 border border-neutral-200 hover:bg-neutral-50 hover:text-neutral-900' => $active !== 'profit_loss',
    ])>
        <x-icon name="trending-up" class="size-4" />
        Profit / Loss
    </a>
    <a href="{{ route('admin.reports.dead_stock') }}" @class([
        'inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition',
        'bg-primary-700 text-white' => $active === 'dead_stock',
        'bg-white text-neutral-600 border border-neutral-200 hover:bg-neutral-50 hover:text-neutral-900' => $active !== 'dead_stock',
    ])>
        <x-icon name="circle-alert" class="size-4" />
        Dead Stock (6 Months)
    </a>
    <a href="{{ route('admin.reports.top_spenders') }}" @class([
        'inline-flex items-center gap-1.5 rounded-lg px-3.5 py-2 text-xs font-semibold transition',
        'bg-primary-700 text-white' => $active === 'top_spenders',
        'bg-white text-neutral-600 border border-neutral-200 hover:bg-neutral-50 hover:text-neutral-900' => $active !== 'top_spenders',
    ])>
        <x-icon name="user" class="size-4" />
        Top Spenders
    </a>
</nav>
