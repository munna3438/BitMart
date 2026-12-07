import '../css/app.css';

const $ = (selector, scope = document) => scope.querySelector(selector);
const $$ = (selector, scope = document) => [...scope.querySelectorAll(selector)];

const state = {
    cart: 0,
    wishlist: 0,
    aiReady: false,
};

const csrfToken = () => $('meta[name="csrf-token"]')?.content || '';

async function api(url, { method = 'GET', body = null } = {}) {
    const response = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: body === null ? null : JSON.stringify(body),
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
        const message = data.message
            || Object.values(data.errors || {}).flat()[0]
            || 'Something went wrong. Please try again.';
        throw new Error(message);
    }

    return data;
}

/* ---------- Toasts ---------- */
function toast(message, icon = 'check') {
    const root = $('#toast-root');
    if (!root) return;
    const el = document.createElement('div');
    el.className = 'pointer-events-auto flex items-center gap-2.5 rounded-xl bg-neutral-900 px-4 py-3 text-sm font-medium text-white shadow-md animate-fade-in-up';
    el.innerHTML = `
        <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-primary-600 text-white">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" class="size-3.5"><path d="M20 6 9 17l-5-5"/></svg>
        </span>
        <span>${message}</span>`;
    root.appendChild(el);
    setTimeout(() => {
        el.style.opacity = '0';
        el.style.transition = 'opacity .2s';
        setTimeout(() => el.remove(), 220);
    }, 2200);
}

/* ---------- Counts ---------- */
function setCartCount(count) {
    state.cart = Number(count) || 0;

    const badge = $('[data-count="cart"]');
    if (!badge) return;

    badge.textContent = state.cart;
    badge.hidden = state.cart < 1;
    badge.classList.remove('animate-pop');
    void badge.offsetWidth;
    badge.classList.add('animate-pop');
}

function setWishlistCount(count) {
    state.wishlist = Number(count) || 0;

    const badge = $('[data-count="wishlist"]');
    if (!badge) return;

    badge.textContent = state.wishlist;
    badge.hidden = state.wishlist < 1;
    badge.classList.remove('animate-pop');
    void badge.offsetWidth;
    badge.classList.add('animate-pop');
}

/* ---------- Search & Natural Language ---------- */
const isNaturalLanguageQuery = (query) => {
    const text = (query || '').trim().toLowerCase();
    if (!text) return false;
    const patterns = [
        /\b(?:under|below|less than|up ?to|budget|max|within|above|over|more than)\s*৳?\s*\d+/i,
        /\b(?:gift|present)\b/i,
        /\b(?:for my|for him|for her|for brother|for sister|for friend)\b/i,
        /\b(?:outfit|casual event|party|wedding|office wear)\b/i,
        /\b(?:find me|show me|recommend|what to|suggest|help me|tell me|looking for)\b/i,
        /\b(?:cheap|cheaper|affordable)\b/i,
        /\?/,
    ];
    return patterns.some((p) => p.test(text));
};

const handleSearchSubmit = (e) => {
    const form = e.target;
    const input = $('input[type="search"]', form);
    const val = input?.value.trim() || '';
    if (isNaturalLanguageQuery(val)) {
        e.preventDefault();
        $('[data-search-panel]')?.classList.add('hidden');
        $('[data-mobile-search]')?.classList.add('hidden');
        openAI(val, null, { surface: 'search' });
    }
};

/* ---------- Search ---------- */
const bindSearch = () => {
    const wrapper = $('[data-search-wrap]');
    const input = $('[data-search-input]');
    const panel = $('[data-search-panel]');
    if (!wrapper || !input || !panel) return;

    const form = $('form', wrapper);
    form?.addEventListener('submit', handleSearchSubmit);

    const show = () => panel.classList.remove('hidden');
    const hide = () => panel.classList.add('hidden');

    input.addEventListener('focus', show);
    document.addEventListener('click', (e) => {
        if (wrapper.contains(e.target)) return;
        hide();
    });
    wrapper.addEventListener('focusin', show);
    wrapper.addEventListener('focusout', (e) => {
        if (wrapper.contains(e.relatedTarget)) return;
        setTimeout(() => { if (!wrapper.matches(':focus-within')) hide(); }, 120);
    });
};

/* ---------- Mobile search ---------- */
const bindMobileSearch = () => {
    const overlay = $('[data-mobile-search]');
    const openBtn = $$('[data-search-open]');
    const input = $('[data-search-input-mobile]');
    if (!overlay) return;

    const form = $('form', overlay);
    form?.addEventListener('submit', handleSearchSubmit);

    const open = () => { overlay.classList.remove('hidden'); input?.focus(); };
    const close = () => { overlay.classList.add('hidden'); input && (input.value = ''); };
    openBtn.forEach((b) => b.addEventListener('click', open));
    $('[data-search-close]')?.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
};

/* ---------- Mobile category drawer ---------- */
const bindMenu = () => {
    const openers = [...$$('[data-menu-toggle]'), ...$$('[data-menu-toggle-mobile]')];
    const panel = $('[data-menu-panel]');
    if (!panel) return;
    const close = () => panel.classList.add('hidden');
    openers.forEach((b) => b.addEventListener('click', () => panel.classList.remove('hidden')));
    $$('[data-menu-close]').forEach((b) => b.addEventListener('click', close));
};

/* ---------- Search terms / AI prompts ---------- */
const bindPromptButtons = () => {
    $$('[data-search-term]').forEach((b) => {
        b.addEventListener('click', () => {
            const input = $('[data-search-input]') || $('[data-search-input-mobile]');
            if (input) input.value = b.dataset.searchTerm;
            $('[data-search-panel]')?.classList.add('hidden');
            $('[data-mobile-search]')?.classList.add('hidden');
        });
    });
    $$('[data-ai-prompt]').forEach((b) => {
        b.addEventListener('click', () => openAI(b.dataset.aiPrompt, b.dataset.aiProduct || null));
    });
};

/* ---------- Wishlist ---------- */
const wishlistUrl = (slug) => (document.body.dataset.wishlistUrl || '').replace('__SLUG__', slug);

const paintWishlistButton = (btn, active) => {
    const svg = btn.querySelector('svg');

    btn.dataset.wishlisted = String(active);
    btn.classList.toggle('text-error-600', active);
    btn.classList.toggle('bg-white', active);
    btn.classList.toggle('bg-white/80', !active);
    btn.classList.toggle('bg-white/90', !active);
    btn.setAttribute('aria-label', active ? 'Remove from wishlist' : 'Add to wishlist');

    if (svg) {
        svg.style.fill = active ? 'currentColor' : 'transparent';
        svg.style.stroke = active ? 'none' : 'currentColor';
    }
};

