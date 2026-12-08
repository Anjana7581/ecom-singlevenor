# Single-Vendor E-commerce — Laravel Admin/API + Next.js Storefront

This repository is the new-client starter adapted from the previous Laravel e-commerce application. The previous admin panel and existing commerce logic are retained; a separate Next.js App Router storefront and versioned Laravel API have been added.

> **Architecture decision:** This package implements the team lead's selected Option A: Laravel remains the admin/backend and MySQL owner; Next.js is the customer storefront. This is **not** the same as the client's originally listed all-in-one Next.js backend requirement. It does not use Prisma or Next.js Server Actions for commerce mutations because Laravel owns those operations. Obtain the client's approval for this architecture deviation before production sign-off.

## Repository layout

```text
single-vendor-ecommerce/
├── backend/                 # Laravel 12 admin, API, database, checkout, Razorpay
│   ├── app/Http/Controllers/Admin/
│   ├── app/Http/Controllers/Api/V1/
│   ├── app/Http/Controllers/Store/
│   ├── database/migrations/
│   ├── resources/views/pages/admin/
│   ├── routes/web.php
│   └── .env.example
├── frontend/                # Next.js App Router, JavaScript/JSX only
│   ├── app/
│   ├── lib/api.js
│   └── .env.example
└── README.md
```

## Reused admin and commerce modules

- Admin login and protected admin area
- Dashboard and admin notifications
- Product CRUD, product gallery, specifications, badges, units and stock
- Product variants with independent stock and variant image
- Categories, subcategories and brands
- Order list, order detail, order status updates, invoice and shipping label
- Customer/user management
- Product review moderation
- Banner management and scheduling
- Store settings and editable content pages
- Customer registration/login/logout
- Customer profile and password management (API added)
- Customer address book (API added)
- Customer order history (API added)
- Wishlist (API added)
- Session cart, quantity validation and variant selection (API added)
- Checkout with COD and Razorpay order creation/payment signature verification
- Stock reservation/deduction and order notifications
- Shipping fee, free-shipping threshold and online payment discount configuration

The Laravel Blade storefront is retained as a working fallback and as the existing checkout surface while the client has not selected the final Next.js UI.

## Next.js storefront routes

- `/` — home, category and featured product sections
- `/shop` — product listing, search, category/brand filters via query string, sorting
- `/product/[slug]` — product details, variants, add to cart
- `/cart` — session cart quantity changes and removal
- `/checkout` — hands off to the existing Laravel checkout through the same-origin `/backend/checkout` proxy
- `/login`, `/register` — customer session authentication
- `/account` — customer identity and order history
- `/account/orders/[number]` — customer-owned order detail
- `/account/addresses` — address management
- `/wishlist` — customer wishlist

The current UI is intentionally neutral and is not a final client-approved design. Login and registration use Zod client-side validation in addition to Laravel server-side validation. Product pages include metadata and Product JSON-LD; sitemap and robots routes are included.

## Laravel API v1

The API routes are in `backend/routes/web.php` under `/api/v1`. They run with Laravel's web/session middleware so the browser can use Laravel's existing session authentication and CSRF protection.

### Public

| Method | Endpoint | Purpose |
|---|---|---|
| GET | `/api/v1/home` | Banners, categories, featured products, store settings |
| GET | `/api/v1/products` | Search, filters, sorting and pagination |
| GET | `/api/v1/products/{slug}` | Product details, variants, approved reviews |
| GET | `/api/v1/categories` | Active categories and subcategories |
| GET | `/api/v1/brands` | Active brands |
| GET | `/api/v1/settings` | Store settings |
| GET | `/api/v1/customer` | Current session customer state |
| POST | `/api/v1/customer/register` | Register customer |
| POST | `/api/v1/customer/login` | Sign in customer |
| POST | `/api/v1/customer/logout` | Sign out |
| GET | `/api/v1/cart` | Session cart and totals |
| POST | `/api/v1/cart/items` | Add product/variant to cart |
| PATCH | `/api/v1/cart/items` | Change quantity or remove line with quantity 0 |
| DELETE | `/api/v1/cart` | Clear cart |

### Authenticated customer

| Method | Endpoint | Purpose |
|---|---|---|
| PATCH | `/api/v1/customer/profile` | Update profile |
| PATCH | `/api/v1/customer/password` | Change password |
| GET | `/api/v1/wishlist` | List wishlist |
| POST | `/api/v1/wishlist/{product}` | Toggle wishlist item |
| GET | `/api/v1/orders` | Paginated order history |
| GET | `/api/v1/orders/{number}` | Customer-owned order detail |
| GET/POST | `/api/v1/addresses` | List/create addresses |
| PATCH | `/api/v1/addresses/{address}` | Update owned address |
| PATCH | `/api/v1/addresses/{address}/default` | Set default address |
| DELETE | `/api/v1/addresses/{address}` | Delete owned address |
| POST | `/api/v1/products/{product}/reviews` | Submit purchase-verified review for moderation |

Admin operations remain on the existing Laravel admin routes and are protected by the existing `auth` + `admin` middleware.

## Local setup

### Requirements

- PHP 8.4 or a compatible version allowed by `backend/composer.json`
- Composer
- MySQL 8+
- Node.js 20.9+ (Node 22/24 recommended)
- npm

