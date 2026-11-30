# University Restaurant API

Laravel 10 REST API for a university restaurant management system: menu (foods), users, orders with order items, Sanctum token authentication, role-based authorization, Form Request validation and API Resources.

Full implementation details, endpoint list and Postman instructions: **[IMPLEMENTATION.md](IMPLEMENTATION.md)**.

## Quick start

```powershell
composer install
copy .env.example .env
php artisan key:generate

# configure DB_* in .env (SQLite works out of the box with an empty database/database.sqlite file)
php artisan migrate --force
php artisan db:seed --force
php artisan serve
```

Demo admin login: `POST /api/login` with `admin@university.edu` / `password123`, then send `Authorization: Bearer <token>` on protected routes.

## Tests

```powershell
php artisan test
```

## Postman

Import `postman/University-Restaurant.postman_collection.json` and `postman/University-Restaurant.postman_environment.json`, select the environment, and run the folders in order (Authentication → Food Items → Users → Restaurant Orders → Cleanup).