const syncWishlistButtons = (slug, active) => {
    $$(`[data-wishlist-product="${slug}"]`).forEach((btn) => paintWishlistButton(btn, active));
};

const bindWishlist = () => {
    $$('[data-wishlist]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const slug = btn.dataset.wishlistProduct;
            if (!slug) return;

            if (document.body.dataset.authenticated !== 'true') {
                toast('Sign in to save items to your wishlist', 'heart');
                return;
            }

            const active = btn.dataset.wishlisted === 'true';
            btn.disabled = true;

            try {
                const data = await api(wishlistUrl(slug), { method: 'POST' });

                syncWishlistButtons(slug, data.wishlisted);
                setWishlistCount(data.count);

                if (!data.wishlisted) {
                    const card = btn.closest('[data-wishlist-card]');
                    if (card) {
                        card.remove();
                        if (!$('[data-wishlist-card]')) window.location.reload();
                    }
                }

                toast(data.wishlisted ? 'Added to wishlist' : 'Removed from wishlist', 'heart');
            } catch (error) {
                toast(error.message, 'heart');
            } finally {
                btn.disabled = false;
            }
        });
    });
};

/* ---------- Cart ---------- */
const cartStoreUrl = () => document.body.dataset.cartStore;
const cartItemUrl = (id) => (document.body.dataset.cartItemTemplate || '').replace('__ID__', id);
const cartCouponUrl = () => document.body.dataset.cartCoupon;

const bindCart = () => {
    $$('[data-add-to-cart]').forEach((btn) => {
        if (btn.hasAttribute('data-pdp-add')) return;

        btn.addEventListener('click', async () => {
            const product = btn.dataset.product;
            if (!product) return;

            btn.disabled = true;

            try {
                const data = await api(cartStoreUrl(), {
                    method: 'POST',
                    body: { product, quantity: 1 },
                });

                setCartCount(data.count);
                toast('Added to cart');
                btn.classList.add('animate-pop');
                setTimeout(() => btn.classList.remove('animate-pop'), 200);

                if ($('[data-cart-items]')) {
                    setTimeout(() => window.location.reload(), 400);
                }
            } catch (error) {
                toast(error.message, 'info');
            } finally {
                btn.disabled = false;
            }
        });
    });
};

/* ---------- Quick view ---------- */
const bindQuickView = () => {
    const sheet = $('[data-quick-view]');
    if (!sheet) return;

    const tints = {
        primary: 'bg-primary-50 text-primary-700',
        secondary: 'bg-secondary-100 text-secondary-700',
        ai: 'bg-ai-50 text-ai-700',
        info: 'bg-info-50 text-info-700',
        neutral: 'bg-neutral-100 text-neutral-600',
    };

    const open = (trigger) => {
        const visual = $('[data-qv-visual]');
        const iconWrap = $('[data-qv-icon]', visual) || null;
        const imgEl = $('[data-qv-img]', visual);
        const sourceIconSvg = trigger?.closest('article')?.querySelector('svg:not([data-quick-view-open])');
        const iconSvg = sourceIconSvg?.cloneNode(true);

        if (imgEl) {
            if (trigger?.dataset.image) {
                imgEl.src = trigger.dataset.image;
                imgEl.alt = trigger.dataset.name || '';
                imgEl.classList.remove('hidden');
                if (iconWrap) iconWrap.classList.add('hidden');
            } else {
                imgEl.classList.add('hidden');
                imgEl.removeAttribute('src');
                if (iconWrap) iconWrap.classList.remove('hidden');
            }
        }

        if (visual && iconWrap && iconSvg && !trigger?.dataset.image) {
            iconWrap.replaceWith(iconSvg);
            iconSvg.classList.add('size-16', 'opacity-70');
        }
        if (visual) {
            if (trigger?.dataset.image) {
                visual.className = 'flex aspect-[4/3] items-center justify-center overflow-hidden rounded-xl sm:aspect-auto sm:h-full sm:min-h-56 bg-neutral-50';
            } else if (tints[trigger?.dataset.tint]) {
                visual.className = `flex aspect-[4/3] items-center justify-center overflow-hidden rounded-xl sm:aspect-auto sm:h-full sm:min-h-56 ${tints[trigger.dataset.tint]}`;
            }
        }

        if (trigger) {
            $('[data-qv-title]').textContent = trigger.dataset.name || '';
            $('[data-qv-price]').textContent = trigger.dataset.price || '';
            $('[data-qv-rating]').textContent = trigger.dataset.rating || '';
            $('[data-qv-reviews]').textContent = trigger.dataset.reviews || '';
            const original = $('[data-qv-original]');
            if (trigger.dataset.original) {
                original.textContent = trigger.dataset.original;
                original.classList.remove('hidden');
            } else {
                original.classList.add('hidden');
            }

            const addBtn = $('[data-add-to-cart]', sheet);
            if (addBtn) {
                if (trigger.dataset.product) {
                    addBtn.dataset.product = trigger.dataset.product;
                } else {
                    delete addBtn.dataset.product;
                }
            }
        }

        sheet.classList.remove('hidden');
        requestAnimationFrame(() => {
            $('[data-qv-backdrop]').style.opacity = '1';
        });
    };

    const close = () => {
        $('[data-qv-backdrop]').style.opacity = '0';
        setTimeout(() => sheet.classList.add('hidden'), 200);
    };

    $$('[data-quick-view-open]').forEach((btn) => {
        btn.addEventListener('click', () => open(btn));
    });
    $('[data-qv-close]')?.addEventListener('click', close);
    $('[data-qv-backdrop]')?.addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });
};

/* ---------- AI sheet ---------- */
let currentAiProduct = null;
let currentAiSurface = 'assistant';
let speechRecognition = null;
let isVoiceRecording = false;

const aiChatUrl = () => document.body.dataset.aiUrl || '/ai/chat';

