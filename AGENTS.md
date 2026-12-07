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
  Customer account/order pages and the custom Blade admin (`/admin/*`) exist from
  the backend phase.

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
- Payments: COD and **SSLCommerz** (cards, internet banking, mobile banking such as bKash, Nagad, Rocket via SSLCommerz gateway).
- In-app interactive sandbox payment page for SSLCommerz with full test actions (success, failure, cancel).
- Printable and downloadable tax invoice (`/orders/{number}/invoice`) and interactive order tracking flow on order success and account order pages.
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
| 5 | Checkout + order creation | Complete (2026-11-13) |
| 6 | Payments: COD + SSLCommerz | Complete (2026-11-13) |
| 7 | Inventory, fulfillment, order lifecycle | Complete (2026-11-13) |
| 8 | Reviews, ratings, wishlist | Complete (2026-11-14) |
| 9 | Custom Blade admin | Complete (2026-11-14) |
| 10 | Notifications: email/SMS | Complete (2026-11-14) |
| 11 | AI shopping layer | Complete (2026-11-14) |
| 12 | Hardening, performance, deployment | Complete (2026-11-14) |
| 13 | Advanced dashboard & business reporting | Complete (2026-11-16) |

## Code map (current)

| Area | Path |
|---|---|
| Routes | `routes/web.php`, `routes/admin.php` |
| Controllers | `app/Http/Controllers/{Home,Product,Category,Cart,CartItem,CartCoupon,Checkout,Order,Payment,Sslcommerz,ProductReview,Wishlist,Ai}Controller.php`; `app/Http/Controllers/Auth/*`; `app/Http/Controllers/Account/*`; `app/Http/Controllers/Admin/{Dashboard,Order,Customer,Product,ProductImage,ProductVariant,Category,Brand,Coupon,Review,Analytics,Report}Controller.php`; shared `Concerns/AuthorizesOrders.php` |
| Models | `app/Models/{User,Branch,Category,Brand,Product,ProductVariant,ProductImage,Coupon,Cart,CartItem,CouponRedemption,Address,Order,OrderItem,OrderAddress,OrderStatusHistory,Payment,StockMovement,Review,Wishlist}.php` |
| Enums | `app/Enums/{OrderStatus,PaymentStatus,PaymentMethod,DeliveryMethod,StockMovementType,CouponType,ReviewStatus}.php` |
| Services | `app/Services/Catalog/{ProductBrowser,CatalogImageService}.php`; `app/Services/Cart/{CartService,CouponService}.php`; `app/Services/Orders/{OrderService,OrderLifecycleService,OrderNumberGenerator}.php`; `app/Services/Inventory/InventoryService.php`; `app/Services/Payments/{PaymentService,SslcommerzGateway}.php`; `app/Services/Reviews/ReviewService.php`; `app/Services/Wishlist/WishlistService.php`; `app/Services/Notifications/{OrderNotifier,Sms/LogSmsGateway,Sms/HttpSmsGateway}.php`; `app/Services/Ai/{AiShoppingService,ConversationStore,RulesBasedResponder,IntentParser,Gemini/GeminiSalesAgent,Providers/NullProvider,Providers/GeminiProvider,Tools/CatalogSearchTool,Tools/SalesAgentTools}.php`; `app/Services/Reports/{DashboardMetricsService,BusinessReportService}.php` |
| Contracts | `app/Contracts/Sms/SmsGateway.php`; `app/Contracts/Ai/AiProvider.php` |
| Notifications | `app/Notifications/{OrderPlacedNotification,OrderStatusUpdatedNotification,NewOrderPlacedNotification}.php`; channel `app/Notifications/Channels/SmsChannel.php`; contract `app/Contracts/Sms/SmsGateway.php`; `app/Support/Sms/SmsMessage.php` |
| Requests | `app/Http/Requests/{Catalog,Cart,Checkout,Auth,Account,Review,Admin,Ai}/*.php` |
| Policies | `app/Policies/{AddressPolicy,OrderPolicy}.php` |
| Middleware | `app/Http/Middleware/{ShareLayoutData,EnsureUserIsAdmin,SetSecurityHeaders}.php` |
| Support | `app/Support/{Catalog,ColorPalette,ProductPresenter,OrderPresenter,Money}.php`; `app/Support/Ai/AiReply.php` |
| Config | `config/bitmart.php` (`delivery`, `districts`, `order_prefix`, `payments.sslcommerz`, `notifications`, `ai`) |
| Migrations | `database/migrations/*_create_{categories,brands,products,product_variants,product_images,coupons,carts,cart_items,coupon_redemptions,addresses,orders,order_addresses,order_items,order_status_histories,payments,stock_movements,reviews,wishlists}_table.php`; `*_add_phone_to_users_table.php`; `*_add_is_admin_to_users_table.php` |
| Seeders | `database/seeders/{DatabaseSeeder,BranchSeeder,CategorySeeder,BrandSeeder,ProductSeeder,CouponSeeder,AdminUserSeeder}.php` |
| Factories | `database/factories/{Branch,Category,Brand,Product,ProductVariant,ProductImage,Coupon,Cart,CartItem,Address,User,Order,OrderItem,Payment,Review,Wishlist}Factory.php` |
| Views | `resources/views/{home,product,cart,checkout}.blade.php`, `resources/views/products/index.blade.php`, `resources/views/categories/index.blade.php`, `resources/views/auth/*`, `resources/views/account/*`, `resources/views/order/*.blade.php`, `resources/views/admin/*`, `resources/views/partials/*`, `resources/views/components/*` |
| JS | `resources/js/app.js` |
| Tests | `tests/Feature/{StorefrontPagesTest,CatalogDomainTest,CatalogBrowsingTest,CartTest,AuthAccountTest,CheckoutOrderTest,PaymentTest,OrderLifecycleTest,ReviewTest,WishlistTest,AdminTest,NotificationTest,AiChatTest,GeminiSalesAgentTest,BusinessReportingSchemaTest}.php`, `tests/Unit/MoneyTest.php`, `tests/Unit/Ai/{IntentParserTest,CatalogSearchToolTest,ConversationStoreTest}.php` |

