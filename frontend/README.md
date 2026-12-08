# Single-vendor e-commerce storefront

A presentation-ready Next.js customer storefront connected to the existing Laravel e-commerce backend. This is a neutral demo UI intended to be restyled after client approval.

## Requirements

- Node.js 20.9+ (Node 22 is suitable)
- npm
- Laravel backend running locally on `http://127.0.0.1:8000`
- Existing Laravel MySQL database and seeded catalog data

## Setup

1. Extract this folder as `frontend` alongside the existing `backend` folder.
2. Open a terminal in `frontend`.
3. Copy `.env.example` to `.env.local`.
4. Confirm the local values:

```env
NEXT_PUBLIC_APP_NAME="Your Store"
NEXT_PUBLIC_SITE_URL=http://localhost:3000
LARAVEL_API_ORIGIN=http://127.0.0.1:8000
NEXT_PUBLIC_API_BASE_URL=/backend/api/v1
NEXT_PUBLIC_LARAVEL_ASSET_ORIGIN=http://127.0.0.1:8000
NEXT_PUBLIC_CONTACT_EMAIL=support@example.com
```

5. Install and run:

```bash
npm install
npm run dev
```

6. Open `http://localhost:3000`.

Keep Laravel running in a second terminal:

```bash
cd backend
php artisan serve --host=127.0.0.1 --port=8000
```

## Pages included

- Home page with active categories, featured products and available banner copy
- Shop with search, category/brand filters and sort
- Product details, variants, stock display, add-to-cart, wishlist and customer reviews
- Shopping bag with quantity changes and item removal
- Checkout handoff to the existing Laravel checkout (COD/Razorpay processing remains on Laravel)
- Customer registration, sign-in and account
- Order list and order details
- Saved addresses (create, set default, delete)
- Wishlist
- About and Contact
- Shared responsive navigation and footer
- Robots and sitemap routes

## Architecture

- Next.js owns the customer-facing storefront.
- Laravel remains the API/backend and admin panel.
- MySQL remains the shared database.
- Browser API calls use the same-origin `/backend/*` rewrite to Laravel. This avoids common local cross-origin browser issues.
- Server-rendered catalog pages fetch Laravel directly using `LARAVEL_API_ORIGIN`.
- Uploaded Laravel images use `NEXT_PUBLIC_LARAVEL_ASSET_ORIGIN`.

## Important integration notes

1. The Laravel API routes already referenced by the previous frontend are retained, including `/home`, `/products`, `/categories`, `/cart`, `/cart/items`, `/wishlist`, `/customer`, `/customer/login`, `/customer/register`, `/customer/logout`, `/orders`, `/addresses` and product reviews.
2. The checkout page intentionally hands off to `/backend/checkout`, because the existing Laravel checkout is responsible for address validation, stock validation, order creation and payment verification. The storefront does not fake payment success.
3. Customer authentication uses Laravel session cookies. Confirm the backend's session/Sanctum configuration for the chosen local host and production domain. If the browser reports an authentication or CSRF error, check Laravel session, stateful-domain and cookie settings.
4. The contact form prepares an email using the visitor's configured email application. Set `NEXT_PUBLIC_CONTACT_EMAIL` to the real store support email before presenting.
5. Admin pages are not duplicated in Next.js. Continue managing products, categories, brands, stock, orders, banners, reviews and store settings through the existing Laravel admin panel.
6. This is a functional integration starter, not a claim of production certification. Test customer login, cart persistence, address ownership, order access and real Razorpay test-mode payments before deployment.

## Build

```bash
npm run build
npm start
```
