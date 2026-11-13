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
| 2 | Browsing, categories, search, filters | Complete (2026-11-12) |
| 3 | Cart persistence, coupons, server totals | Complete (2026-11-12) |
| 4 | Auth + customer account (optional accounts) | Complete (2026-11-12) |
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
| Controllers | `app/Http/Controllers/{Home,Product,Category,Cart,CartItem,CartCoupon,Checkout,Order}Controller.php`; `app/Http/Controllers/Auth/*`; `app/Http/Controllers/Account/*` |
| Models | `app/Models/{User,Category,Brand,Product,ProductVariant,ProductImage,Coupon,Cart,CartItem,CouponRedemption,Address}.php` |
| Enums | `app/Enums/{OrderStatus,PaymentStatus,PaymentMethod,DeliveryMethod,CouponType}.php` |
| Services | `app/Services/Catalog/ProductBrowser.php`; `app/Services/Cart/{CartService,CouponService}.php` |
| Requests | `app/Http/Requests/{Catalog,Cart,Auth,Account}/*.php` |
| Policies | `app/Policies/AddressPolicy.php` |
| Middleware | `app/Http/Middleware/ShareLayoutData.php` |
| Support | `app/Support/{Catalog,ProductPresenter,DemoStorefront,Money}.php` |
| Config | `config/bitmart.php` |
| Migrations | `database/migrations/*_create_{categories,brands,products,product_variants,product_images,coupons,carts,cart_items,coupon_redemptions,addresses}_table.php`; `*_add_phone_to_users_table.php` |
| Seeders | `database/seeders/{DatabaseSeeder,CategorySeeder,BrandSeeder,ProductSeeder,CouponSeeder}.php` |
| Factories | `database/factories/{Category,Brand,Product,ProductVariant,ProductImage,Coupon,Cart,CartItem,Address,User}Factory.php` |
| Views | `resources/views/{home,product,cart,checkout}.blade.php`, `resources/views/products/index.blade.php`, `resources/views/categories/index.blade.php`, `resources/views/auth/*`, `resources/views/account/*`, `resources/views/order/*.blade.php`, `resources/views/partials/*`, `resources/views/components/*` |
| JS | `resources/js/app.js` |
| Tests | `tests/Feature/{StorefrontPagesTest,CatalogDomainTest,CatalogBrowsingTest,CartTest,AuthAccountTest}.php`, `tests/Unit/MoneyTest.php` |

**Planned future paths** (create only when the phase starts): `app/Jobs`, `app/Mail`,
`app/Notifications`, `routes/admin.php`.

**Support class roles:**
- `Catalog` — **seed/demo content source only** (products, demo reviews). Used by
  seeders and `ProductPresenter` for reviews until Phase 8.
- `ProductPresenter` — maps Eloquent `Product` to the arrays/objects the existing
  Blade views expect. Change this before changing product view data contracts.
- `DemoStorefront` — **temporary** order success/failed demo data only. Replaced
  by persisted orders in Phase 5.
- `CartService` — guest/user cart resolution, cart lines, server totals, stock
  checks, coupon application, guest-cart merge, delivery methods.
- `CouponService` — coupon lookup, validity windows, minimum subtotal, usage
  limits, and integer-taka discount calculation.
- `ProductBrowser` — catalog filters, sorts, pagination, and filter options.
- `Money` — integer-taka formatting.

## Data model

**Current tables:** `users`, `categories`, `brands`, `products`,
`product_variants`, `product_images`, `coupons`, `carts`, `cart_items`,
`coupon_redemptions`, `addresses`.

- `users`: `name`, `email`, `phone`, `password`; optional accounts.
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
- `coupons`: `code`, `type`, `value`, `minimum_subtotal`, `maximum_discount`,
  `usage_limit`, `used_count`, `starts_at`, `ends_at`, `is_active`.
- `carts`: `user_id`, `session_id`, `coupon_id`; unique `user_id` and `session_id`.
- `cart_items`: `cart_id`, `product_id`, `product_variant_id`, `quantity`; unique
  `(cart_id, product_id, product_variant_id)`.
- `coupon_redemptions`: `coupon_id`, `user_id`, `session_id`, `order_id`,
  `amount`.