**Planned future paths** (create only when the phase starts): `app/Jobs`.

**Support class roles:**
- `Catalog` — **seed content source only** (products). Used by seeders.
- `ProductPresenter` — maps Eloquent `Product` to the arrays/objects the existing
  Blade views expect. Change this before changing product view data contracts.
- `OrderPresenter` — maps a persisted `Order` (items, address, payments, status
  history) to the array shape used by `order/*` and account order views.
- `OrderService` — the checkout transaction: coupon revalidation, order/items/
  address/history creation, stock commit, coupon redemption, payment record,
  optional address save, cart clear.
- `OrderLifecycleService` — validated status transitions, timestamps, history,
  and stock release on cancel/return.
- `OrderNumberGenerator` — turns the temporary insert UUID into
  `BM-{YEAR}-{000123}` (config `order_prefix`).
- `InventoryService` — sale/restore/adjustment stock movements and idempotent
  restoration.
- `PaymentService` — payment records, online payment start/retry, paid/failed
  handling; `SslcommerzGateway` — HTTP initiate/validate/amount matching.
- `CartService` — guest/user cart resolution, cart lines, server totals, stock
  checks, coupon application, guest-cart merge, delivery methods.
- `CouponService` — coupon lookup, validity windows, minimum subtotal, usage
  limits, and integer-taka discount calculation.
- `ProductBrowser` — catalog filters, sorts, pagination, and filter options.
- `ReviewService` — review eligibility (delivered order), one review per
  user/product, submit/approve/reject, and rating recalculation.
- `WishlistService` — auth-only add/remove/toggle and listing.
- `OrderNotifier` — dispatches order-placed/status-change notifications to the
  customer (mail + optional SMS) and the admin (mail), gated by config.
- `SmsChannel` / `SmsGateway` — custom notification channel; `LogSmsGateway`
  (default) or `HttpSmsGateway` (config `bitmart.notifications.sms.driver`).
- `AiShoppingService` — AI layer orchestrator: conversation history + intent parsing +
  provider interpretation (or zero-cost rules fallback) + catalog grounding + product card presentation.
