# WeddingSphere — AI Agent & Developer Guidelines

Welcome to **WeddingSphere**, a premier wedding planning, artisan escrow, and guest management platform built for couples, wedding vendors, and administrators.

This document serves as the single source of truth for repository structure, architecture conventions, design system guardrails, implementation status, and development rules.

---

## 1. Executive Summary & Tech Stack

WeddingSphere is a modern Laravel web application tailored for multi-day, heritage (e.g., Sri Lankan Poruwa and Western Gala) wedding management. The frontend is fully crafted in responsive Blade templates styled with Tailwind CSS v4, utilizing a modular component architecture.

* **Backend Framework:** Laravel 13.x (PHP 8.3+)
* **Frontend Pipeline:** Vite 8.x via `@tailwindcss/vite`
* **CSS Framework:** Tailwind CSS v4 (configured via `@theme` in `resources/css/app.css`)
* **Typography:** 
  * Primary Sans: `Inter`, system sans-serif
  * Editorial Serif: `Playfair Display`, Georgia (for headings and luxury accents)
  * Display Sans: `Instrument Sans` (via Bunny fonts)
* **Icons:** In-house blade SVGs (`<x-ws.icon>` and `<x-icon>`), no heavy icon packages required.
* **JavaScript:** Lightweight vanilla JS modules (`resources/js/`) for interactive widgets, filters, dynamic counters, and popups.
* **Database (Target):** SQLite (local development) / MySQL / PostgreSQL. Note: The application is currently operating in **frontend prototype mode** with sample datasets embedded in views/controllers.

---

## 2. Project Directory Structure

```text
weddingSphere/
├── app/
│   ├── Http/Controllers/
│   │   ├── Auth/
│   │   │   └── LoginController.php        # Unified sign-in (validation stubbed)
│   │   ├── AccountController.php          # User profile & security settings
│   │   ├── GuestController.php            # Guest list, households, seating, CSV, dispatch
│   │   ├── GuestInvitationController.php  # Public guest RSVP & expired token handlers
│   │   ├── GuestTableController.php       # Seating table CRUD
│   │   ├── MyBookingsController.php       # Vendor reservations & contract ledger
│   │   ├── MyWeddingsController.php       # Multi-day ceremony & itinerary listing
│   │   ├── PortalController.php           # Portal selector (Couple vs Vendor)
│   │   └── WorkspaceController.php        # Core couple workspace & dashboard pages
│   ├── Http/Requests/                     # Guest party / table / RSVP form requests
│   ├── Models/
│   │   ├── Guest.php                      # Individual guest + RSVP
│   │   ├── GuestParty.php                 # Household invitation unit
│   │   ├── GuestTable.php                 # Seating table
│   │   ├── User.php                       # Base Eloquent user model
│   │   └── Wedding.php                    # Wedding + guest relations
│   └── Policies/                          # GuestPartyPolicy, GuestTablePolicy
├── database/
│   ├── factories/                         # Guest, GuestParty, GuestTable, Wedding factories
│   ├── migrations/                        # Database schema migrations
│   └── seeders/                           # DatabaseSeeder + GuestSeeder (demo guest list)
├── public/
│   ├── build/                             # Compiled Vite assets (CSS/JS)
│   └── images/                            # Static imagery, mock vendors, event photos
├── resources/
│   ├── css/
│   │   └── app.css                        # Tailwind v4 theme, design tokens, utility classes
│   ├── js/
│   │   ├── app.js                         # Mobile navigation drawer & global listeners
│   │   ├── explore-vendors.js             # Client-side search, filtering, and modal popup
│   │   └── vendor-data.js                 # Mock dataset of 26 curated wedding vendors
│   └── views/
│       ├── admin/                         # Admin preview screens (vendor applications)
│       ├── auth/                          # Login & portal selection pages
│       ├── components/
│       │   ├── ws/                        # Workspace UI design system component library
│       │   ├── admin/                     # Admin-specific components
│       │   └── *.blade.php                # Global badges, search form, avatar, toggle
│       ├── layouts/                       # Application shell layouts
│       ├── partials/                      # Sidebars, topbars, headers, footers
│       ├── profile/ & settings/           # User settings views
│       ├── vendors/                       # Vendor exploration views
│       ├── workspace/                     # Couple dashboard views & public guest pages
│       ├── dashboard.blade.php            # Guest List & RSVP Command Center view
│       └── home.blade.php                 # Public marketplace landing page
├── routes/
│   ├── console.php                        # Artisan console commands
│   ├── web.php                            # Public marketing, auth, and root route definitions
│   └── workspace.php                      # Couple workspace and public guest invitation routes
├── tests/Feature/                         # GuestManagement, GuestInvitationRsvp, GuestCsv, ...
├── vendor/                                # Composer dependencies
├── vite.config.js                         # Vite & Tailwind build configuration
├── composer.json                          # PHP dependencies & autoloader
└── package.json                           # Node dependencies & build scripts
```

