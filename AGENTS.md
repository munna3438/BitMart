<bitmart-design-phase>
# BitMart — Design Process (READ FIRST, keep current)

This is the master record of BitMart's design phase. Before any UI work, read
`docs/design/bitmart-design-system.md` (the single source of truth) and this section.
Whenever the user changes ANY design decision, update BOTH this section and the
design doc immediately, then update the change log.

## Where we are

- **Phase 1 — Design System: ✅ complete** (v1.0).
- **Phase 2 — Visual direction mock: ✅ storefront built.** Built in the current
  Laravel + Tailwind v4 stack (Blade) so it's viewable now; translates to
  Next.js/Tailwind/shadcn later without redesign.
- Design system source of truth: `docs/design/bitmart-design-system.md`.
- **Pages that exist:** home `/`, product `/products/{slug}`, cart `/cart`,
  checkout `/checkout`, order success `/order/success`, order failed `/order/failed`.
  Admin and account pages are NOT created yet.

## Design intent (always re-read full doc for details)

- **Product:** BitMart — modern, premium, trustworthy Bangladesh-focused e-commerce.
- **Core identity:** fresh emerald (`#047857`) primary; warm-green neutrals; single
  confined indigo AI accent (`#4F46E5`). AI is a natural shopping layer — never an AI-demo look.
- **Principles:** simplicity, trust (no fake stats/reviews/badges), fast feeling,
  mobile-first, familiar funnel + subtle AI innovation.
- **Rules to never violate:**
  - No large "AI POWERED" banners, neon/purple gradients, bots, or ChatGPT-style UI.
  - AI copy is the approved set only (e.g. `Search products or ask BitMart AI…`, `Picked for you`).
  - White text must sit on `primary-700`+, never `primary-600` (contrast gate).
  - Bangladesh content: `৳` BDT, realistic products (T-Shirt ৳890, Kurti ৳1,490, Sneakers ৳2,350).
  - Payments shown only if actually integrated (bKash, Nagad, Card, COD — never implied).
- **Tech direction:** React + Next.js + Tailwind v4 + shadcn/ui + Lucide icons
  (current repo is Laravel + Tailwind v4; tokens map 1:1 to `@theme`).

## Roadmap

1. Design system (tokens, colors, typography, spacing, radius, shadows, components,
   product card, nav, AI language, trust, responsive, motion, a11y) — DONE, v1.0.
2. Visual direction mock — signature page (home) + storefront pages — DONE (Blade).
   Pages: `resources/views/{home,product,cart,checkout}.blade.php`,
   `resources/views/order/{success,failed}.blade.php`; shared components in
   `resources/views/components/*`; demo data in `app/Support/Catalog.php`.
3. Implementation (Next.js + Tailwind + shadcn pages & flows).
4. AI features layered onto the existing visual language.

## Storefront build notes (Phase 2)

- Routes: `/` (`home`), `/products/{slug}` (`products.show`), `/cart` (`cart.index`),
  `/checkout` (`checkout.index`), `/order/success` (`order.success`),
  `/order/failed` (`order.failed`) — see `routes/web.php`.
- Demo data is static in `app/Support/Catalog.php` (7 products, cart, order); no
  models or database writes yet. Orders are not persisted — checkout redirects to the
  success page after client-side validation.
- Shared components: `x-product-thumb`, `x-breadcrumb`, `x-order-summary`,
  `x-form-field`, `x-form-select`; `x-product-card` supports `:href`.
- Interactive behaviour lives in `resources/js/app.js`: PDP colour/size/qty + tabs,
  cart qty/remove/coupon (`EID2026`, `BITMART10` = 10% off) with live totals,
  checkout delivery/payment selection + validation, free delivery over ৳2,000.
- Totals hooks: `data-summary="subtotal|delivery|discount|total"` and
  `data-summary-discount-row`; selection hooks: `data-color-option`,
  `data-size-option`, `data-delivery-option`, `data-payment-option`,
  `data-payment-panel`.
- Tests: `tests/Feature/StorefrontPagesTest.php` (Pest).

## Home page build notes (Phase 2)

- Route `/` → `HomeController@index` → `home.blade.php`.
- Homepage interactions are vanilla JS in `resources/js/app.js`: smart search panel,
  mobile search overlay, category drawer, add-to-cart + toast + counters, wishlist
  toggle, quick view sheet, AI assistant sheet (`data-ai-trigger` / `data-ai-prompt`
  buttons), skeleton loading on product grids, prompt → canned AI reply.
- Product images are icon placeholders in Tailwind tints (design mock stage — no CDN
  images yet); `x-icon` component renders lucide-style inline SVGs.
- Build via DDEV: `ddev npm run build` (Node 24 in container).

## Keep updated when the user changes anything