function formatAiText(raw) {
    if (!raw) return '';
    let text = String(raw)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');

    text = text.replace(/\*\*(.*?)\*\*/g, '<strong class="font-semibold text-neutral-900">$1</strong>');
    text = text.replace(/\*(.*?)\*/g, '<em class="italic">$1</em>');
    text = text.replace(/(৳\s?[0-9,]+|BDT\s?[0-9,]+)/g, '<span class="inline-flex items-center rounded-sm bg-emerald-50 px-1 py-0.5 text-xs font-bold text-emerald-700 border border-emerald-200/60">$1</span>');

    const lines = text.split('\n');
    let inUl = false;
    let inOl = false;
    let output = [];

    lines.forEach((line) => {
        const trimmed = line.trim();
        if (trimmed.startsWith('- ') || trimmed.startsWith('* ')) {
            if (inOl) { output.push('</ol>'); inOl = false; }
            if (!inUl) { output.push('<ul class="my-1.5 space-y-1.5 pl-1">'); inUl = true; }
            output.push(`<li class="flex items-start gap-2 text-neutral-800"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ai-500"></span><span class="leading-relaxed">${trimmed.substring(2)}</span></li>`);
        } else if (/^\d+\.\s/.test(trimmed)) {
            if (inUl) { output.push('</ul>'); inUl = false; }
            if (!inOl) { output.push('<ol class="my-1.5 space-y-1.5 pl-1 list-decimal list-inside text-neutral-800">'); inOl = true; }
            const content = trimmed.replace(/^\d+\.\s/, '');
            output.push(`<li class="leading-relaxed"><span class="text-neutral-800">${content}</span></li>`);
        } else {
            if (inUl) { output.push('</ul>'); inUl = false; }
            if (inOl) { output.push('</ol>'); inOl = false; }
            if (trimmed === '') {
                output.push('<div class="h-2"></div>');
            } else {
                output.push(`<p class="leading-relaxed text-neutral-800">${trimmed}</p>`);
            }
        }
    });

    if (inUl) output.push('</ul>');
    if (inOl) output.push('</ol>');

    return output.join('');
}

const syncProductContextUI = () => {
    const banner = $('[data-ai-product-banner]');
    const nameEl = $('[data-ai-context-name]');
    const priceEl = $('[data-ai-context-price]');

    const activeProd = window.__BITMART_ACTIVE_PRODUCT;
    if (currentAiProduct && activeProd && activeProd.slug === currentAiProduct) {
        if (banner) {
            banner.classList.remove('hidden');
            banner.classList.add('flex');
        }
        if (nameEl) nameEl.textContent = activeProd.name;
        if (priceEl) priceEl.textContent = `৳${Number(activeProd.price).toLocaleString('en-US')}`;
    } else if (banner) {
        banner.classList.add('hidden');
        banner.classList.remove('flex');
    }
};

const openAI = (prompt = '', productSlug = null, options = {}) => {
    const sheet = $('[data-ai-sheet]');
    if (!sheet) return;

    if (productSlug !== null) {
        currentAiProduct = productSlug;
    } else if (!currentAiProduct && window.__BITMART_ACTIVE_PRODUCT) {
        currentAiProduct = window.__BITMART_ACTIVE_PRODUCT.slug;
    }

    currentAiSurface = options.surface || (currentAiProduct ? 'product' : 'assistant');
    syncProductContextUI();

    sheet.classList.remove('hidden');
    requestAnimationFrame(() => {
        $('[data-ai-backdrop]').style.opacity = '1';
    });

    if (prompt) {
        askAI(prompt, { surface: currentAiSurface, product: currentAiProduct });
    } else if (currentAiProduct) {
        const messages = $('[data-ai-messages]');
        if (messages && messages.children.length <= 1) {
            const first = messages.firstElementChild;
            const pName = window.__BITMART_ACTIVE_PRODUCT?.name || 'this product';
            if (first) {
                first.innerHTML = `Hi! I'm BitMart AI. You are viewing <strong class="font-semibold text-neutral-900">${pName}</strong>. You can ask me about sizes, colors, delivery, or say <strong class="font-semibold text-ai-700">"Order this product"</strong> to place an order!`;
            }
        }
    }
};

const closeAI = () => {
    const sheet = $('[data-ai-sheet]');
    if (!sheet) return;
    $('[data-ai-backdrop]').style.opacity = '0';
    setTimeout(() => {
        sheet.classList.add('hidden');
    }, 200);
};

const toggleExpandAI = () => {
    const win = $('[data-ai-window]');
    const expandIcon = $('[data-icon-expand]');
    const shrinkIcon = $('[data-icon-shrink]');
    if (!win) return;

    const isCompact = (win.dataset.mode || 'compact') === 'compact';
    if (isCompact) {
        win.dataset.mode = 'expanded';
        win.classList.remove('lg:w-[420px]', 'lg:h-[620px]');
        win.classList.add('lg:!w-[760px]', 'lg:!h-[740px]', 'lg:!max-h-[90vh]');
        expandIcon?.classList.add('hidden');
        shrinkIcon?.classList.remove('hidden');
    } else {
        win.dataset.mode = 'compact';
        win.classList.remove('lg:!w-[760px]', 'lg:!h-[740px]', 'lg:!max-h-[90vh]');
        win.classList.add('lg:w-[420px]', 'lg:h-[620px]');
        shrinkIcon?.classList.add('hidden');
        expandIcon?.classList.remove('hidden');
    }
};

const minimizeAI = () => {
    const sheet = $('[data-ai-sheet]');
    const minBubble = $('[data-ai-minimized]');
    const trigger = $('[data-ai-trigger]');
    if (!sheet) return;

    $('[data-ai-backdrop]').style.opacity = '0';
    setTimeout(() => {
        sheet.classList.add('hidden');
        trigger?.classList.add('hidden');
        minBubble?.classList.remove('hidden');
        minBubble?.classList.add('flex');
    }, 150);
};

const restoreAI = () => {
    const minBubble = $('[data-ai-minimized]');
    const trigger = $('[data-ai-trigger]');
    minBubble?.classList.add('hidden');
    minBubble?.classList.remove('flex');
    trigger?.classList.remove('hidden');
    openAI();
};

const toggleVoiceInput = () => {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechRecognition) {
        toast('Voice input is not supported in this browser. Please use Chrome, Edge, or Safari.');
        return;
    }

    const micBtn = $('[data-ai-mic]');
    const micPulse = $('[data-mic-pulse]');

    if (isVoiceRecording && speechRecognition) {
        speechRecognition.stop();
        return;
    }

    try {
        speechRecognition = new SpeechRecognition();
        speechRecognition.continuous = false;
        speechRecognition.interimResults = false;
        speechRecognition.lang = 'bn-BD';

        speechRecognition.onstart = () => {
            isVoiceRecording = true;
            micPulse?.classList.remove('hidden');
            micBtn?.classList.add('!border-error-500', '!bg-error-50', '!text-error-600');
            toast('Listening... Speak now in Bangla or English');
        };

        speechRecognition.onresult = (e) => {
            const transcript = e.results[0]?.[0]?.transcript;
            if (transcript) {
                const input = $('[data-ai-input]');
                if (input) {
                    input.value = transcript;
                }
                askAI(transcript);
            }
        };

        speechRecognition.onerror = (e) => {
            console.warn('Speech recognition error:', e.error);
            if (e.error !== 'no-speech') {
                toast(`Voice input error: ${e.error}`);
            }
            stopVoice();
        };

        speechRecognition.onend = () => {
            stopVoice();
        };

        speechRecognition.start();
    } catch (err) {
        console.warn('Failed to start speech recognition', err);
        stopVoice();
    }

    function stopVoice() {
        isVoiceRecording = false;
        micPulse?.classList.add('hidden');
        micBtn?.classList.remove('!border-error-500', '!bg-error-50', '!text-error-600');
    }
};

