{{-- Floating launcher --}}
<button
    type="button"
    data-ai-trigger
    class="fixed bottom-20 right-4 z-50 flex items-center gap-2 rounded-full bg-ai-600 py-3 pl-3.5 pr-4 text-sm font-semibold text-white shadow-md transition hover:bg-ai-700 active:scale-95 md:bottom-6 lg:right-6"
    aria-label="Ask BitMart AI"
>
    <x-icon name="sparkles" class="size-4.5" />
    <span>Ask BitMart AI</span>
</button>

{{-- Minimized bubble --}}
<button
    type="button"
    data-ai-minimized
    class="fixed bottom-20 right-4 z-50 hidden items-center gap-2.5 rounded-full border border-ai-200 bg-white py-2.5 pl-3 pr-4 shadow-lg transition hover:bg-ai-50 active:scale-95 md:bottom-6 lg:right-6"
    aria-label="Restore BitMart AI"
>
    <span class="flex size-7 items-center justify-center rounded-full bg-ai-100 text-ai-600">
        <x-icon name="sparkles" class="size-4" />
    </span>
    <span class="text-xs font-semibold text-neutral-800">BitMart AI</span>
    <span class="size-2 rounded-full bg-emerald-500 animate-pulse" title="Active"></span>
</button>

<div data-ai-sheet class="pointer-events-none fixed inset-0 z-[60] hidden">
    <div data-ai-backdrop class="absolute inset-0 bg-neutral-950/40 opacity-0 transition-opacity duration-200"></div>

    <div
        data-ai-window
        data-mode="compact"
        class="pointer-events-auto absolute inset-x-0 bottom-0 mx-auto flex max-h-[85vh] flex-col rounded-t-2xl bg-white shadow-xl transition-all duration-300 ease-in-out sm:max-w-xl lg:inset-x-auto lg:right-6 lg:bottom-6 lg:w-[420px] lg:h-[620px] lg:rounded-2xl"
    >
        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-neutral-100 px-4 py-3">
            <div class="flex items-center gap-2.5">
                <span class="flex size-9 items-center justify-center rounded-full bg-ai-50 text-ai-600">
                    <x-icon name="sparkles" class="size-5" />
                </span>
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-sm font-semibold text-neutral-900">BitMart AI</p>
                        <span class="rounded-full bg-ai-100 px-1.5 py-0.5 text-[10px] font-bold text-ai-700">Copilot</span>
                    </div>
                    <p class="text-xs text-neutral-500">Autonomous shopping & order assistant</p>
                </div>
            </div>
            <div class="flex items-center gap-1 text-neutral-400">
                {{-- Minimize button --}}
                <button type="button" data-ai-minimize class="inline-flex size-8 items-center justify-center rounded-md text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-800" title="Minimize" aria-label="Minimize">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="size-3.5"><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </button>
                {{-- Expand / Restore button --}}
                <button type="button" data-ai-expand class="inline-flex size-8 items-center justify-center rounded-md text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-800" title="Expand view" aria-label="Expand or shrink">
                    <svg data-icon-expand viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4"><polyline points="15 3 21 3 21 9"/><polyline points="9 21 3 21 3 15"/><line x1="21" y1="3" x2="14" y2="10"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                    <svg data-icon-shrink viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4 hidden"><polyline points="4 14 10 14 10 20"/><polyline points="20 10 14 10 14 4"/><line x1="14" y1="10" x2="21" y2="3"/><line x1="3" y1="21" x2="10" y2="14"/></svg>
                </button>
                {{-- Close button --}}
                <button type="button" data-ai-close class="inline-flex size-8 items-center justify-center rounded-md text-neutral-500 transition hover:bg-neutral-100 hover:text-neutral-800" title="Close" aria-label="Close BitMart AI">
                    <x-icon name="x" class="size-4.5" />
                </button>
            </div>
        </div>

        {{-- Active Product Context Banner --}}
        <div data-ai-product-banner class="hidden items-center justify-between border-b border-ai-100 bg-ai-50/80 px-3.5 py-2 transition animate-fade-in">
            <div class="flex items-center gap-2.5 min-w-0">
                <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-white text-ai-600 shadow-2xs border border-ai-100">
                    <x-icon name="shopping-bag" class="size-3.5" />
                </span>
                <div class="min-w-0">
                    <p class="truncate text-xs font-semibold text-neutral-900" data-ai-context-name>Product Name</p>
                    <p class="text-[11px] font-bold text-ai-700" data-ai-context-price>৳0</p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" data-ai-order-active class="inline-flex items-center gap-1 rounded-md bg-ai-600 px-2.5 py-1 text-[11px] font-semibold text-white shadow-2xs transition hover:bg-ai-700 active:scale-95">
                    Order this
                </button>
                <button type="button" data-ai-context-clear class="rounded-md p-1 text-neutral-400 hover:bg-ai-100 hover:text-neutral-600" title="Clear product context">
                    <x-icon name="x" class="size-3.5" />
                </button>
            </div>
        </div>

        {{-- Messages stream --}}
        <div data-ai-messages class="flex-1 space-y-3 overflow-y-auto px-4 py-4">
            <div class="max-w-[85%] rounded-2xl rounded-bl-md bg-neutral-100 px-3.5 py-2.5 text-sm leading-relaxed text-neutral-700">
                Hi! I'm BitMart AI. Tell me what you're looking for, or say <strong class="font-semibold text-neutral-900">"Order this"</strong> on any product page.
            </div>
        </div>

        {{-- Suggestions --}}
        <div class="px-4">
            <div class="flex flex-wrap gap-2 pb-3" data-ai-suggestions>
                @foreach([
                    'Find something under ৳1,500',
                    'Help me choose a gift',
                    'Find an outfit for a casual event',
                    'Track my order',
                ] as $chip)
                    <button type="button" data-ai-prompt="{{ $chip }}" class="rounded-full border border-ai-200 bg-ai-50 px-3 py-1.5 text-xs font-medium text-ai-700 transition hover:bg-ai-100">
                        {{ $chip }}
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Input and Action Bar --}}
        <div class="border-t border-neutral-100 p-3">
            <div class="flex items-center gap-2">
                <input
                    type="text"
                    data-ai-input
                    autocomplete="off"
                    placeholder="Ask BitMart AI, or say 'Order this'…"
                    class="h-11 flex-1 rounded-full border border-neutral-300 bg-neutral-100/60 px-4 text-sm text-neutral-800 placeholder:text-neutral-400 focus:border-ai-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-ai-500/30"
                >
                {{-- Speech-to-Text Microphone button --}}
                <button
                    type="button"
                    data-ai-mic
                    class="relative inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-neutral-200 bg-white text-neutral-600 transition hover:border-ai-300 hover:bg-ai-50 hover:text-ai-600 active:scale-95"
                    aria-label="Voice input"
                    title="Speak in Bangla or English"
                >
                    <svg data-mic-icon viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4.5"><path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="22"/></svg>
                    <span data-mic-pulse class="absolute -top-0.5 -right-0.5 hidden size-3 rounded-full bg-error-500 animate-ping"></span>
                </button>
                {{-- Send button --}}
                <button
                    type="button"
                    data-ai-send
                    class="inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-ai-600 text-white transition hover:bg-ai-700 active:scale-95"
                    aria-label="Send message"
                >
                    <x-icon name="arrow-right" class="size-5" />
                </button>
            </div>
        </div>
    </div>
</div>