When the user says something changes (colors, fonts, spacing, copy, phase progress,
new components, AI behavior), update: (1) this section's status/notes, (2)
`docs/design/bitmart-design-system.md` relevant token/component, and (3) the
Change Log in the doc. Confirm to the user that the design record is updated.
</bitmart-design-phase>

<bitmart-backend-phase>
# BitMart — Backend Process (READ FIRST, keep current)

This is the master record of the backend build. **Before any backend task:**
1. Read this section.
2. Read the `Code map` and `Request flows` entry for the area you will touch.
3. Read every file named in that entry.
4. Check the `Phase status` table and the `Change Log`.

**After completing any task or changing any decision:** update the phase status,
the relevant flow/map entry, and the Change Log below. Never leave this section
describing stale behavior.

## Locked decisions

- Guest checkout with **optional** customer accounts.
- Admin panel is **custom Blade** (no Filament dependency).
- Payments: COD first; **SSLCommerz is the only online gateway** (bKash/Nagad/card
  are reached through SSLCommerz, not direct integrations).
- AI features are **Phase 11**; keep the rules-based fallback until then.
- Single-vendor catalog with size/color variants.
- Money is **integer taka** (BD prices are whole taka). Format with
  `App\Support\Money::format()`; never use floats for stored money.
- The server is authoritative for price, discount, stock, delivery, and totals.
- UI stays Blade + Tailwind v4. JS calls JSON endpoints for cart/checkout/AI.
- Every new UI page must follow `docs/design/bitmart-design-system.md`.

## Phase status

| Phase | Scope | Status |
|---|---|---|
| 0 | Foundations: config, enums, money helper | Complete (2026-11-09) |
| 1 | Catalog domain: categories, brands, products, variants, images | Complete (2026-11-09) |
| 2 | Browsing, categories, search, filters | Pending |
| 3 | Cart persistence, coupons, server totals | Pending |
| 4 | Auth + customer account (optional accounts) | Pending |
| 5 | Checkout + order creation | Pending |
| 6 | Payments: COD + SSLCommerz | Pending |
| 7 | Inventory, fulfillment, order lifecycle | Pending |
| 8 | Reviews, ratings, wishlist | Pending |
| 9 | Custom Blade admin | Pending |
| 10 | Notifications: email/SMS | Pending |
| 11 | AI shopping layer | Pending |
| 12 | Hardening, performance, deployment | Pending |

## Code map (current)

| Area | Path |
|---|---|
| Routes | `routes/web.php` |
| Controllers | `app/Http/Controllers/{Home,Product,Cart,Checkout,Order}Controller.php` |
| Models | `app/Models/{User,Category,Brand,Product,ProductVariant,ProductImage}.php` |
| Enums | `app/Enums/{OrderStatus,PaymentStatus,PaymentMethod,DeliveryMethod,CouponType}.php` |
| Support | `app/Support/{Catalog,ProductPresenter,DemoStorefront,Money}.php` |
| Config | `config/bitmart.php` |
| Migrations | `database/migrations/*_create_{categories,brands,products,product_variants,product_images}_table.php` |
| Seeders | `database/seeders/{DatabaseSeeder,CategorySeeder,BrandSeeder,ProductSeeder}.php` |
| Factories | `database/factories/{Category,Brand,Product,ProductVariant,ProductImage}Factory.php` |
| Views | `resources/views/{home,product,cart,checkout}.blade.php`, `resources/views/order/*.blade.php`, `resources/views/components/*` |
| JS | `resources/js/app.js` |
| Tests | `tests/Feature/{StorefrontPagesTest,CatalogDomainTest}.php`, `tests/Unit/MoneyTest.php` |

**Planned future paths** (create only when the phase starts): `app/Services`,
`app/Http/Requests`, `app/Policies`, `app/Jobs`, `app/Mail`, `app/Notifications`,
`app/Http/Middleware`, `routes/admin.php`.

**Support class roles:**
- `Catalog` — **seed/demo content source only** (products, demo reviews). Used by
  seeders and `ProductPresenter` for reviews until Phase 8.
- `ProductPresenter` — maps Eloquent `Product` to the arrays/objects the existing
  Blade views expect. Change this before changing product view data contracts.
- `DemoStorefront` — **temporary** cart/order demo data for the design pages.
  Replaced by `CartService` (Phase 3) and `CheckoutService`/orders (Phase 5).
- `Money` — integer-taka formatting.

## Data model

**Current tables:** `users`, `categories`, `brands`, `products`,
`product_variants`, `product_images`.

- `categories`: `parent_id`, `name`, `slug`, `icon`, `image`, `sort_order`,
  `is_active`.