- `IntentParser` — regex and token intent parser (budget, keyword/category terms, gift, occasion, price sorting).
- `CatalogSearchTool` — sole bridge between AI layer and product catalog; wraps `ProductBrowser` with in-stock and structured filters.
- `RulesBasedResponder` — grounded natural language copy generator and contextual suggestions.
- `ConversationStore` — in-session short turn memory per surface.
- `SetSecurityHeaders` — middleware enforcing security headers (X-Frame-Options, X-Content-Type-Options, Referrer-Policy, X-XSS-Protection).
- `Money` — integer-taka formatting.

## Data model

**Current tables:** `users`, `categories`, `brands`, `products`,
`product_variants`, `product_images`, `coupons`, `carts`, `cart_items`,
`coupon_redemptions`, `addresses`, `orders`, `order_addresses`, `order_items`,
`order_status_histories`, `payments`, `stock_movements`, `reviews`,
`wishlists`.

- `users`: `name`, `email`, `phone`, `password`; optional accounts.
- `categories`: `parent_id`, `name`, `slug`, `icon`, `image`, `sort_order`,
  `is_active`.
- `brands`: `name`, `slug`, `logo`.
- `products`: `category_id`, `brand_id`, `name`, `slug`, `sku`,
  `short_description`, `description`, `price`, `compare_at_price`, `badge`,
  `icon`, `tint`, `delivery_days`, `delivery_note`, `cod_available`, `specs`,
  `highlights`, `rating_avg`, `rating_count`, `is_featured`, `is_active`,
  `published_at`, soft deletes.
- `product_variants`: `product_id`, `sku`, `size`, `color`, `color_hex`, `price_override`,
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
- `orders`: `number` (`BM-YYYY-000123`), `user_id`, `guest_token`, `status`,
  `payment_status`, `payment_method`, `delivery_method`, `currency`, `subtotal`,
  `discount`, `delivery_charge`, `total`, `coupon_id`, `coupon_code`,
  customer name/email/phone, `note`, `carrier`, `tracking_number`, lifecycle
  timestamps (`placed_at` … `returned_at`).
- `order_items`: `order_id`, nullable `product_id`/`product_variant_id`, name,
  slug, sku, size, color, `unit_price`, `quantity`, `line_total`, display
  icon/tint/image. Snapshots survive catalog changes.
- `order_addresses`: `order_id`, `type` (unique per order), name, phone,
  address line, area, district, postal code.
- `order_status_histories`: `order_id`, `status`, `note`, `user_id`.
- `payments`: `order_id`, `method`, `gateway`, `status`, `amount`, `currency`,
  unique `transaction_id`, `gateway_transaction_id`, JSON `payload`,
  `paid_at`/`failed_at`.
- `stock_movements`: product/variant/order/user, `type` (`sale`/`restore`/
  `adjustment`), signed `quantity`, `stock_after`, `reason`.
- `reviews`: `product_id`, `user_id`, nullable `order_id`, `rating`, `title`,
  `body`, `status` (`pending`/`approved`/`rejected`), `approved_at`; unique
  `(user_id, product_id)`.
- `wishlists`: `user_id`, `product_id`; unique `(user_id, product_id)`.

**Planned tables:** none.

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

**Checkout — `GET /checkout`, `POST /checkout`**
`CheckoutController@index` → `CartService::current(false)` / `lines()` /
`summary()` / `deliveryMethods()` → `checkout.blade.php`. Empty carts redirect to
`cart.index`; online payment is shown only when `payments.sslcommerz.enabled`.
`CheckoutController@store` → `StoreOrderRequest` → `OrderService::place()`.
Placement revalidates the coupon, creates the order (`TMP-{uuid}` then
`BM-{YEAR}-{000123}`), items, shipping address and status history, commits stock,
records the coupon redemption and a pending `payments` row, optionally saves the
customer address, and clears the cart. The session stores `last_order_number`
plus `orders.{number}` guest access. COD redirects to `order.success`; SSLCommerz
redirects to the gateway or to `order.failed` on setup failure.

**Auth + account — `/login`, `/register`, `/forgot-password`, `/reset-password`, `/account/*`**
Form Requests validate input; `AuthenticatedSessionController` and
`RegisteredUserController` regenerate the session and merge the guest cart into the
customer cart. Account profile/password/address writes are authorized by
`AddressPolicy`; the first address becomes default. `Account/OrderController` lists
the customer's orders, shows status/timeline detail (`OrderPolicy::view`), and
cancels eligible orders (`OrderPolicy::cancel`).