async function askAI(prompt, options = {}) {
    const messages = $('[data-ai-messages]');
    if (!messages) return;

    const surface = options.surface || currentAiSurface || 'assistant';
    const product = options.product !== undefined ? options.product : currentAiProduct;

    const userEl = document.createElement('div');
    userEl.className = 'ml-auto max-w-[85%] rounded-2xl rounded-br-md bg-ai-600 px-3.5 py-2.5 text-sm font-medium text-white';
    userEl.textContent = prompt;
    messages.appendChild(userEl);

    const loadEl = document.createElement('div');
    loadEl.className = 'flex items-center gap-2 text-xs text-ai-700 animate-fade-in';
    loadEl.innerHTML = `
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4 animate-spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
        <span>BitMart AI is finding the best matches…</span>`;
    messages.appendChild(loadEl);
    messages.parentElement.scrollTop = 9999;

    try {
        const data = await api(aiChatUrl(), {
            method: 'POST',
            body: {
                message: prompt,
                surface,
                product: product || null,
            },
        });

        loadEl.remove();

        const replyEl = document.createElement('div');
        replyEl.className = 'max-w-[90%] space-y-2.5 rounded-2xl rounded-bl-md bg-ai-50 p-3.5 animate-fade-in-up border border-ai-100 shadow-2xs';

        const textEl = document.createElement('div');
        textEl.className = 'text-sm leading-relaxed text-neutral-800 space-y-1';
        textEl.innerHTML = formatAiText(data.reply);
        replyEl.appendChild(textEl);

        if (Array.isArray(data.products) && data.products.length > 0) {
            const listEl = document.createElement('div');
            listEl.className = 'space-y-2 pt-1';

            data.products.forEach((prod) => {
                const card = document.createElement('div');
                card.className = 'flex items-center justify-between gap-3 rounded-xl bg-white p-2.5 border border-neutral-200/80 transition hover:border-ai-300 hover:shadow-xs';

                const link = document.createElement('a');
                link.href = `/products/${encodeURIComponent(prod.slug)}`;
                link.className = 'flex min-w-0 flex-1 items-center gap-2.5 text-left group';

                const thumb = document.createElement('span');
                thumb.className = 'flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-600 group-hover:bg-ai-100 group-hover:text-ai-700 transition';
                thumb.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4.5"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4Z"/><path d="M3 6h18"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>`;
                link.appendChild(thumb);

                const info = document.createElement('div');
                info.className = 'min-w-0 flex-1';

                const name = document.createElement('p');
                name.className = 'truncate text-xs font-semibold text-neutral-900 group-hover:text-ai-700 transition';
                name.textContent = prod.name;
                info.appendChild(name);

                const priceRow = document.createElement('p');
                priceRow.className = 'text-xs font-bold text-neutral-900';
                const formattedPrice = `৳${Number(prod.price).toLocaleString('en-US')}`;
                if (prod.originalPrice && prod.originalPrice > prod.price) {
                    const formattedOriginal = `৳${Number(prod.originalPrice).toLocaleString('en-US')}`;
                    priceRow.innerHTML = `${formattedPrice} <span class="font-normal text-neutral-400 line-through">${formattedOriginal}</span>`;
                } else {
                    priceRow.textContent = formattedPrice;
                }
                info.appendChild(priceRow);

                link.appendChild(info);
                card.appendChild(link);

                if (prod.available) {
                    const addBtn = document.createElement('button');
                    addBtn.type = 'button';
                    addBtn.className = 'inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-700 transition hover:bg-primary-600 hover:text-white';
                    addBtn.setAttribute('aria-label', `Add ${prod.name} to cart`);
                    addBtn.title = 'Add to cart';
                    addBtn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4"><path d="M5 12h14"/><path d="M12 5v14"/></svg>`;
                    addBtn.addEventListener('click', async (e) => {
                        e.stopPropagation();
                        try {
                            const res = await api(cartStoreUrl(), {
                                method: 'POST',
                                body: { product: prod.slug, quantity: 1 },
                            });
                            setCartCount(res.count);
                            toast(`${prod.name} added to cart`);
                        } catch (err) {
                            toast(err.message || 'Could not add to cart');
                        }
                    });
                    card.appendChild(addBtn);
                }

                listEl.appendChild(card);
            });

            replyEl.appendChild(listEl);
        }

        messages.appendChild(replyEl);

        if (data.sslcommerz_payment_url) {
            const payCard = document.createElement('div');
            payCard.className = 'mt-3 flex flex-col gap-2 rounded-xl border border-primary-300 bg-primary-50 p-3.5 text-primary-900 animate-fade-in-up';
            payCard.innerHTML = `
                <div class="flex items-center gap-2">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-4.5 text-primary-700 animate-spin"><path d="M21 12a9 9 0 1 1-6.219-8.56"/></svg>
                    <span class="text-xs font-bold text-primary-800">Redirecting to SSLCommerz payment gateway…</span>
                </div>
                <p class="text-[11px] text-neutral-600">Please complete payment for your order using bKash, Nagad, Rocket or Card.</p>
                <a href="${data.sslcommerz_payment_url}" class="mt-1 inline-flex items-center justify-center gap-1.5 rounded-lg bg-primary-700 px-4 py-2 text-xs font-semibold text-white shadow-xs transition hover:bg-primary-800">
                    Pay Now via SSLCommerz
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-3.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                </a>
            `;
            replyEl.appendChild(payCard);

            // Automatically redirect browser to SSLCommerz payment URL
            setTimeout(() => {
                window.location.href = data.sslcommerz_payment_url;
            }, 1200);
        }

        // Render Order Receipt Card if an order was created
        const orderIdentifier = data.order_id || data.orderId;
        if (orderIdentifier) {
            const awaitingPayment = Boolean(data.sslcommerz_payment_url);
            const badgeText = awaitingPayment ? 'Awaiting Payment' : 'Order Confirmed';
            const badgeClass = awaitingPayment
                ? 'bg-amber-100 text-amber-800'
                : 'bg-emerald-100 text-emerald-800';
            const cardSubtitle = awaitingPayment
                ? 'Your order has been created. Complete payment via SSLCommerz to confirm it.'
                : "Your order has been recorded into BitMart's automated fulfillment pipeline!";
            const receiptCard = document.createElement('div');
            receiptCard.className = 'mt-2.5 flex flex-col gap-2.5 rounded-xl border border-emerald-300 bg-emerald-50/80 p-3.5 text-neutral-900 animate-fade-in-up shadow-2xs';
            receiptCard.innerHTML = `
                <div class="flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 rounded-full ${badgeClass} px-2.5 py-0.5 text-xs font-bold">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" class="size-3.5"><polyline points="20 6 9 17 4 12"/></svg>
                        ${badgeText}
                    </span>
                    <span class="font-mono text-xs font-bold text-emerald-950">${orderIdentifier}</span>
                </div>
                <p class="text-xs text-neutral-700">${cardSubtitle}</p>
                <div class="flex flex-wrap items-center gap-2 pt-1">
                    <a href="/orders/${encodeURIComponent(orderIdentifier)}/success" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white shadow-xs transition hover:bg-emerald-800">
                        <span>View Invoice</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="size-3.5"><path d="M5 12h14"/><path d="m12 5 7 7-7 7"/></svg>
                    </a>
                    <button type="button" class="inline-flex items-center gap-1 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 shadow-2xs transition hover:bg-neutral-50" data-track-btn="${orderIdentifier}">
                        <span>Track Status</span>
                    </button>
                </div>
            `;
            receiptCard.querySelector('[data-track-btn]')?.addEventListener('click', () => {
                askAI(`Track my order ${orderIdentifier}`);
            });
            replyEl.appendChild(receiptCard);
        }

        if (Array.isArray(data.suggestions) && data.suggestions.length > 0) {
            const suggestionsContainer = $('[data-ai-suggestions]');
            if (suggestionsContainer) {
                suggestionsContainer.innerHTML = '';
                data.suggestions.forEach((chip) => {
                    const chipBtn = document.createElement('button');
                    chipBtn.type = 'button';
                    chipBtn.className = 'rounded-full border border-ai-200 bg-ai-50 px-3 py-1.5 text-xs font-medium text-ai-700 transition hover:bg-ai-100';
                    chipBtn.textContent = chip;
                    chipBtn.addEventListener('click', () => {
                        const lower = chip.toLowerCase();
                        if (lower === 'go to checkout' || lower === 'checkout') {
                            window.location.href = '/checkout';
                        } else if (lower === 'view cart' || lower === 'cart') {
                            window.location.href = '/cart';
                        } else {
                            askAI(chip);
                        }
                    });
                    suggestionsContainer.appendChild(chipBtn);
                });
            }
        }

        messages.parentElement.scrollTop = 9999;
    } catch (err) {
        loadEl.remove();

        const errorEl = document.createElement('div');
        errorEl.className = 'max-w-[85%] rounded-2xl rounded-bl-md bg-neutral-100 px-3.5 py-2.5 text-sm text-neutral-700';
        const msg = err.message || '';
        errorEl.textContent = msg.includes('429') || msg.toLowerCase().includes('too many')
            ? 'You have sent quite a few messages! Please take a quick breath and try again in a minute.'
            : 'BitMart AI is temporarily unavailable. You can browse our categories or use the search bar above.';
        messages.appendChild(errorEl);
        messages.parentElement.scrollTop = 9999;
    }
}

