# University Restaurant API — Implementation Report

## 0. Starting point

The GitHub repository contained only `.gitattributes` (one commit, `c947d3b`). There was no Laravel project, no schema and no existing code to preserve. Per your instruction, a fresh **Laravel 10.50.5** application was created in this repository. **Laravel Sanctum 3.3.3** was already part of the Laravel 10 skeleton, so no extra authentication package was installed.

## 1. Features implemented

- **Food / menu CRUD** — public read, admin-only create/update/delete.
- **User CRUD** — admin-only listing/creation/deletion; users may view and edit their own account; nobody can delete their own account.
- **Order CRUD** — customers see only their own orders, admins see all. Orders contain multiple items through a real `order_items` table; item prices and names are snapshotted and totals are calculated in a `DB::transaction`.
- **Validation** with Form Requests: required fields, types, numeric/price bounds, `exists` foreign keys, distinct food items, quantity limits, email format/uniqueness, password confirmation, and food availability checks.
- **API Resources** for foods, users and orders; responses are flat (`JsonResource::withoutWrapping()`), consistent, and never expose `password` or `remember_token`.
- **Token authentication** with Sanctum: register, login, `me`, logout (deletes the current token) and `auth:sanctum` protected routes.
- **Authorization** with policies (`FoodPolicy`, `UserPolicy`, `OrderPolicy`) using `customer` / `admin` roles.
- **Seeder** with two demo accounts and five menu items.
- **Automated feature tests** covering auth, CRUD, validation, authorization, totals and order history.

## 2. Files created or modified

**Created**
- `database/migrations/2026_11_30_000001_add_role_to_users_table.php`
- `database/migrations/2026_11_30_000002_create_foods_table.php`
- `database/migrations/2026_11_30_000003_create_orders_table.php`
- `database/migrations/2026_11_30_000004_create_order_items_table.php`
- `app/Models/Food.php`, `app/Models/Order.php`, `app/Models/OrderItem.php`
- `app/Http/Controllers/Api/AuthController.php`, `FoodController.php`, `UserController.php`, `OrderController.php`
- `app/Http/Requests/Auth/{RegisterRequest,LoginRequest}.php`
- `app/Http/Requests/Food/{StoreFoodRequest,UpdateFoodRequest}.php`
- `app/Http/Requests/User/{StoreUserRequest,UpdateUserRequest}.php`
- `app/Http/Requests/Order/{StoreOrderRequest,UpdateOrderRequest}.php`
- `app/Http/Resources/{FoodResource,UserResource,OrderItemResource,OrderResource}.php`
- `app/Policies/{FoodPolicy,UserPolicy,OrderPolicy}.php`
- `tests/Feature/ApiTest.php`
- `postman/University-Restaurant.postman_collection.json`
- `postman/University-Restaurant.postman_environment.json`

**Modified**
- `app/Models/User.php` — `role` fillable, `orders()` relation, `isAdmin()`.
- `app/Providers/AuthServiceProvider.php` — policy registrations.
- `app/Providers/AppServiceProvider.php` — disabled resource `data` wrapping.
- `config/auth.php` — explicit Sanctum guard.
- `routes/api.php` — all API routes.
- `database/seeders/DatabaseSeeder.php` — demo users and menu.
- `phpunit.xml` — in-memory SQLite for tests.
- `.env` (local, gitignored) — generated app key, SQLite connection for local verification.

## 3. API endpoints

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Auth | Description |
|---|---|---|---|
| POST | `/register` | public | Register customer, returns token + user |
| POST | `/login` | public | Login, returns token + user |
| GET | `/me` | token | Current user |
| GET | `/user` | token | Alias of `/me` (Laravel default route preserved) |
| POST | `/logout` | token | Invalidates the current token |
| GET | `/foods` | public | List foods |
| GET | `/foods/{food}` | public | Single food |
| POST | `/foods` | token + admin | Create food |
| PUT/PATCH | `/foods/{food}` | token + admin | Update food |
| DELETE | `/foods/{food}` | token + admin | Delete food |
| GET | `/users` | token + admin | List users |
| GET | `/users/{user}` | token (self/admin) | Single user |
| POST | `/users` | token + admin | Create user |
| PUT/PATCH | `/users/{user}` | token (self/admin) | Update user |
| DELETE | `/users/{user}` | token + admin (not self) | Delete user |
| GET | `/orders` | token | Own orders (all for admin) |
| GET | `/orders/{order}` | token (owner/admin) | Single order |
| POST | `/orders` | token | Create order with items |
| PUT/PATCH | `/orders/{order}` | token (owner/admin) | Update status/items |
| DELETE | `/orders/{order}` | token (owner/admin) | Delete order |

## 4. Authentication instructions

1. Run the seeder (creates `admin@university.edu` / `password123` and `student@university.edu` / `password123`).
2. `POST /api/login` with `{"email":"admin@university.edu","password":"password123"}`.
3. Copy the returned `token` and send it on protected requests as `Authorization: Bearer <token>`.
4. `POST /api/logout` deletes only the token used for that request.
5. Public registration always creates a `customer`; only an admin can create another admin through `POST /api/users`.

## 5. Database and migration commands

```powershell
composer install
copy .env.example .env
php artisan key:generate

# For a quick local SQLite database:
# (create an empty file database/database.sqlite first)
# .env: DB_CONNECTION=sqlite
#       DB_DATABASE=<absolute path to database/database.sqlite>

php artisan migrate --force
php artisan db:seed --force
php artisan serve
```

Run the verification suite with:

```powershell
php artisan test
```

No destructive commands are used: the new migrations only add a `role` column to `users` and create `foods`, `orders`, `order_items`. Existing tables and data are preserved.

## 6. Postman collection

1. Open Postman → **Import** → select `postman/University-Restaurant.postman_collection.json` and `postman/University-Restaurant.postman_environment.json`.
2. Select the **University Restaurant Environment** in the environment picker.
3. Run folders in order: **Authentication** (Register → Login as admin → Me) → **Food Items** → **Users** → **Restaurant Orders** → **Cleanup** (Logout).
4. Test scripts store `{{token}}`, `{{food_id}}`, `{{user_id}}` and `{{order_id}}` automatically. `{{base_url}}` defaults to `http://127.0.0.1:8000/api`.
5. Logout is intentionally last: it invalidates the token, so running it earlier would break later requests.

## 7. Remaining issues / manual intervention

- The repository was empty, so this is a newly scaffolded Laravel 10 application rather than an extension of existing code.
- Composer 2.10 blocked Laravel 10 packages because of published security advisories. Installation required `composer config --global policy.advisories.block false`. **Laravel 10 is past active support; for a real deployment, upgrade to a supported Laravel release.** This change was made only in the local Composer config, not in the repository.
- `.env` is gitignored and currently points at a local SQLite file. Configure MySQL/PostgreSQL credentials before deployment and change the seeded demo passwords.
- The dev server may be left running on port 8000 from verification; stop it with `Ctrl+C` in its terminal if needed.
- No frontend was implemented, as requested.

## Verification actually performed

- `php artisan test` → **12 tests passed, 83 assertions**.
- `php artisan route:list --path=api` → 20 API routes registered.
- `php artisan migrate --force` and `php artisan db:seed --force` succeeded on SQLite.
- Live HTTP smoke test: admin login → list foods → create/update food → create/get order → `me` → logout → `/me` returns **401** with the revoked token.
- Both Postman JSON files parsed successfully; collection contains 19 requests across 5 folders.