**Order pages — `GET /orders/{number}/success`, `GET /orders/{number}/failed`**
`OrderController` → `AuthorizesOrders` (owner, guest-token session entry, or
`last_order_number`) → `OrderPresenter::detail()` → `order/*.blade.php`. A
non-owner or unknown guest gets a 404.

**Payments — `POST /orders/{number}/pay`, `/payments/sslcommerz/*`**
`PaymentService::startOnlinePayment()` reuses or creates a pending SSLCommerz
payment, calls `SslcommerzGateway::initiate()`, and returns the gateway URL.
`SslcommerzController` success/IPN callbacks validate `val_id` through the
SSLCommerz validation API, match amount/currency, then `markPaid()` (payment paid,
order payment_status paid, pending order confirmed). Fail/cancel callbacks and
validation errors call `markFailed()`, leaving the pending order retryable. Callback
routes are CSRF-exempt in `bootstrap/app.php`.

**Inventory + order lifecycle**
`OrderService` calls `InventoryService::commitSale()` inside the placement
transaction; each line writes a signed `stock_movements` sale row.
`OrderLifecycleService` enforces `OrderStatus` transitions, timestamps, history,
carrier/tracking, and releases stock on cancel/return. Restoration is idempotent:
an order is only restored once even if cancel is called again. After commit,
placement and status changes dispatch customer/admin notifications via
`OrderNotifier` (`DB::afterCommit`).

**Reviews + wishlist — `POST /products/{slug}/reviews`, `/wishlist`**
`ProductReviewController@store` → `StoreReviewRequest` → `ReviewService::submit()`
(requires a delivered order containing the product, one review per user/product;
new reviews are `pending`). Approved reviews are loaded by `ProductController@show`
and rendered in `product.blade.php`. `WishlistController` (auth-only) toggles via
`WishlistService`; the header count and `account.wishlist` grid are driven from
`ShareLayoutData` and `resources/js/app.js` (JSON toggle).

**Admin — `/admin/*` (custom Blade, `admin` middleware)**
`EnsureUserIsAdmin` gates every route in `routes/admin.php` (loaded in
`bootstrap/app.php`). `Admin/DashboardController` summarises activity;
`Admin/OrderController` filters orders and applies validated `OrderStatus`
transitions through `OrderLifecycleService`; `Admin/ProductController` +
`Admin/ProductVariantController` manage catalog and stock;
`Admin/{Category,Brand,Coupon}Controller` manage taxonomy/promos;
`Admin/CustomerController` lists customers and lifetime spend;
`Admin/ReviewController` approves/rejects reviews (ratings recalculated).
Admins are seeded by `AdminUserSeeder` from `ADMIN_EMAIL`/`ADMIN_PASSWORD`.

**Notifications**
`OrderNotifier` sends `OrderPlacedNotification` (customer mail + optional SMS),
`NewOrderPlacedNotification` (admin mail), and `OrderStatusUpdatedNotification`
(customer mail + optional SMS) through on-demand routes. SMS uses the custom
`SmsChannel` + `SmsGateway` binding (`LogSmsGateway` default, `HttpSmsGateway`
when `bitmart.notifications.sms.driver=http`). Mail/SMS are toggled by
`bitmart.notifications.mail` and `bitmart.notifications.sms.enabled`.

**AI shopping layer — `POST /ai/chat`**
`AiController@chat` (throttled by `throttle:ai` RateLimiter, ~30/min per user/IP) → `AiChatRequest`
(validates `message`, optional `surface` [assistant|search|product], optional `product` slug) →
`AiShoppingService::chat()`. When `bitmart.ai.provider` is `gemini` and configured, calls `GeminiSalesAgent`
using Google Gemini API (`gemini-2.5-flash`), with exact persona instructions and registered tools:
`search_products(query, max_price)`, `calculate_delivery(district)`, `create_order(...)`, and
`track_order(order_identifier)` (real-time order lookup by number or customer phone number).
When user is on a product page, `AiShoppingService` eagerly injects a rich snapshot into the prompt
(`[ACTIVE PRODUCT CONTEXT: ID=..., Name=..., Price=..., Variants=...]`), enabling zero-friction
contextual ordering (e.g. "ei product order kore deu", "eta order koro").
If COD, creates order in DB, commits inventory stock, and returns order number. If online payment, initiates
SSLCommerz gateway session and returns `sslcommerz_payment_url` for automatic browser redirect. Conversation
history is maintained across turns via `ConversationStore`. If Gemini API is unconfigured, offline, or returns null,
transparently falls back to `IntentParser` + `CatalogSearchTool` + `RulesBasedResponder`. Front-end `resources/js/app.js`
renders real catalog product cards, maintains conversation history in the sheet, supports 3-state window modes
(Compact, Expanded Pro Copilot, and Minimized floating bubble with state preservation), formats rich Markdown
(bold, italic, list parsing, currency badges), renders an interactive Order Success Receipt Card (with direct invoice
links and live order tracking triggers), provides Web Speech API voice input (`bn-BD` / `en-US`), and automatically
redirects to `sslcommerz_payment_url` when online payment is initiated.