const bindAI = () => {
    // If on a product page, initialize currentAiProduct immediately
    if (window.__BITMART_ACTIVE_PRODUCT?.slug) {
        currentAiProduct = window.__BITMART_ACTIVE_PRODUCT.slug;
    }

    $$('[data-ai-trigger]').forEach((b) => {
        b.addEventListener('click', () => openAI('', b.dataset.aiProduct || null));
    });
    $('[data-ai-close]')?.addEventListener('click', closeAI);
    $('[data-ai-backdrop]')?.addEventListener('click', closeAI);
    $('[data-ai-expand]')?.addEventListener('click', toggleExpandAI);
    $('[data-ai-minimize]')?.addEventListener('click', minimizeAI);
    $('[data-ai-minimized]')?.addEventListener('click', restoreAI);

    // Active product context banner buttons
    $('[data-ai-order-active]')?.addEventListener('click', () => {
        const p = window.__BITMART_ACTIVE_PRODUCT;
        askAI(p ? `ei product order kore deu: ${p.name}` : 'I want to order this product');
    });
    $('[data-ai-context-clear]')?.addEventListener('click', () => {
        currentAiProduct = null;
        currentAiSurface = 'assistant';
        syncProductContextUI();
    });

    // Voice input button
    $('[data-ai-mic]')?.addEventListener('click', toggleVoiceInput);

    const input = $('[data-ai-input]');
    const send = $('[data-ai-send]');
    const submit = () => {
        const v = input?.value.trim();
        if (!v) return;
        askAI(v);
        input.value = '';
    };
    send?.addEventListener('click', submit);
    input?.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
            e.preventDefault();
            submit();
        }
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !$('[data-ai-sheet]').classList.contains('hidden')) closeAI();
    });
};

/* ---------- Skeleton reveal ---------- */
const bindSkeletons = () => {
    $$('[data-load="skeleton"]').forEach((grid) => {
        const skeleton = $('[data-skeleton]', grid);
        const content = $('[data-content]', grid);
        const MIN_SKELETON_MS = 600;
        const elapsed = () => (performance.now() - window.__t0) / 1000;
        const hide = () => {
            skeleton?.classList.add('hidden');
            content?.classList.remove('hidden');
            content?.classList.add('animate-fade-in');
        };
        setTimeout(hide, Math.max(0, MIN_SKELETON_MS - elapsed() * 1000));
    });
};

/* ---------- Formatting ---------- */
const taka = (value) => `৳${Math.round(value).toLocaleString('en-US')}`;

const setSummary = (key, value) => {
    const el = $(`[data-summary="${key}"]`);
    if (el) el.textContent = taka(value);
};

const setDeliverySummary = (value) => {
    const el = $('[data-summary="delivery"]');
    if (!el) return;
    if (value > 0) {
        el.textContent = taka(value);
    } else {
        el.innerHTML = '<span class="text-success-700">Free</span>';
    }
};

/* ---------- Option groups (PDP) ---------- */
const bindOptionGroup = (optionSelector, labelSelector, datasetKey) => {
    const options = $$(optionSelector);
    if (!options.length) return;

    options.forEach((option) => {
        option.addEventListener('click', () => {
            options.forEach((o) => o.removeAttribute('data-selected'));
            option.setAttribute('data-selected', 'true');
            const label = $(labelSelector);
            if (label) label.textContent = option.dataset[datasetKey] || option.textContent.trim();
        });
    });
};

