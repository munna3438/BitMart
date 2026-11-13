<x-layouts.admin heading="Reviews" description="Moderate customer reviews before they appear on product pages.">
    <x-slot:actions>
        <span class="inline-flex items-center rounded-full bg-warning-50 px-2.5 py-1 text-xs font-semibold text-warning-700">{{ $pendingCount }} pending</span>
    </x-slot:actions>

    <nav class="mb-5 flex flex-wrap gap-1.5" aria-label="Review status">
        <a href="{{ route('admin.reviews.index') }}" @class([
            'inline-flex h-8 items-center rounded-full px-3 text-xs font-semibold transition',
            'bg-neutral-900 text-white' => $status === null,
            'bg-white text-neutral-600 ring-1 ring-neutral-200 hover:bg-neutral-50' => $status !== null,
        ])>All</a>
        @foreach ($statuses as $option)
            <a href="{{ route('admin.reviews.index', ['status' => $option->value]) }}" @class([
                'inline-flex h-8 items-center rounded-full px-3 text-xs font-semibold transition',
                'bg-neutral-900 text-white' => $status === $option,
                'bg-white text-neutral-600 ring-1 ring-neutral-200 hover:bg-neutral-50' => $status !== $option,
            ])>{{ $option->label() }}</a>
        @endforeach
    </nav>

    @if ($reviews->isEmpty())
        <section class="rounded-xl border border-dashed border-neutral-300 bg-white p-10 text-center">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-primary-50 text-primary-700">
                <x-icon name="message-square" class="size-6" />
            </span>
            <h2 class="mt-3 text-base font-bold text-neutral-900">No reviews here</h2>
            <p class="mt-1 text-sm text-neutral-500">Reviews appear after verified customers submit them.</p>
        </section>
    @else
        <div class="space-y-3">
            @foreach ($reviews as $review)
                <article class="rounded-xl border border-neutral-200 bg-white p-5 shadow-xs">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('admin.products.edit', $review->product) }}" class="text-sm font-bold text-neutral-900 hover:text-primary-700">{{ $review->product?->name }}</a>
                                <span @class([
                                    'inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-semibold',
                                    'bg-warning-50 text-warning-700' => $review->status === \App\Enums\ReviewStatus::Pending,
                                    'bg-success-50 text-success-700' => $review->status === \App\Enums\ReviewStatus::Approved,
                                    'bg-error-50 text-error-700' => $review->status === \App\Enums\ReviewStatus::Rejected,
                                ])>{{ $review->status->label() }}</span>
                                @if ($review->isVerified())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-primary-50 px-2 py-0.5 text-[11px] font-semibold text-primary-800">
                                        <x-icon name="shield-check" class="size-3" />
                                        Verified purchase
                                    </span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-xs text-neutral-500">
                                {{ $review->user?->name }} · {{ $review->created_at?->format('j M Y, g:i A') }}
                                @if ($review->order) · {{ $review->order->number }} @endif
                            </p>
                        </div>
                        <div class="flex items-center gap-0.5 text-warning-600" aria-label="{{ $review->rating }} out of 5">
                            @for ($i = 1; $i <= 5; $i++)
                                <x-icon name="star" :filled="$i <= $review->rating" class="size-4" />
                            @endfor
                        </div>
                    </div>

                    @if ($review->title)
                        <h3 class="mt-3 text-sm font-semibold text-neutral-900">{{ $review->title }}</h3>
                    @endif
                    <p class="mt-1.5 text-sm leading-relaxed text-neutral-600">{{ $review->body }}</p>

                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-neutral-100 pt-3">
                        @if ($review->status !== \App\Enums\ReviewStatus::Approved)
                            <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex h-8 items-center gap-1.5 rounded-md bg-primary-700 px-3 text-xs font-semibold text-white transition hover:bg-primary-800">
                                    <x-icon name="check" class="size-3.5" />
                                    Approve
                                </button>
                            </form>
                        @endif
                        @if ($review->status !== \App\Enums\ReviewStatus::Rejected)
                            <form method="POST" action="{{ route('admin.reviews.reject', $review) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="inline-flex h-8 items-center rounded-md border border-neutral-300 bg-white px-3 text-xs font-semibold text-neutral-700 transition hover:bg-neutral-50">Reject</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="ml-auto" onsubmit="return confirm('Delete this review permanently?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs font-semibold text-error-700 hover:text-error-800">Delete</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="mt-5">{{ $reviews->links() }}</div>

</x-layouts.admin>