---

## 3. Architecture & Routing

### 3.1. Route Organization
Routes are decoupled cleanly between public/account pages and couple workspace features:
* **`routes/web.php`**:
  * `/` $\rightarrow$ Redirects to `/login`
  * `/login` & `/portal` $\rightarrow$ Unified sign-in and account type routing
  * `/home` & `/vendors` $\rightarrow$ Public directory and vendor search
  * `/profile` & `/settings/{section}` $\rightarrow$ Account management
  * `/admin/vendor-applications` $\rightarrow$ Admin preview portal
  * `/dashboard` & `/guests` $\rightarrow$ Legacy redirects pointing to `/workspace/guests`
  * `require __DIR__.'/workspace.php';` $\rightarrow$ Loads the workspace route module
* **`routes/workspace.php`**:
  * Prefix: `/workspace` (Route name prefix: `workspace.`), wrapped in `middleware('auth')`
  * Public Guest URLs: `/invitation/{token}`, `POST /invitation/{token}/rsvp` (throttled) and `/invitation/expired`

### 3.2. Guest Domain Model
Guest management uses three relational layers scoped to the owning couple's wedding:

* **`guest_parties`** — the invitation envelope/household (display name, side, VIP flag, ceremonies, invitation token and e-mail dispatch telemetry). Managed by `GuestParty`.
* **`guests`** — individual people inside a household (role, age group, RSVP status, dietary `json` tags, accessibility, transport, seating). Carries a denormalised `wedding_id` plus `guest_table_id`.
* **`guest_tables`** — physical venue tables (number, name, capacity, zone, sightline note). Bulk seating enforces capacity.

`WorkspaceController` resolves the signed-in couple via `Controller@activeWedding()` (latest wedding for the user). Guest routes are authenticated and policy-scoped (`GuestPartyPolicy`, `GuestTablePolicy`); the public RSVP page authenticates only by the unguessable `invitation_token`.

### 3.3. Complete Route Map

| Page | URL Path | Route Name | Controller Action |
| :--- | :--- | :--- | :--- |
| **Workspace Overview** | `/workspace/overview` | `workspace.overview` | `WorkspaceController@overview` |
| **My Weddings** | `/workspace/weddings` | `workspace.weddings` | `MyWeddingsController@index` |
| **Guest Management** | `/workspace/guests` | `workspace.guests` | `GuestController@index` |
| **Create Household** | `POST /workspace/guests` | `workspace.guests.store` | `GuestController@store` |
| **Update Household** | `PUT /workspace/guests/{party}` | `workspace.guests.update` | `GuestController@update` |
| **Delete Household** | `DELETE /workspace/guests/{party}` | `workspace.guests.destroy` | `GuestController@destroy` |
| **Bulk Mark Attending** | `PATCH /workspace/guests/bulk/attending` | `workspace.guests.bulk.attending` | `GuestController@bulkAttending` |
| **Bulk Assign Table** | `PATCH /workspace/guests/bulk/table` | `workspace.guests.bulk.table` | `GuestController@bulkAssignTable` |
| **Bulk Re-send** | `PATCH /workspace/guests/bulk/resend` | `workspace.guests.bulk.resend` | `GuestController@bulkResend` |
| **Re-send Invitation** | `POST /workspace/guests/{party}/resend` | `workspace.guests.resend` | `GuestController@resend` |
| **CSV Import / Export** | `POST /workspace/guests/import` · `GET /workspace/guests/export` | `workspace.guests.import` · `workspace.guests.export` | `GuestController@import` / `@export` |
| **Seating Tables** | `POST|PUT|DELETE /workspace/guest-tables` | `workspace.guest-tables.*` | `GuestTableController` |
| **Wedding Checklist** | `/workspace/checklist` | `workspace.checklist` | `WorkspaceController@checklist` |
| **Budget & Expense Hub** | `/workspace/budget` | `workspace.budget` | `WorkspaceController@budget` |
| **Budget Recommendations** | `/workspace/budget/recommendations` | `workspace.budget.recommendations` | `WorkspaceController@recommendations` |
| **My Bookings & Reservations** | `/workspace/bookings` | `workspace.bookings.index` | `MyBookingsController@index` |
| **Escrow Checkout** | `/workspace/bookings/checkout` | `workspace.bookings.checkout` | `WorkspaceController@checkout` |
| **Payment Confirmation** | `/workspace/bookings/payment-success` | `workspace.bookings.payment-success` | `WorkspaceController@paymentSuccess` |
| **Invoices & Tax Ledger** | `/workspace/bookings/invoices` | `workspace.bookings.invoices` | `WorkspaceController@invoices` |
| **Artisan Review** | `/workspace/bookings/review` | `workspace.bookings.review` | `WorkspaceController@review` |
| **Messages Hub** | `/workspace/messages` | `workspace.messages` | `WorkspaceController@messages` |
| **Notifications Center** | `/workspace/notifications` | `workspace.notifications` | `WorkspaceController@notifications` |
| **Digital Invitation Studio** | `/workspace/guests/invitation-studio` | `workspace.guests.studio` | `WorkspaceController@invitationStudio` |
| **Invitation Dispatch Monitor** | `/workspace/guests/dispatch` | `workspace.guests.dispatch` | `GuestController@dispatch` |
| **Public Guest RSVP** | `/invitation/{token}` | `guest.invitation` | `GuestInvitationController@show` |
| **Submit RSVP** | `POST /invitation/{token}/rsvp` | `guest.invitation.rsvp` | `GuestInvitationController@submit` |
| **Expired Invitation** | `/invitation/expired` | `guest.invitation.expired` | `GuestInvitationController@expired` |