**Hardening, performance & deployment**
`SetSecurityHeaders` middleware enforces `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`,
`X-XSS-Protection: 1; mode=block`, and `Referrer-Policy: strict-origin-when-cross-origin`. Production
caching verified (`config:cache`, `route:cache`, `view:cache`). Health check route `/up`. DB query
performance safeguarded by compound indexes on foreign keys and frequently queried status/filter columns.

## Where to change what

| Task | Start here |
|---|---|
| Add/change product fields | migration → `Product` → `ProductPresenter` → views/seeder |
| Home sections | `HomeController@index` + `home.blade.php` |
| Product page data | `ProductPresenter::detail()` + `product.blade.php` |
| Cart/checkout totals | `config/bitmart.php` + `CartService` + `CouponService` |
| Checkout/order creation | `StoreOrderRequest` + `OrderService` + `OrderPresenter` |
| Payments/SSLCommerz | `PaymentService` + `SslcommerzGateway` + `SslcommerzController` + config/env |
| Order status/inventory | `OrderStatus` + `OrderLifecycleService` + `InventoryService` |
| Reviews/ratings | `ReviewStatus` + `ReviewService` + `ProductReviewController` + `product.blade.php` |
| Wishlist | `WishlistService` + `WishlistController` + `ShareLayoutData` + `resources/js/app.js` |
| Admin panel | `routes/admin.php` + `Admin/*` controllers/requests/views + `EnsureUserIsAdmin` |
| Notifications (mail/SMS) | `OrderNotifier` + `app/Notifications/*` + `SmsChannel`/`SmsGateway` + `config/bitmart.php` |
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

- **2026-12-07** — Product & category image uploads, PDP gallery/zoom, and exact variant colour swatches:
  - Added `CatalogImageService` (`app/Services/Catalog/CatalogImageService.php`) and `Admin\ProductImageController` (`routes/admin.php`) for uploading primary + sub-images (`images[]`), switching primary image, deleting images with automatic primary promotion, and uploading/removing category images on the `public` storage disk (`storage:link` connected).
  - Updated `admin/products/form.blade.php`, `admin/products/index.blade.php`, `admin/categories/form.blade.php`, and `admin/categories/index.blade.php` with live previews, queued sub-image removal, and category thumbnails; updated `ShareLayoutData`, `home.blade.php`, `categories/index.blade.php`, and `partials/header.blade.php` to display uploaded category images.
  - Added `color_hex` column to `product_variants` (`2026_12_07_055440_add_color_hex_to_product_variants_table.php`), `App\Support\ColorPalette`, and admin `<input type="color">` + quick-pick presets in `admin/products/form.blade.php`; updated `ProductPresenter::detail()` and `product.blade.php` so colour circles render exact colour swatches instead of index-based fallbacks.
  - Upgraded `product.blade.php` and `resources/js/app.js` (`bindProductGallery`) with real multi-image gallery switching, desktop hover zoom, and a clean lightbox zoom modal with 2x zoom/pan and keyboard/arrow navigation.