- `brands`: `name`, `slug`, `logo`.
- `products`: `category_id`, `brand_id`, `name`, `slug`, `sku`,
  `short_description`, `description`, `price`, `compare_at_price`, `badge`,
  `icon`, `tint`, `delivery_days`, `delivery_note`, `cod_available`, `specs`,
  `highlights`, `rating_avg`, `rating_count`, `is_featured`, `is_active`,
  `published_at`, soft deletes.
- `product_variants`: `product_id`, `sku`, `size`, `color`, `price_override`,
  `stock`, `is_active`; unique `(product_id, size, color)`.
- `product_images`: `product_id`, `path`, `alt`, `sort_order`, `is_primary`.

**Planned tables:** `carts`, `cart_items`, `coupons`, `coupon_redemptions`,
`addresses`, `orders`, `order_items`, `order_addresses`, `order_status_histories`,
`payments`, `stock_movements`, `reviews`, `wishlists`.

## Request flows

**Home — `GET /`**
`HomeController@index` → `Product::active()` queries (featured / latest / top
rated) → `ProductPresenter::card()` → `home.blade.php` → `x-product-card` →
`x-product-thumb`.

**Product — `GET /products/{slug}`**
`ProductController@show` → `Product::active()->with(category, brand, variants,
images)->firstOrFail()` → `ProductPresenter::detail()` → `product.blade.php`.
Related products = same category, excluding current product.

**Cart — `GET /cart` (temporary)**
`CartController@index` → `DemoStorefront::cart()` / `summary()` → `cart.blade.php`.
Phase 3 replaces this with `CartService` + `carts`/`cart_items`; all totals become
server-computed.

**Checkout — `GET /checkout` (temporary)**
`CheckoutController@index` → `DemoStorefront::cart()` / `summary()` /
`districts()` → `checkout.blade.php`. Phase 5 replaces this with `CheckoutService`
+ `orders`/`order_items` + Form Requests.

**Order success/failed (temporary)**
`OrderController` → `DemoStorefront::order()` → `order/*.blade.php`. Phase 5 loads
a real persisted order by number.

**Planned payment flow:** checkout → create order (pending) → redirect to
SSLCommerz → callback/IPN verified → update `payments` → update order
`payment_status`/`status` → notify.

**Planned admin flow:** `/admin` → admin middleware → Blade CRUD resources →
policies → audit/status history.

**Planned AI flow:** `POST /ai/chat` → `AiShoppingService` → catalog search
tool/filters → safe response → fallback to rules when disabled/unavailable.

## Where to change what

| Task | Start here |
|---|---|
| Add/change product fields | migration → `Product` → `ProductPresenter` → views/seeder |
| Home sections | `HomeController@index` + `home.blade.php` |
| Product page data | `ProductPresenter::detail()` + `product.blade.php` |
| Cart/checkout totals | `config/bitmart.php` + `DemoStorefront` now; services later |
| Categories/brands | model + seeder + header/nav view composer (Phase 2) |
| Seed data | `app/Support/Catalog.php` + `database/seeders/*` |
| Design tokens/copy | `docs/design/bitmart-design-system.md` + `resources/css/app.css` |
| Tests | `tests/Feature/*` (Pest, `RefreshDatabase`, seed catalog) |

## Conventions

- Use `php artisan make:*` to create classes; follow sibling file style.
- Writes use Form Requests; business logic lives in services; authorization in
  policies; states use backed enums.
- Store money as integer taka. Round only at presentation boundaries.
- Eager-load relationships; avoid N+1. Add DB indexes for filters/sorts.
- Feature tests use `RefreshDatabase`; seed the catalog when asserting storefront
  pages. Use factories for isolated model tests.
- Run Pint on changed PHP files and the narrowest relevant Pest tests.
- Never trust client-submitted prices, totals, discounts, or stock.

## Commands (DDEV)

```sh
ddev start
ddev artisan migrate:fresh --seed
ddev artisan test --compact
ddev exec vendor/bin/pint --dirty --format agent
ddev npm run build
ddev artisan route:list
```

## Change Log

- **2026-11-09** — Backend plan recorded. Locked decisions: optional accounts,
  custom Blade admin, SSLCommerz only, AI Phase 11, single-vendor variants,
  integer taka.
- **2026-11-09** — Phase 0 complete: `config/bitmart.php`, state enums,
  `Money` helper.
- **2026-11-09** — Phase 1 complete: catalog migrations/models/factories/seeders;
  home + product pages are DB-backed; `ProductPresenter` and temporary
  `DemoStorefront` added; catalog tests added.
- **2026-11-09** — Phase 0 + 1 verified: full suite green (14 tests, 50
  assertions); DDEV `migrate:fresh --seed` seeds 5 categories, 4 brands, 8
  products, 82 variants, 8 images; all six storefront routes return 200.
  `ProductPresenter::card()` now exposes both `original` (home cards) and
  `originalPrice` (cart/related cards) for view compatibility.
</bitmart-backend-phase>
<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>