---

## 4. Design System & UI Guardrails

All views adhere strictly to the WeddingSphere luxury nuptial palette and typography rules defined in `resources/css/app.css`:

### 4.1. Design Tokens & Color Palette
* **Wine / Burgundy (Primary Brand):**
  * `bg-wine` (`#732f46`), `hover:bg-wine-hover` (`#5f2338`), `text-wine-dark` (`#5c132e`)
* **Backgrounds & Soft Containers:**
  * Base background: `bg-bg` (`#fff8f6`)
  * Soft surfaces: `bg-bg-soft` (`#fbf1ef`), `bg-field` (`#fbf3f1`), `bg-chip` (`#f4eae8`)
* **Typography & Ink:**
  * Primary text: `text-ink` (`#2a1a1f`)
  * Secondary / muted: `text-muted` (`#6c5f63`), `text-muted-2` (`#8d7f83`)
* **Gold & Ceremony Accents:**
  * Escrow / Nekath / Pending badges: `bg-gold-bg` (`#fdebc9`), `text-gold-ink` (`#7a5a14`)
* **Success / Emerald:**
  * Verified / Active badges: `bg-[#e8efe9]`, text `#2f7544` / `#4f6f58`
* **Alert / Red:**
  * Bounces / Urgent dues: `bg-[#fde3e3]`, text `#b3262f` / `#c43d4b`

### 4.2. Layout Architecture
* **`layouts/dashboard.blade.php`**:
  * Used by all `/workspace/*` couple dashboard views.
  * Features a responsive collapsible sidebar (`partials/userdashboardnav.blade.php`), top header with notification alerts, and active couple chip.
* **`layouts/guest.blade.php`**:
  * Standalone, distraction-free luxury layout for external guests viewing invitations or RSVP forms.
* **`layouts/app.blade.php`**:
  * Public-facing layout for homepage and vendor discovery with header/footer.
* **`layouts/admin.blade.php`**:
  * Dedicated layout with `admin-sidebar` and `admin-topbar` for platform management.

### 4.3. UI Component Conventions (`resources/views/components/ws/`)
Always reuse existing components rather than rewriting raw HTML cards and buttons:
* `<x-ws.page-header title="..." subtitle="...">`: Standardizes page headers and action buttons.
* `<x-ws.card>` & `<x-ws.card-header>`: Standard rounded card with optional hover state.
* `<x-ws.stat-card>`: KPI metric card with progress bars, icons, and trend indicators.
* `<x-ws.badge tone="green|gold|wine|gray|red">`: Consistent status labels.
* `<x-ws.btn variant="primary|soft|outline|gold">`: Standardized buttons/links with icon support.
* `<x-ws.event-card>`: Multi-day ceremony summary card for My Weddings.
* `<x-ws.booking-card>`: Vendor reservation ledger card.
* `<x-ws.icon name="...">`: Dynamic SVG icon helper (supports check, calendar, map-pin, bell, etc.).

