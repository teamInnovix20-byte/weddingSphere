# WeddingSphere

WeddingSphere is a wedding planning and vendor marketplace platform for Sri Lankan celebrations. It brings couples, wedding vendors and platform administrators together in one place — from guest lists and digital invitations to vendor discovery, bookings, payments, analytics and verification.

## What's Included

- **Couple workspace** — multi-ceremony wedding profiles, guest lists and households, seating tables, RSVP tracking, digital invitation studio, checklist, budget and expenses, saved vendors, bookings, invoices, reviews, reports and account settings.
- **Public experience** — landing page, vendor directory with search and comparison, vendor profiles and public guest invitations with RSVP.
- **Vendor portal** — registration and verification, storefront and portfolio, packages and services, inquiries and booking requests, calendar and availability, invoices, payouts, reviews, equipment rental inventory and service roster management.
- **Artisan chat** — private couple-to-vendor messaging with a Messenger-style dock, notification alerts and private attachments.
- **Notifications** — in-app notification centers for couples, vendors and admins, with configurable preferences, quiet hours and live bell polling.
- **Admin console** — overview and analytics, vendor applications and document review, couple/vendor/booking/payment/invoice/payout management, document vault, categories and a hash-chained audit ledger.
- **Account settings** — role-aware settings area with profile, security (2FA and sessions), notification preferences and billing, rendered inside each portal's own dashboard shell.

## Tech Stack

- Laravel 13 · PHP 8.3+
- Blade templates · Tailwind CSS v4 · Vite 8 · vanilla JavaScript
- PostgreSQL (Docker) or SQLite for local development
- PHPUnit for automated tests

## Quick Start

### Docker

```bash
docker compose up -d
docker exec weddingsphere-app php artisan migrate --seed
```

The app runs at `http://localhost:8000`. PostgreSQL is exposed on host port `5433`.

### Manual

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm install && npm run build
php artisan serve
```

## Demo Accounts

All seeded accounts use the password `password`.

| Role   | Email                          |
| ------ | ------------------------------ |
| Couple | `couple@weddingsphere.lk`      |
| Couple | `couple2@weddingsphere.lk`     |
| Vendor | `vendor@weddingsphere.lk`      |
| Vendor | `vendor2@weddingsphere.lk`     |
| Admin  | `admin@weddingsphere.lk`       |

Additional seeded vendor accounts (`portfolio.vendor@`, `service.vendor@`, `rental.vendor@`) cover vendor-specific portals.

## Common Commands

```bash
php artisan test                 # run test suite
./vendor/bin/pint               # format PHP code
npm run dev                      # Vite dev server
npm run build                    # production assets
php artisan migrate --seed       # reset and seed demo data
```

Inside Docker, prefix commands with `docker exec weddingsphere-app`.

## Limitations

- Only in-app notifications are delivered; email, SMS and WhatsApp delivery are not connected yet.
- Live payment gateway and email dispatch integrations are not wired.
- Connected accounts currently supports Google Calendar only.
- Some seeded demo data and placeholder content remain in areas still being expanded.

For detailed architecture, routes, data models and conventions, see [`AGENTS.md`](AGENTS.md).