- **2026-12-04** — Fixed manual checkout, online payment, and AI chat order issues:
  - Caught mail/SMS transport exceptions inside `OrderNotifier` (`orderPlaced` and `statusChanged`) so manual checkout (`OrderService::place`) and SSLCommerz confirmation (`OrderLifecycleService::confirm`) never crash with 500 errors when SMTP (`127.0.0.1:1025`) is unavailable; explicitly set `payment_status` to `PaymentStatus::Pending` on `OrderService::place`.
  - Normalized `+8801...`/`8801...` mobile numbers in `StoreOrderRequest::digits()`, fixed `resources/js/app.js` `bindCheckout` (`showError` selector `[data-error="${field.name}"]`, BD phone regex, `<select>` `change` listener, form `submit` validation), and preserved `old('delivery_method')` in `checkout.blade.php`.
  - Defaulted `ProductPresenter::detail()` and `product.blade.php` to the first active in-stock variant (`defaultSize`/`defaultColor`).
  - Hardened `SslcommerzGateway::initiate` sandbox fallback when sandbox API returns non-SUCCESS, moved `SalesAgentTools::createOrder` online payment initiation outside `DB::transaction` with `RuntimeException` handling, fixed `OrderItem` `product_name` in `SalesAgentTools::trackOrder`, fixed `setCartCount` and `Awaiting Payment` receipt state in `resources/js/app.js`, and added multi-tool-call handling in `GeminiSalesAgent`.

- **2026-11-26** — Upgraded AI Chatbot to full AI Sales & Order Agent using Google Gemini API (`gemini-2.5-flash`):
  Implemented `GeminiSalesAgent` with the exact system instruction persona, multi-turn tool execution loop,
  and registered 3 database-grounded tools in `SalesAgentTools`: `search_products(query, max_price)`,
  `calculate_delivery(district)`, and `create_order(customer_name, phone, address, items, payment_method, email, note)`.
  Integrated COD order completion with inventory stock commitment and online payment with SSLCommerz session
  initiation returning `sslcommerz_payment_url`. Enhanced `AiReply` DTO, session conversation memory,
  and `resources/js/app.js` with automatic SSLCommerz payment gateway redirection and persistent in-sheet
  chat history. Added comprehensive feature test suite in `GeminiSalesAgentTest` (all 132 tests passing).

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
- **2026-11-13** — Phase 5 complete: checkout POST, `StoreOrderRequest`,
  `OrderService` placement transaction (coupon revalidation, order/items/address/
  history, order number generation, address save, cart clear), order success/failed
  pages via `OrderPresenter` + `AuthorizesOrders`, account order list/detail, and
  `OrderPolicy`. `DemoStorefront` removed.
- **2026-11-13** — Phase 6 complete: `PaymentMethod` reduced to COD + SSLCommerz,
  payment records with unique transaction IDs, `PaymentService` paid/failed/retry
  handling, `SslcommerzGateway` initiate/validate/amount match, success/fail/cancel/
  IPN callbacks with CSRF exemptions, checkout online-payment gating, and retry flow.
- **2026-11-13** — Phase 7 complete: `StockMovementType`, `stock_movements`,
  `InventoryService` sale/restore/adjustment with idempotent restoration,
  `OrderStatus` transition rules, `OrderLifecycleService` timestamps/history/stock
  release, carrier/tracking, and account cancellation.
- **2026-11-13** — Verified: `php artisan test --compact` green (55 tests, 308
  assertions) including `CheckoutOrderTest`, `PaymentTest`, `OrderLifecycleTest`;
  `vendor/bin/pint --dirty` passed; `route:list` exposes 42 application routes.
- **2026-11-14** — Phase 8 complete: `ReviewStatus`, `reviews`/`wishlists`
  migrations + models + factories, `ReviewService` (delivered-order eligibility,
  one review per user/product, approval/rejection with rating recalculation),
  `WishlistService`, `StoreReviewRequest`, `ProductReviewController`,
  `WishlistController`, `account.wishlist` view, DB-backed `ProductPresenter`
  review data, wishlist buttons/counters and JSON toggle in `resources/js/app.js`.
- **2026-11-14** — Phase 9 complete: `users.is_admin`, `EnsureUserIsAdmin`,
  `AdminUserSeeder`, `routes/admin.php` + `admin` middleware alias, custom Blade
  `Admin/*` controllers/requests/views (dashboard, orders, customers, products,
  variants, categories, brands, coupons, review moderation), and the admin
  layout.
- **2026-11-14** — Phase 10 complete: `bitmart.notifications` config,
  `OrderNotifier`, `OrderPlacedNotification`/`OrderStatusUpdatedNotification`/
  `NewOrderPlacedNotification`, custom `SmsChannel` + `SmsGateway`
  (`LogSmsGateway`/`HttpSmsGateway`), and post-commit notification dispatch from
  `OrderService` and `OrderLifecycleService`.