### 4.4. Sidebar Navigation Guardrail
In `resources/views/partials/userdashboardnav.blade.php`:
* Active item selection is governed by `@section('nav', '<Item Name>')` in each view.
* URLs must use the safe link closure: `$link = fn ($route) => Route::has($route) ? route($route) : '#'`.
* Never declare `$link` inside `<nav>`—keep it at the very top of `userdashboardnav.blade.php`.

---

## 5. State of Implementation

### Completed (Frontend Ready & Routed)
- [x] **User Dashboard Navigation**: Fully integrated sidebar with dynamic active states.
- [x] **Workspace Overview**: Countdown clock, KPI widgets, task progress, event timeline.
- [x] **My Weddings**: Multi-ceremony itinerary manager with progress milestones.
- [x] **Guest List & RSVP Command Center (Backend)**: `guest_parties` / `guests` / `guest_tables` schema, models, policies, form requests, server-side filters, sorting, pagination, household CRUD, bulk RSVP/seating/re-send, CSV import/export, dispatch monitor, seeded demo data and feature tests.
- [x] **Public Guest RSVP (Backend)**: Token-authenticated invitation page, live open telemetry, per-guest attendance/dietary/accessibility capture, declined-household handling and throttled submit route.
- [x] **Digital Invitation Studio**: Envelope preview, bilingual typography selection, seal styling.
- [x] **Invitation Dispatch & Telemetry**: Postmark / AWS SES bounce diagnostics, delivery telemetry.
- [x] **Wedding Checklist**: Auspicious Nekath timeline engine, task checklists with priority tags.
- [x] **Budget & Expenses Hub**: Allocation rings, financial ledger, escrow milestone tracking.
- [x] **Budget Nuptial Recommendations**: Package intelligence matching budgets to wedding sectors.
- [x] **My Bookings & Reservations**: Vendor reservation cards, status badges, contract summaries.
- [x] **Escrow Checkout & Payment**: 3D-Secure / CEFT / QR payment modal simulation.
- [x] **Certified Tax Invoices & Ledger**: RAMIS / IRD compliant invoice voucher presentation.
- [x] **Artisan Review Submission**: Nekath punctuality and artistry multi-criteria evaluation form.
- [x] **Artisan Messaging Hub**: Real-time chat layout with contract dossiers and emergency dispatch.
- [x] **Notifications & Telemetry Center**: Actionable feed for escrow releases, RSVPs, and alerts.
- [x] **Explore Vendors Directory**: Client-side search, category filters, and detail preview modal.
- [x] **Unified Login & Portal Selector**: Bride/Groom vs Vendor role selector.

### Pending / Backend Implementation Needed
- [ ] **Remaining Domain Schemas**: Relational schemas for the rest of the workspace (`events`, `tasks`, `budgets`, `bookings`, `invoices`, `messages`). Couple auth is wired (`LoginController` + `auth` middleware on `/workspace/*`); the guest domain is complete.
- [ ] **Digital Invitation Studio Persistence**: Persist theme/wording/seal choices (currently frontend only).
- [ ] **Live Payment Gateway**: Connecting Stripe / Commercial Bank IPG / LankaPay APIs.
- [ ] **Live Communications**: Connecting Postmark / AWS SES and WhatsApp Cloud API for dispatch (telemetry columns update, no provider calls yet).
- [ ] **PDF Generation**: Implementing server-side PDF exports for invoices and reports.

---

## 6. Development & Build Commands

* **Install Dependencies:**
  ```bash
  composer install
  npm install
  ```
* **Frontend Asset Build:**
  ```bash
  npm run build    # Compiles assets with Vite
  npm run dev      # Starts Vite HMR dev server
  ```
* **Local Server:**
  ```bash
  php artisan serve
  ```
* **Seed Demo Data:**
  ```bash
  php artisan migrate && php artisan db:seed   # GuestSeeder adds 140 households / ~270 guests / 26 tables
  ```
* **Run Tests:**
  ```bash
  php artisan test                             # Guest feature tests live in tests/Feature/Guest*.php
  ```
* **Asset Permissions Notice:**
  If running Vite outside Docker after building inside containers, ensure `public/build` is owned by your local user (`sudo chown -R $USER:$USER public/build`).
