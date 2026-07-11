# Arunreah Dental Clinic — Backend

Laravel 12 REST API for the Arunreah Dental Clinic management system: authentication, doctors,
patients, appointments, treatments, prescriptions, medicine inventory, billing, and reports.

## Requirements

- PHP 8.3+
- Composer
- MySQL/MariaDB (this project targets a local XAMPP install with the default `root` user and no password)

## Setup (local XAMPP)

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the database (matches `.env`'s `DB_DATABASE`):

```bash
mysql -u root -e "CREATE DATABASE arunreah_dental_clinic CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Run migrations and seed demo data:

```bash
php artisan migrate --seed
```

Start the API:

```bash
php artisan serve --port=8100
```

The API is now available at `http://127.0.0.1:8100/api`. The frontend's `.env` expects it at exactly
this URL — see `../frontend/README.md`.

## Seeded demo accounts

All seeded users share the password `password`.

| Role | Email |
|---|---|
| Admin | admin@arunreah.clinic |
| Doctor | doctor@arunreah.clinic |
| Receptionist | receptionist@arunreah.clinic |
| Pharmacist | pharmacist@arunreah.clinic |

## Running tests

Tests run against a **separate** MySQL database (the app uses MySQL-specific SQL — e.g. `DATE_FORMAT`
in report grouping — so SQLite is not compatible; `phpunit.xml` is configured accordingly).

```bash
mysql -u root -e "CREATE DATABASE arunreah_dental_clinic_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
php artisan test
```

The suite covers authentication, role-based access control for every module, and the app's key
business rules (appointment double-booking prevention, prescription dispensing with stock
rollback on insufficient inventory, invoice payment/overpayment rules, and query-efficiency
guards against N+1 regressions).

## Architecture notes

- **Auth**: Sanctum personal access tokens (Bearer auth), not cookie/session-based SPA auth —
  simplest for a frontend served from a different port during development.
- **Authorization**: Laravel Policies per model (auto-discovered by naming convention), plus a
  `role:admin,doctor,...` middleware alias for simpler route-level gates.
- **Reports**: `App\Services\ReportService` centralizes all 7 report types into one
  `{title, columns, rows, summary}` shape, reused unchanged by the JSON API, the PDF export
  (`barryvdh/laravel-dompdf`), and the Excel export (`maatwebsite/excel`).
- **Seeders**: `database/seeders/` populate a realistic demo dataset (roles, users, doctors,
  patients, appointments, treatments, medicines, prescriptions, invoices) covering various
  statuses (pending/completed/cancelled appointments, dispensed/pending prescriptions,
  paid/partial invoices) so every screen has something to show out of the box.

## Production build sanity checks

These should complete without errors before deploying:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Remember to run the `:clear` equivalents during local development, since cached config/routes
won't pick up further `.env` or route changes until cleared.