- **2026-11-14** — Phase 11 complete: `bitmart.ai` config, `AiProvider` contract +
  `NullProvider` (zero-cost rules-first default), `AiChatRequest` + `AiController@chat`
  (throttled by `throttle:ai` RateLimiter), `AiShoppingService` orchestrator,
  `IntentParser` (budget, keyword/category terms, gift, occasion, sort), `CatalogSearchTool`
  (grounded queries through `ProductBrowser`), `RulesBasedResponder`, `ConversationStore`
  (short turn session history), and `AiReply` DTO. Front-end `resources/js/app.js` updated
  to call `/ai/chat`, rendering real DB product cards with direct PDP links and inline add-to-cart,
  smart search natural-language query routing, and PDP Q&A product context. Feature & unit test suite
  added (`AiChatTest`, `IntentParserTest`, `CatalogSearchToolTest`, `ConversationStoreTest`).
- **2026-11-16** — Phase 13 Complete (Advanced Dashboard & Business Reporting Phases 2, 3, 4): Implemented `DashboardMetricsService` (Quick Summary KPIs, Low Stock alerts, Recent Orders, Sales Trend 30-day timeline, Category Sales pie data, Branch Performance bar data) and `BusinessReportService` (Sales & Revenue with AOV, Profit/Loss Gross Profit breakdown, Dead Stock 6-month analysis, Top Spenders rankings). Created `AnalyticsController` for Chart.js/Recharts API endpoints and `ReportController` with paginated custom Blade views. Added `AdminAnalyticsAndReportsTest` (all 121 tests passing).
- **2026-12-01** — AI Conversational Commerce & Pre-Defense Upgrade: Implemented active product context enrichment and anaphora resolution ("ei product order kore deu"), added live order tracking tool (`track_order`), 3-state responsive window modes (Compact, Expanded Pro Copilot, Minimized Floating Bubble with state preservation), safe Markdown formatting, interactive Order Success Receipt Widget with invoice and live tracking actions, and Web Speech API (Bangla & English voice input). Added feature tests in `GeminiSalesAgentTest` (all 11 tests passing, 48 tests green in AI suite).
- **2026-11-15** — Phase 13 (Advanced Dashboard & Business Reporting - Phase 1): Created `branches` table, added `cost_price` to `products`, added `discount_amount`, `tax_amount`, and `branch_id` to `orders`, and added `branch_id` to `users`. Created `Branch` model, `BranchFactory`, `BranchSeeder`. Updated `Product`, `Order`, `User` models, fillables, relationships, requests, seeders, and views. Applied migrations via DDEV. Added `BusinessReportingSchemaTest` (all 117 tests passing).
- **2026-11-15** — Added automatic Cash On Delivery (COD) payment status resolution on delivery: when an order moves to `OrderStatus::Delivered` via `OrderLifecycleService`, `payment_status` is automatically marked as `Paid` with timestamps on `payments`. Added admin manual payment status update endpoint (`PATCH /admin/orders/{order:number}/payment-status`) and interactive payment management in `admin/orders/show.blade.php`. All 114 tests green.
- **2026-11-14** — Phase 12 complete: `SetSecurityHeaders` middleware attached to web group
  (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `X-XSS-Protection`), production
  caching verified (`config:cache`, `route:cache`, `view:cache`), database indexing and schema verified
  with fresh migration and seeds, `.env.example` completed with all configuration keys.
- **2026-11-14** — Verified: `php artisan test --compact` green (111 tests, 542 assertions)
  including all 11 test suites; `vendor/bin/pint --dirty` passed; `npm run build` passed;
  `route:list` exposes 87 routes; `migrate:fresh --seed` runs cleanly with all seeders.
- **2026-11-14** — Verified: `php artisan test --compact` green (84 tests, 423
  assertions) including `ReviewTest`, `WishlistTest`, `AdminTest`,
  `NotificationTest`; `vendor/bin/pint --dirty` passed; `npm run build` passed;
  `route:list` exposes 86 routes; `migrate:fresh --seed` runs cleanly with the
  seeded admin user.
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
