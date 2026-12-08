# Team handoff — cleaned source package

## Architecture
- `backend/` is the Laravel 12 application: admin panel, MySQL data layer, customer API, session authentication, and current COD/Razorpay checkout.
- `frontend/` is the Next.js 15 App Router customer storefront.
- The Next.js checkout currently forwards to the existing Laravel checkout route. Keep that bridge until a native Next.js checkout and API payment flow replaces it.

## Cleanup performed
- Removed duplicate `frontend_backup/` and nested `frontend.zip`.
- Removed installed dependencies (`backend/vendor`, backend/frontend `node_modules`).
- Removed generated Next.js/Laravel build, cache, log, and session artifacts.
- Removed local `.env` and `.env.local` files so private credentials are not shared.
- Kept `.env.example`, lockfiles, source code, migrations, admin views/assets, Laravel API, and active checkout implementation.
- Kept Laravel Store checkout controller/views because the current Next.js checkout still depends on them. Files were not deleted solely because they looked old; they may be referenced by admin or checkout.

## Local setup

### Backend
1. Install PHP 8.4+, Composer, MySQL 8+, Node.js/npm.
2. `cd backend`
3. Copy `.env.example` to `.env` and configure database/session/app values.
4. `composer install`
5. `npm install`
6. `php artisan key:generate`
7. Create the configured MySQL database, then run `php artisan migrate`
8. `php artisan storage:link`
9. `npm run build`
10. Start Laravel: `php artisan serve --host=127.0.0.1 --port=8000`

### Frontend
1. In a second terminal: `cd frontend`
2. Copy `.env.example` to `.env.local`
3. Set `LARAVEL_API_ORIGIN=http://127.0.0.1:8000` and `NEXT_PUBLIC_API_BASE_URL=/backend/api/v1`.
4. `npm install`
5. `npm run dev`

Open the storefront at `http://localhost:3000`. The Laravel admin login is reachable at `http://localhost:3000/backend/admin/login`.

## Before team/client sign-off
- Confirm architecture approval: Laravel owns admin/API/DB/checkout; Next.js owns storefront UI. This is not a Next.js + Prisma-only backend.
- Configure new client credentials locally; never commit `.env`, live Razorpay keys, or production secrets.
- Use Razorpay test keys until payment success, failure, cancellation, signature verification, and webhook reconciliation are tested.
- Run `php artisan test`, `npm run build` in `frontend`, and the backend Vite build after installing dependencies.
- Verify admin CRUD, customer login, cart, wishlist, address book, order history, COD, Razorpay, stock changes, and mobile UI against client requirements.
- Native Next.js checkout is not implemented yet; checkout remains Laravel-hosted behind `/backend/checkout`.