/* ---------- Quantity stepper ---------- */
const bindStepper = ({ minus, plus, input, min = 1, max = 10, onChange }) => {
    const field = $(input);
    const minusBtn = $(minus);
    const plusBtn = $(plus);
    if (!field) return;

    const clamp = (value) => Math.min(max, Math.max(min, value || min));
    const sync = () => {
        const next = clamp(parseInt(field.value, 10));
        field.value = next;
        onChange?.(next);
    };

    minusBtn?.addEventListener('click', () => {
        field.value = clamp(parseInt(field.value, 10) - 1);
        onChange?.(parseInt(field.value, 10));
    });
    plusBtn?.addEventListener('click', () => {
        field.value = clamp(parseInt(field.value, 10) + 1);
        onChange?.(parseInt(field.value, 10));
    });
    field.addEventListener('change', sync);
    field.addEventListener('blur', sync);
};

/* ---------- Product gallery & zoom ---------- */
const bindProductGallery = () => {
    const root = $('[data-pdp-gallery]');
    if (!root) return;

    let images = [];
    try {
        images = JSON.parse(root.dataset.galleryImages || '[]');
    } catch {
        images = [];
    }
    if (!images.length) return;

    const stage = $('[data-pdp-stage]', root);
    const mainImg = $('[data-pdp-main-img]', root);
    const counter = $('[data-pdp-counter]', root);
    const thumbs = $$('[data-pdp-thumb]', root);
    const prevBtn = $('[data-pdp-prev]', root);
    const nextBtn = $('[data-pdp-next]', root);
    const zoomBtn = $('[data-pdp-zoom-btn]', root);

    const lightbox = $('[data-pdp-lightbox]');
    const lbStage = $('[data-lb-stage]', lightbox || document);
    const lbImg = $('[data-lb-img]', lightbox || document);
    const lbCounter = $('[data-lb-counter]', lightbox || document);
    const lbThumbs = $$('[data-lb-thumb]', lightbox || document);
    const lbZoomBtn = $('[data-lb-zoom]', lightbox || document);
    const lbZoomLabel = $('[data-lb-zoom-label]', lightbox || document);
    const lbZoomInIcon = $('[data-lb-zoom-in-icon]', lightbox || document);
    const lbZoomOutIcon = $('[data-lb-zoom-out-icon]', lightbox || document);

    let activeIndex = 0;
    let lbZoomed = false;

    const setLightboxZoom = (zoomed) => {
        lbZoomed = zoomed;
        if (!lbImg) return;
        lbImg.style.transform = zoomed ? 'scale(2)' : 'scale(1)';
        if (!zoomed) lbImg.style.transformOrigin = 'center center';
        lbImg.classList.toggle('cursor-zoom-out', zoomed);
        lbImg.classList.toggle('cursor-zoom-in', !zoomed);
        if (lbZoomLabel) lbZoomLabel.textContent = zoomed ? 'Zoom out' : 'Zoom in';
        lbZoomInIcon?.classList.toggle('hidden', zoomed);
        lbZoomOutIcon?.classList.toggle('hidden', !zoomed);
    };

    const showImage = (index) => {
        activeIndex = (index + images.length) % images.length;
        const item = images[activeIndex];

        if (mainImg && item) {
            mainImg.src = item.url;
            mainImg.alt = item.alt || '';
        }
        if (lbImg && item) {
            lbImg.src = item.url;
            lbImg.alt = item.alt || '';
        }
        if (counter) counter.textContent = `${activeIndex + 1} / ${images.length}`;
        if (lbCounter) lbCounter.textContent = `${activeIndex + 1} / ${images.length}`;

        thumbs.forEach((btn, idx) => {
            if (idx === activeIndex) {
                btn.setAttribute('data-active', 'true');
            } else {
                btn.removeAttribute('data-active');
            }
        });
        lbThumbs.forEach((btn, idx) => {
            if (idx === activeIndex) {
                btn.setAttribute('data-active', 'true');
            } else {
                btn.removeAttribute('data-active');
            }
        });

        setLightboxZoom(false);
    };

    thumbs.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idx = parseInt(btn.dataset.pdpThumb || '0', 10);
            showImage(idx);
        });
    });

    prevBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        showImage(activeIndex - 1);
    });
    nextBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        showImage(activeIndex + 1);
    });

    // Subtle desktop hover-to-zoom on main stage
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    if (stage && mainImg) {
        stage.addEventListener('mousemove', (e) => {
            if (!finePointer.matches) return;
            if (e.target.closest('button')) {
                mainImg.style.transform = 'scale(1)';
                return;
            }
            const rect = stage.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            mainImg.style.transformOrigin = `${x.toFixed(1)}% ${y.toFixed(1)}%`;
            mainImg.style.transform = 'scale(1.75)';
        });

        stage.addEventListener('mouseleave', () => {
            mainImg.style.transform = 'scale(1)';
            mainImg.style.transformOrigin = 'center center';
        });
    }

    // Lightbox modal
    const openLightbox = () => {
        if (!lightbox) return;
        setLightboxZoom(false);
        lightbox.classList.remove('hidden');
        lightbox.classList.add('flex');
        document.body.classList.add('overflow-hidden');
    };

    const closeLightbox = () => {
        if (!lightbox) return;
        setLightboxZoom(false);
        lightbox.classList.add('hidden');
        lightbox.classList.remove('flex');
        document.body.classList.remove('overflow-hidden');
    };

    mainImg?.addEventListener('click', openLightbox);
    zoomBtn?.addEventListener('click', (e) => {
        e.stopPropagation();
        openLightbox();
    });

    $('[data-lb-close]', lightbox || document)?.addEventListener('click', closeLightbox);
    $('[data-lb-prev]', lightbox || document)?.addEventListener('click', () => showImage(activeIndex - 1));
    $('[data-lb-next]', lightbox || document)?.addEventListener('click', () => showImage(activeIndex + 1));

    lbThumbs.forEach((btn) => {
        btn.addEventListener('click', () => {
            const idx = parseInt(btn.dataset.lbThumb || '0', 10);
            showImage(idx);
        });
    });

    lbZoomBtn?.addEventListener('click', () => setLightboxZoom(!lbZoomed));
    lbImg?.addEventListener('click', (e) => {
        if (!lbZoomed) {
            const rect = lbImg.getBoundingClientRect();
            const x = ((e.clientX - rect.left) / rect.width) * 100;
            const y = ((e.clientY - rect.top) / rect.height) * 100;
            lbImg.style.transformOrigin = `${x.toFixed(1)}% ${y.toFixed(1)}%`;
        }
        setLightboxZoom(!lbZoomed);
    });

    lbStage?.addEventListener('mousemove', (e) => {
        if (!lbZoomed || !lbImg) return;
        const rect = lbStage.getBoundingClientRect();
        const x = ((e.clientX - rect.left) / rect.width) * 100;
        const y = ((e.clientY - rect.top) / rect.height) * 100;
        lbImg.style.transformOrigin = `${x.toFixed(1)}% ${y.toFixed(1)}%`;
    });

    lbStage?.addEventListener('click', (e) => {
        if (e.target === lbStage) closeLightbox();
    });

    document.addEventListener('keydown', (e) => {
        if (!lightbox || lightbox.classList.contains('hidden')) return;
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowLeft' && images.length > 1) showImage(activeIndex - 1);
        if (e.key === 'ArrowRight' && images.length > 1) showImage(activeIndex + 1);
    });
};