- `addresses`: `user_id`, `label`, `name`, `phone`, `address_line`, `area`,
  `district`, `postal_code`, `is_default`.

**Planned tables:** `orders`, `order_items`, `order_addresses`,
`order_status_histories`, `payments`, `stock_movements`, `reviews`, `wishlists`.

## Request flows

**Home — `GET /`**
`HomeController@index` → `Product::active()` queries (featured / latest / top
rated) → `ProductPresenter::card()` → `home.blade.php` → `x-product-card` →
`x-product-thumb`.

**Product — `GET /products/{slug}`**
`ProductController@show` → `Product::active()->with(category, brand, variants,
images)->firstOrFail()` → `ProductPresenter::detail()` → `product.blade.php`.
Related products = same category, excluding current product.

**Catalog browsing — `GET /products`, `GET /categories`, `GET /categories/{slug}`**
`ProductController@index` / `CategoryController@show` → `ProductIndexRequest` →
`ProductBrowser::paginate()` (filters, sort, `withAvailableStock`) →
`ProductPresenter::card()` → `products/index.blade.php`. Category pages force the
category filter. `CategoryController@index` lists categories/brands with counts.

**Cart — `GET /cart`, JSON `/cart/items`, `/cart/coupon`**
`CartController@index` → `CartService::current(false)` / `lines()` / `summary()` →
`cart.blade.php`. `CartItemController` adds/updates/removes items and returns
`{items, summary, count}`. `CartCouponController` applies/removes coupons and
returns the same shape plus `message`. All price, stock, discount, delivery, and
total values are server-computed. JS updates the DOM from these responses.

**Checkout — `GET /checkout`**
`CheckoutController@index` → `CartService::current(false)` / `lines()` /
`summary()` / `deliveryMethods()` → `checkout.blade.php`. Empty carts redirect to
`cart.index`. Order creation is still Phase 5; online payment is disabled until
SSLCommerz is integrated.

**Auth + account — `/login`, `/register`, `/forgot-password`, `/reset-password`, `/account/*`**
Form Requests validate input; `AuthenticatedSessionController` and
`RegisteredUserController` regenerate the session and merge the guest cart into the
customer cart. Account profile/password/address writes are authorized by
`AddressPolicy`; the first address becomes default.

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
| Cart/checkout totals | `config/bitmart.php` + `CartService` + `CouponService` |
| Categories/brands | model + seeder + `ShareLayoutData` + header/nav |
| Auth/account | `routes/web.php` + `Auth/*` / `Account/*` controllers + requests + views |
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

## Engineering quality (required)

Write this as production code, not a demo. Future agents must:

- Prefer fresh, clear implementations over patching legacy demo code in place.
- Apply SOLID, DRY, KISS, and single responsibility. Reuse services, Form Requests,
  policies, presenters, and Blade components instead of copy-paste.
- Keep controllers thin: validation in Form Requests, business rules in services,
  authorization in policies, presentation mapping in presenters.
- Keep one source of truth for money, stock, coupons, delivery, and totals.
- Validate every write path, authorize every ownership boundary, and never trust
  client-submitted prices, totals, discounts, or stock.
- Remove dead/demo code when replacing it; leave every touched area cleaner.
- Add or update focused Pest tests for behavior changes; run Pint and the relevant
  test suite before finishing.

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
- **2026-11-12** — Phase 2 complete: `ProductBrowser`, `ProductIndexRequest`,
  product/category controllers, `products/index` + `categories/index` views,
  dynamic category/brand nav via `ShareLayoutData`, and `Product::withAvailableStock`.
- **2026-11-12** — Phase 3 complete: persisted guest/user carts, cart items,
  coupons/redemptions, server totals, delivery methods, guest-cart merge, JSON
  cart endpoints, and server-driven cart UI/JS.
- **2026-11-12** — Phase 4 complete: optional account registration/login/logout,
  password reset, profile/password updates, address CRUD/default handling,
  `AddressPolicy`, account views, and login throttling.
- **2026-11-12** — Verified: `php artisan test --compact` green (35 tests, 166
  assertions), `vendor/bin/pint --dirty` passed, `npm run build` passed, and
  `route:list` exposes 33 application routes.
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