### 1. Backend

```bash
cd backend
cp .env.example .env
composer install
npm install
npm run build
php artisan key:generate
```

Create a MySQL database named `single_vendor_store` (or update the database values in `.env`), then:

```bash
php artisan migrate
php artisan storage:link
php artisan store:create-admin
php artisan serve --host=127.0.0.1 --port=8000
```

The admin creation command prompts for a name, email and a password of at least 12 characters. No old-client admin/customer accounts are bundled.

Open the admin login at `http://localhost:3000/backend/admin/login`.

### 2. Frontend

In another terminal:

```bash
cd frontend
cp .env.example .env.local
npm install
npm run dev
```

Open `http://localhost:3000`.

`LARAVEL_API_ORIGIN` must point to the Laravel server. The Next.js rewrite proxies browser requests through `/backend/*` so session and CSRF cookies remain on the storefront origin. Keep the storefront and backend on the same public site/origin through a reverse proxy in production. Do not configure cross-site wildcard cookie access.

### 3. Store configuration

Update `backend/.env` with the new client's store name, contact details, shipping rules and order prefix. Configure the store settings from the admin panel as well. Add Razorpay **Test Mode** keys first. Never commit live payment keys.

For product image optimization, set `LARAVEL_IMAGE_HOST` in `frontend/.env.local` to the hostname serving Laravel storage assets (for example `localhost` locally or the production storefront hostname). Set `APP_URL` in backend `.env` to the browser-visible storefront proxy base, including `/backend` (for local development: `http://localhost:3000/backend`; in production: `https://your-store-domain/backend`). This keeps Laravel-generated checkout, admin and storage URLs on the same browser origin as Next.js, so the session cookie is retained.

## Production deployment notes

- Deploy Laravel under a PHP-FPM/Nginx virtual host and Next.js under Node.js (systemd or PM2) behind Nginx.
- Route `/backend/*` from the storefront host to Laravel. Also ensure `/storage/*` resolves to Laravel's public storage.
- Use HTTPS everywhere; set `SESSION_SECURE_COOKIE=true` in production.
- Use a strong `APP_KEY`, private database credentials, least-privilege DB user, and private Razorpay secrets.
- Set `APP_DEBUG=false`, configure trusted proxies, mail delivery, queue worker and scheduler.
- Configure database-backed sessions/cache if needed for multi-instance deployments.
- Set backups, log rotation, monitoring, rate limits and firewall rules.
- Configure Razorpay webhooks and verify webhook signatures before relying on asynchronous payment state.
- Add privacy policy, terms, shipping/returns policy, contact details and consent/analytics requirements before launch.

## Security notes

- Do not copy `.env`, `.env.production`, SQL exports, previous client data or uploaded media into a new-client repository.
- Customer routes require authentication and ownership checks for addresses/orders.
- Login/register/review endpoints are rate-limited; Laravel validation and CSRF protection apply.
- Admin routes remain protected by the `admin` middleware.
- Razorpay payment verification and stock handling remain in Laravel; never trust a client-provided total or payment success flag.
- Before public deployment, perform a full security review including authorization tests, CSRF/session cookie tests, upload validation, payment/webhook replay handling, and dependency audits.

## Audit status and items requiring final client decisions

This is a source adaptation and integration starter, not a claim of independently verified production readiness. The uploaded source did not include the new client's product catalogue, shipping/carrier contract, tax/GST rules, return/refund policy, email/SMS provider, domain, brand assets or final UI design. These must be configured and tested against the client's actual requirements.

The existing Laravel checkout is complete as the current checkout surface, but a native Next.js checkout UI and JSON checkout/payment endpoints have not been implemented in this package. The Next.js checkout route deliberately forwards to Laravel checkout until the client confirms the final checkout experience. The current frontend uses a neutral placeholder layout pending design approval.

Also review the following before sign-off:

- Confirm GST invoice fields, HSN/SAC, tax-inclusive/exclusive pricing and invoice numbering with the client/accountant.
- Confirm shipping zones, PIN-code serviceability, carrier integration, COD availability/fees, free-shipping thresholds and tracking provider.
- Confirm coupon/discount rules, gift cards, abandoned-cart recovery and promotional campaigns (not present in the supplied baseline).
- Confirm return, replacement, cancellation and refund workflows (order status management exists; full reverse logistics/refund automation was not present in the baseline).
- Confirm transactional email/SMS/WhatsApp notifications and templates (not fully configured in the baseline).
- Confirm product SEO metadata, canonical URLs, sitemap, robots rules, structured data and social sharing metadata.
- Confirm accessibility, mobile design, performance, analytics and consent requirements after the final UI is selected.
- Confirm stock policy for unpaid Razorpay orders and webhook reconciliation.
- Test every admin CRUD screen, API, customer flow, variant stock edge case, COD order, Razorpay success/failure/cancel path and deployment rollback.

## Validation performed for this package

- New PHP controller and route files are syntax-linted with PHP 8.4.
- New-client ZIP excludes Git history, `vendor`, `node_modules`, `.env`, SQL dump, application logs and prior uploaded customer/store media.
- Full Laravel runtime tests and the Next.js production build still need to be run in the target environment after installing dependencies and configuring MySQL/Razorpay. The frontend dependency installation did not complete in this packaging environment, so no production build result is claimed.