/* ---------- Product page ---------- */
const bindProductPage = () => {
    bindProductGallery();
    bindOptionGroup('[data-color-option]', '[data-color-label]', 'colorOption');
    bindOptionGroup('[data-size-option]', '[data-size-label]', 'sizeOption');

    bindStepper({
        minus: '[data-qty-minus]',
        plus: '[data-qty-plus]',
        input: '[data-qty-input]',
    });

    $$('[data-tab]').forEach((tab) => {
        tab.addEventListener('click', () => {
            $$('[data-tab]').forEach((t) => {
                t.removeAttribute('data-selected');
                t.removeAttribute('aria-selected');
            });
            tab.setAttribute('data-selected', 'true');
            tab.setAttribute('aria-selected', 'true');

            $$('[data-tab-panel]').forEach((panel) => panel.classList.add('hidden'));
            const panel = $(`[data-tab-panel="${tab.dataset.tab}"]`);
            panel?.classList.remove('hidden');
        });
    });

    const addBtn = $('[data-pdp-add]');

    const addPdpItem = async () => {
        const product = addBtn?.dataset.product;

        if (!product) {
            throw new Error('This product is not available right now.');
        }

        const qty = parseInt($('[data-qty-input]')?.value || '1', 10);
        const size = $('[data-size-label]')?.textContent?.trim();
        const color = $('[data-color-label]')?.textContent?.trim();

        const data = await api(cartStoreUrl(), {
            method: 'POST',
            body: { product, quantity: qty, size, color },
        });

        setCartCount(data.count);
        toast(`Added to cart${qty > 1 ? ` · ${qty} items` : ''}${size ? ` · ${size}` : ''}${color ? ` · ${color}` : ''}`);

        return data;
    };

    addBtn?.addEventListener('click', async () => {
        addBtn.disabled = true;

        try {
            await addPdpItem();
        } catch (error) {
            toast(error.message, 'info');
        } finally {
            addBtn.disabled = false;
        }
    });

    $$('[data-pdp-buy]').forEach((btn) => {
        btn.addEventListener('click', async (event) => {
            event.preventDefault();
            btn.setAttribute('aria-busy', 'true');

            try {
                await addPdpItem();
                window.location.href = btn.getAttribute('href');
            } catch (error) {
                toast(error.message, 'info');
                btn.removeAttribute('aria-busy');
            }
        });
    });
};

/* ---------- Cart page ---------- */
const bindCartPage = () => {
    const items = $('[data-cart-items]');
    if (!items) return;

    const rows = () => $$('[data-cart-row]', items);
    const couponInput = $('[data-coupon-input]');
    const couponMessage = $('[data-coupon-message]');

    const showCouponMessage = (message, success = false) => {
        if (!couponMessage) return;

        couponMessage.textContent = message;
        couponMessage.classList.remove('hidden', 'text-success-700', 'text-error-700');
        couponMessage.classList.add(success ? 'text-success-700' : 'text-error-700');
    };

    const updateSummary = (summary) => {
        setSummary('subtotal', summary.subtotal);
        setDeliverySummary(summary.delivery);
        setSummary('total', summary.total);

        const discountEl = $('[data-summary="discount"]');
        if (discountEl) discountEl.textContent = `−${taka(summary.discount)}`;

        const discountRow = $('[data-summary-discount-row]');
        if (discountRow) discountRow.hidden = summary.discount <= 0;

        const countEl = $('[data-cart-count]');
        if (countEl) {
            countEl.textContent = `${summary.itemCount} item${summary.itemCount === 1 ? '' : 's'} · Prices include all taxes`;
        }

        const note = $('[data-delivery-note]');
        if (note) {
            note.textContent = summary.delivery === 0
                ? 'Free delivery unlocked on this order.'
                : `Add ${taka(summary.amountForFreeDelivery)} more for free delivery.`;
        }

        const form = $('[data-coupon-form]');
        const applied = $('[data-coupon-applied]');
        const codeEl = $('[data-coupon-code]');
        const labelEl = $('[data-coupon-label]');

        if (summary.coupon) {
            form?.classList.add('hidden');
            applied?.classList.remove('hidden');
            if (codeEl) codeEl.textContent = summary.coupon;
            if (labelEl) labelEl.textContent = `· ${summary.couponLabel}`;
        } else {
            form?.classList.remove('hidden');
            applied?.classList.add('hidden');
        }
    };

    const applyResponse = (data) => {
        setCartCount(data.count);
        updateSummary(data.summary);

        rows().forEach((row) => {
            const id = Number(row.dataset.cartItemId);
            const line = data.items.find((item) => item.id === id);
            if (!line) return;

            const qtyField = $('[data-cart-qty]', row);
            if (qtyField) qtyField.value = line.quantity;

            const totalEl = $('[data-cart-line-total]', row);
            if (totalEl) totalEl.textContent = taka(line.lineTotal);
        });

        if (data.items.length === 0) {
            items.classList.add('hidden');
            $('[data-cart-empty]')?.classList.remove('hidden');
            $('[data-cart-summary]')?.classList.add('hidden');
            $('[data-coupon-block]')?.classList.add('hidden');
        }
    };

    const updateQuantity = async (row, quantity) => {
        if (row.dataset.busy === 'true') return;

        const field = $('[data-cart-qty]', row);
        const previous = field?.value;

        row.dataset.busy = 'true';

        try {
            const data = await api(cartItemUrl(row.dataset.cartItemId), {
                method: 'PATCH',
                body: { quantity },
            });

            applyResponse(data);
        } catch (error) {
            if (field && previous !== undefined) field.value = previous;
            toast(error.message, 'info');
        } finally {
            row.dataset.busy = 'false';
        }
    };

    items.addEventListener('click', (event) => {
        const row = event.target.closest('[data-cart-row]');
        if (!row) return;

        const qtyField = $('[data-cart-qty]', row);
        if (!qtyField) return;

        if (event.target.closest('[data-cart-minus]')) {
            const next = Math.max(1, parseInt(qtyField.value, 10) - 1);
            qtyField.value = next;
            updateQuantity(row, next);
        } else if (event.target.closest('[data-cart-plus]')) {
            const max = parseInt(qtyField.max, 10) || 10;
            const next = Math.min(max, parseInt(qtyField.value, 10) + 1);
            qtyField.value = next;
            updateQuantity(row, next);
        } else if (event.target.closest('[data-cart-remove]')) {
            const name = $('a', row)?.textContent?.trim() || 'Item';

            api(cartItemUrl(row.dataset.cartItemId), { method: 'DELETE' })
                .then((data) => {
                    row.remove();
                    applyResponse(data);
                    toast(`${name} removed from cart`);
                })
                .catch((error) => toast(error.message, 'info'));
        }
    });

    items.addEventListener('change', (event) => {
        if (!event.target.matches('[data-cart-qty]')) return;

        const row = event.target.closest('[data-cart-row]');
        if (!row) return;

        const max = parseInt(event.target.max, 10) || 10;
        const quantity = Math.min(max, Math.max(1, parseInt(event.target.value, 10) || 1));
        event.target.value = quantity;
        updateQuantity(row, quantity);
    });

    const applyCoupon = async () => {
        const code = (couponInput?.value || '').trim();

        if (!code) {
            showCouponMessage('Enter a promo code first.');
            return;
        }

        try {
            const data = await api(cartCouponUrl(), {
                method: 'POST',
                body: { code },
            });

            applyResponse(data);
            showCouponMessage(data.message || 'Promo code applied.', true);
            toast(data.message || 'Promo code applied');
            if (couponInput) couponInput.value = '';
        } catch (error) {
            showCouponMessage(error.message);
        }
    };

    $('[data-coupon-apply]')?.addEventListener('click', applyCoupon);

    couponInput?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
            event.preventDefault();
            applyCoupon();
        }
    });

    $$('[data-coupon-fill]').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (couponInput) couponInput.value = btn.dataset.couponFill;
            applyCoupon();
        });
    });

    $('[data-coupon-remove]')?.addEventListener('click', async () => {
        try {
            const data = await api(cartCouponUrl(), { method: 'DELETE' });
            applyResponse(data);
            showCouponMessage(data.message || 'Promo code removed.', true);
            toast('Promo code removed');
        } catch (error) {
            showCouponMessage(error.message);
        }
    });
};

