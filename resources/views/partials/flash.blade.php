@if (session('status'))
    <div class="border-b border-primary-200 bg-primary-50">
        <div class="mx-auto flex w-full max-w-[1320px] items-start gap-2.5 px-4 py-3 text-sm font-medium text-primary-800 md:px-6 lg:px-8">
            <x-icon name="circle-check" class="mt-0.5 size-4 shrink-0" />
            <span>{{ session('status') }}</span>
        </div>
    </div>
@endif