/* ---------- Checkout page ---------- */
const bindCheckout = () => {
    const form = $('[data-checkout-form]');
    if (!form) return;

    const subtotal = parseFloat(form.dataset.subtotal || '0');
    const freeOver = parseFloat(form.dataset.freeOver || '2000');

    const deliveryOptions = $$('[data-delivery-option]');

    const applyDelivery = () => {
        const selected = deliveryOptions.find((o) => o.checked) || deliveryOptions[0];
        if (!selected) return;

        const charge = parseFloat(selected.dataset.charge || '0');
        const freeEligible = selected.dataset.freeOver !== undefined;
        const delivery = freeEligible && subtotal >= freeOver ? 0 : charge;

        deliveryOptions.forEach((option) => {
            const optionCharge = parseFloat(option.dataset.charge || '0');
            const optionFree = option.dataset.freeOver !== undefined && subtotal >= freeOver;
            const label = $('[data-delivery-charge-label]', option.closest('label') || option);
            if (!label) return;
            label.textContent = optionFree ? 'Free' : optionCharge === 0 ? 'Free' : taka(optionCharge);
        });

        setDeliverySummary(delivery);
        const discountEl = $('[data-summary="discount"]');
        const discount = discountEl ? Math.round(parseFloat(discountEl.textContent.replace(/[^\d.]/g, '')) || 0) : 0;
        setSummary('total', subtotal - discount + delivery);
    };

    deliveryOptions.forEach((option) => option.addEventListener('change', applyDelivery));

    const paymentOptions = $$('[data-payment-option]');
    const panels = $$('[data-payment-panel]');

    const applyPayment = () => {
        const selected = paymentOptions.find((o) => o.checked);
        panels.forEach((panel) => {
            panel.classList.toggle('hidden', panel.dataset.paymentPanel !== selected?.value);
        });
    };

    paymentOptions.forEach((option) => option.addEventListener('change', applyPayment));

    const showError = (field, message) => {
        const target = $(`[data-error="${field.name}"]`);
        if (target) {
            target.textContent = message;
            target.classList.remove('hidden');
        }
        field.setAttribute('aria-invalid', 'true');
    };

    const clearError = (field) => {
        const target = $(`[data-error="${field.name}"]`);
        if (target) {
            target.textContent = '';
            target.classList.add('hidden');
        }
        field.removeAttribute('aria-invalid');
    };

    const requiredFields = () => {
        const base = $$('[required]', form);
        const extra = paymentOptions.find((o) => o.checked)?.value;
        if (extra && extra !== 'cod') {
            const extraField = $(`[name="${extra}_number"]`, form)
                || (extra === 'card' ? $('[name="card_number"]', form) : null);
            if (extraField) base.push(extraField);
        }
        return base;
    };

    const validate = () => {
        let firstInvalid = null;

        requiredFields().forEach((field) => {
            const value = (field.value || '').trim();
            if (!value) {
                showError(field, 'This field is required.');
                firstInvalid = firstInvalid || field;
            } else if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                showError(field, 'Enter a valid email address.');
                firstInvalid = firstInvalid || field;
            } else if (field.name === 'phone' || field.name === 'address_phone') {
                const digits = value.replace(/\D/g, '');
                if (!/^(?:88)?01[3-9]\d{8}$/.test(digits)) {
                    showError(field, 'Enter a valid 11-digit Bangladeshi phone number (e.g. 01712345678).');
                    firstInvalid = firstInvalid || field;
                } else {
                    clearError(field);
                }
            } else {
                clearError(field);
            }
        });

        return firstInvalid;
    };

    const submitCheckout = () => {
        const invalid = validate();

        if (invalid) {
            invalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
            invalid.focus({ preventScroll: true });
            toast('Please complete the highlighted fields', 'info');
            return;
        }

        $$('[data-place-order]').forEach((button) => {
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });

        form.submit();
    };

    $$('[data-place-order]').forEach((btn) => {
        btn.addEventListener('click', submitCheckout);
    });

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        submitCheckout();
    });

    const handleFieldChange = (e) => {
        if (e.target.matches('[required]')) clearError(e.target);
    };

    form.addEventListener('input', handleFieldChange);
    form.addEventListener('change', handleFieldChange);

    applyDelivery();
    applyPayment();
};

/* ---------- Sort ---------- */
const bindSort = () => {
    $$('[data-sort-select]').forEach((select) => {
        select.addEventListener('change', () => select.form?.submit());
    });
};

/* ---------- Init ---------- */
document.addEventListener('DOMContentLoaded', () => {
    window.__t0 = performance.now();
    bindSearch();
    bindSort();
    bindMobileSearch();
    bindMenu();
    bindPromptButtons();
    bindWishlist();
    bindCart();
    bindQuickView();
    bindAI();
    bindSkeletons();
    bindProductPage();
    bindCartPage();
    bindCheckout();
});