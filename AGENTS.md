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
* **Database (Target):** SQLite (local development) / MySQL / PostgreSQL. Guest management, the digital invitation studio, couple-, vendor- and admin-side in-app notifications and private artisan chat are fully persisted (see §3.2–3.6); the remaining workspace modules (bookings, budget, checklist) still render sample datasets embedded in views/controllers.

---

## 2. Project Directory Structure

```text
weddingSphere/
├── app/
│   ├── Http/Controllers/
│   │   ├── Admin/
│   │   │   ├── CoupleManagementController.php # Couple-only directory, read-only profiles & status controls
│   │   │   ├── NotificationController.php # Admin notification center (filters, read, open)
│   │   │   └── ...                        # Audit, user, vendor application, activation controllers
│   │   ├── Auth/
│   │   │   └── LoginController.php        # Unified sign-in (validation stubbed)
│   │   ├── AccountController.php          # User profile & security settings
│   │   ├── ChatController.php             # Couple artisan chat pages, drafts, send & polling
│   │   ├── VendorChatController.php       # Vendor artisan chat pages, drafts, send & polling
│   │   ├── GuestController.php            # Guest list, households, seating, CSV, dispatch
│   │   ├── GuestInvitationController.php  # Public guest RSVP & expired token handlers
│   │   ├── GuestTableController.php       # Seating table CRUD
│   │   ├── InvitationStudioController.php # No-code invitation editor actions
│   │   ├── MyBookingsController.php       # Vendor reservations & contract ledger
│   │   ├── MyWeddingsController.php       # Multi-day ceremony & itinerary listing
│   │   ├── NotificationController.php     # Couple notification center (filters, live bell, read, open)
│   │   ├── PortalController.php           # Portal selector (Couple vs Vendor)
│   │   ├── VendorDashboardController.php  # Vendor dashboard, inquiries & portfolio
│   │   ├── VendorNotificationController.php # Vendor notification center (filters, live bell, read, open)
│   │   ├── Admin/
│   │   │   └── NotificationController.php # Admin notification center (admin-only, live bell)
│   │   ├── Concerns/
│   │   │   ├── BuildsNotificationBellResponse.php # Shared live polling JSON/popover payload
│   │   │   └── ManagesChatPortal.php      # Shared couple/vendor chat actions & JSON payloads
│   │   └── WorkspaceController.php        # Core couple workspace & dashboard pages
│   ├── Http/Requests/                     # Guest party / table / RSVP / invitation / chat requests
│   ├── Models/
│   │   ├── Conversation.php               # One chat thread per couple ↔ vendor storefront
│   │   ├── Message.php                    # Thread message (body + attachments)
│   │   ├── MessageAttachment.php          # Private-disk attachment metadata
│   │   ├── Guest.php                      # Individual guest + RSVP
│   │   ├── GuestParty.php                 # Household invitation unit
│   │   ├── GuestTable.php                 # Seating table
│   │   ├── InvitationAsset.php            # Uploaded invitation image
│   │   ├── InvitationDesign.php           # Draft + published invitation schema
│   │   ├── User.php                       # Base Eloquent user model (Notifiable)
│   │   └── Wedding.php                    # Wedding + guest + invitation relations
│   ├── Notifications/
│   │   ├── WorkspaceNotification.php      # Base database notification + payload shape
│   │   ├── RsvpReceived.php               # RSVP confirmed / declined / updated payload
│   │   ├── InquiryReceived.php            # New booking inquiry sent to the vendor owner
│   │   ├── InquiryResponded.php           # Vendor confirm / decline sent to the couple
│   │   ├── VendorApplicationUpdated.php   # Application decision & document review updates
│   │   ├── VendorActivated.php            # Storefront live notification to the vendor
│   │   ├── VendorApplicationSubmitted.php # New vendor application alert to every admin
│   │   ├── VendorDocumentUploaded.php     # Verification document upload alert to every admin
│   │   ├── SystemAlert.php                # Admin audit-failure and vendor-activation alerts
│   │   ├── ChatMessageReceived.php        # New artisan chat message alert (deduped while unread)
│   │   └── TestNotification.php           # In-app test alert from notification preferences
│   ├── Services/
│   │   └── ChatService.php                # Thread scoping, drafts, private attachments & alerts
│   ├── Support/
│   │   └── NotificationPreferences.php    # Per-user channel matrix, quiet hours, contact details
│   ├── Policies/                          # GuestPartyPolicy, GuestTablePolicy, ConversationPolicy
│   └── Invitations/                       # BlockRegistry, PresetRegistry, InvitationDesignService
├── database/
│   ├── factories/                         # Guest, GuestParty, GuestTable, Wedding, Conversation, Message factories
│   ├── migrations/                        # Database schema migrations
│   └── seeders/                           # DatabaseSeeder, GuestSeeder, InvitationDesignSeeder, NotificationSeeder, ChatSeeder
├── public/
│   ├── build/                             # Compiled Vite assets (CSS/JS)
│   └── images/                            # Static imagery, mock vendors, event photos
├── resources/
│   ├── css/
│   │   └── app.css                        # Tailwind v4 theme, design tokens, utility classes
│   ├── js/
│   │   ├── app.js                         # Mobile navigation drawer, bell popover & global listeners
│   │   ├── chat.js                        # Messenger-style chat dock, page search & polling
│   │   ├── explore-vendors.js             # Client-side search, filtering, and modal popup
│   │   ├── invitation-studio.js           # Invitation editor autosave + live preview
│   │   ├── studio-color.js                # Studio colour picker (curated swatches + hex)
│   │   └── vendor-data.js                 # Mock dataset of 26 curated wedding vendors
│   └── views/
│       ├── admin/                         # Admin preview screens (vendor applications)
│       ├── auth/                          # Login & portal selection pages
│       ├── components/
│       │   ├── ws/                        # Workspace UI design system component library
│       │   ├── invitation/                # Invitation block wrapper component
│       │   ├── admin/                     # Admin-specific components
│       │   └── *.blade.php                # Global badges, search form, avatar, toggle
│       ├── invitation/                    # Shared invitation shell, motif + 12 block partials
│       ├── layouts/                       # Application shell layouts
│       ├── partials/                      # Sidebars, topbars, headers, footers, chat partials
│       ├── profile/ & settings/           # User settings views
│       ├── vendor/                        # Vendor dashboard pages (inquiries, messages, ...)
│       ├── vendors/                       # Vendor exploration views
│       ├── workspace/                     # Couple dashboard views (messages, ...) & public guest pages
│       ├── dashboard.blade.php            # Guest List & RSVP Command Center view
│       └── home.blade.php                 # Public marketplace landing page
├── routes/
│   ├── console.php                        # Artisan console commands
│   ├── web.php                            # Public marketing, auth, and root route definitions
│   └── workspace.php                      # Couple workspace, studio and public guest invitation routes
├── tests/Feature/                         # Guest*, InvitationStudio, Notification*, ChatTest, ...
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
  * `/setting/profile` & `/setting/{section}` $\rightarrow$ Authenticated account settings (`security|notifications|connected|billing|sessions`); notification preference POST routes live under `/setting/notifications/*`
  * `/admin/vendor-applications` $\rightarrow$ Admin preview portal
  * `/dashboard` & `/guests` $\rightarrow$ Legacy redirects pointing to `/workspace/guests`
  * `require __DIR__.'/workspace.php';` $\rightarrow$ Loads the workspace route module
* **`routes/workspace.php`**:
  * Prefix: `/workspace` (Route name prefix: `workspace.`), wrapped in `middleware('auth')`
  * Couple artisan chat: `/workspace/messages` plus `live`, `list`, `thread/{conversation}`, `draft`, `start`, `{conversation}/send`, `{conversation}/read` and `attachments/{attachment}`
  * Public Guest URLs: `/invitation/{token}`, `POST /invitation/{token}/rsvp` (throttled) and `/invitation/expired`
* **`routes/vendors.php`**:
  * Public vendor directory, profile and inquiry endpoints (`/vendors`, `/vendors/{vendor:slug}`, `POST /vendors/{vendor:slug}/inquire`)
  * Vendor registration, role-specific dashboard and portfolio (`/vendor/register`, `/vendor/dashboard`, `/vendor/portfolio`)
  * Vendor notification center (`/vendor/notifications`, `live`, `read-all`, `{notification}/read` and `{notification}/open`), all wrapped in `middleware('auth')`
  * Vendor artisan chat: `/vendor/messages` plus `live`, `list`, `thread/{conversation}`, `draft`, `start`, `{conversation}/send`, `{conversation}/read` and `attachments/{attachment}`, all wrapped in `middleware('auth')`
* **`routes/admin.php`**:
  * Admin preview and review pages (`/admin/overview`, `/admin/analytics`, `/admin/categories`, `/admin/vendor-applications*`, `/admin/audit*`) — still unauthenticated pending the admin guard
  * Admin notification center (`/admin/notifications`, `live`, `read-all`, `{notification}/read`, `{notification}/open`), wrapped in `middleware('auth')` and restricted to `role === 'admin'`

### 3.2. Guest Domain Model
Guest management uses three relational layers scoped to the owning couple's wedding:

* **`guest_parties`** — the invitation envelope/household (display name, side, VIP flag, ceremonies, invitation token and e-mail dispatch telemetry). Managed by `GuestParty`.
* **`guests`** — individual people inside a household (role, age group, RSVP status, dietary `json` tags, accessibility, transport, seating). Carries a denormalised `wedding_id` plus `guest_table_id`.
* **`guest_tables`** — physical venue tables (number, name, capacity, zone, sightline note). Bulk seating enforces capacity.

`WorkspaceController` resolves the signed-in couple via `Controller@activeWedding()` (latest wedding for the user). Guest routes are authenticated and policy-scoped (`GuestPartyPolicy`, `GuestTablePolicy`); the public RSVP page authenticates only by the unguessable `invitation_token`.

### 3.3. Digital Invitation Design Model
The invitation editor is a no-code, block-based system persisted as JSON in `invitation_designs.schema`:

* **Two rows per wedding** — one `draft` (the editable copy) and one `published` (the snapshot guests see). A unique `(wedding_id, status)` index enforces this; publishing copies the draft over the published row. Draft edits never leak to guests until **Publish** is pressed, and **Unpublish** removes the live snapshot.
* **Resolution order** (`InvitationDesignService::schemaFor`) — published snapshot → personalised default preset (`kandyan`) when nothing is published. The draft is never used for public rendering.
* **Schema shape** — `theme` (palette tokens, display/body/script/secondary fonts, primary + secondary language, motif, motif opacity, envelope/seal/liner) · `blocks[]` (`id`, `type`, `visible`, `settings`, `props`) · `rsvp` (deadline and form toggles). `normalize()` merges defaults, assigns/replaces block IDs, deduplicates IDs, enforces a single `rsvp` block and caps block count.
* **Block catalog** (`app/Invitations/BlockRegistry.php`, 12 blocks) — `hero`, `blessing`, `verse`, `countdown`, `itinerary`, `venue`, `dress_code`, `image`, `divider`, `spacer`, `rsvp`, `footer`. Gallery, story timeline, gift registry and FAQ are intentionally excluded. Each definition carries editor metadata, defaults, per-field validation rules and maps to `resources/views/invitation/blocks/{type}.blade.php`.
* **Presets** (`config/invitation.php` + `PresetRegistry`) — `kandyan`, `ceylon`, `ivory`, `twilight`, `lotus`, `modern`. A preset builds a full schema and is personalised with the couple's names, date, venue and monogram.
* **Whitelisted theming** — fonts, palettes, motifs and languages come from `config/invitation.php`; arbitrary font URLs or colours are rejected. English, Sinhala (`Noto Serif Sinhala`) and Tamil (`Noto Sans Tamil`) are supported.
* **Rendering** — `resources/views/invitation/shell.blade.php` turns the theme into CSS custom properties (`--inv-accent`, `--inv-ink`, `--inv-bg`, `--inv-soft`, `--inv-metallic`, font stacks) and renders each visible block. The same shell powers the public guest page (`workspace/guest/invitation`) and the authenticated studio preview (`invitation/preview`).
* **Assets** — uploaded images live in `invitation_assets` (public disk) and are referenced by integer ID from block props; the schema request verifies each selected asset belongs to the same wedding.
* **Studio interaction** — `resources/js/invitation-studio.js` serialises `data-path` inputs into the schema, debounces autosaves to `PATCH /workspace/guests/invitation-studio/draft`, then reloads the iframe preview while keeping the preview's scroll position. Block cards are collapsible (state remembered in `localStorage`). Block add/remove/reorder and preset changes are server form actions (full reload); only itinerary repeater rows are cloned client-side.
* **Colour picker** — `resources/views/components/studio/color-input.blade.php` + `resources/js/studio-color.js` render a swatch trigger over one hidden `data-path` input. The popover is fully in-app: curated swatches from `config('invitation.swatches')`, a saturation/brightness square, a hue rail and an inline hex field (no native `input[type=color]`). It is placed inside the visible area below the sticky topbar and caps its own height, so it scrolls internally on short screens. Palette shortcuts update it through `window.__STUDIO_COLOR__`.

### 3.4. Complete Route Map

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
| **Messages Hub** | `/workspace/messages` | `workspace.messages` | `ChatController@index` |
| **Messages Unread Poll** | `GET /workspace/messages/live` | `workspace.messages.live` | `ChatController@live` |
| **Messages List Partial** | `GET /workspace/messages/list` | `workspace.messages.list` | `ChatController@list` |
| **Message Thread Partial** | `GET /workspace/messages/thread/{conversation}` | `workspace.messages.thread` | `ChatController@thread` |
| **Chat Draft Lookup** | `GET /workspace/messages/draft` | `workspace.messages.draft` | `ChatController@draft` |
| **Start Conversation** | `POST /workspace/messages/start` | `workspace.messages.start` | `ChatController@start` |
| **Send Message** | `POST /workspace/messages/{conversation}/send` | `workspace.messages.send` | `ChatController@send` |
| **Mark Thread Read** | `POST /workspace/messages/{conversation}/read` | `workspace.messages.read` | `ChatController@read` |
| **Private Attachment** | `GET /workspace/messages/attachments/{attachment}` | `workspace.messages.attachments` | `ChatController@attachment` |
| **Notifications Center** | `/workspace/notifications` | `workspace.notifications` | `NotificationController@index` |
| **Notifications Bell Poll** | `GET /workspace/notifications/live` | `workspace.notifications.live` | `NotificationController@live` |
| **Mark Notification Read** | `PATCH /workspace/notifications/{notification}/read` | `workspace.notifications.read` | `NotificationController@read` |
| **Open Notification** | `POST /workspace/notifications/{notification}/open` | `workspace.notifications.open` | `NotificationController@open` |
| **Mark All Read** | `POST /workspace/notifications/read-all` | `workspace.notifications.read-all` | `NotificationController@readAll` |
| **Digital Invitation Studio** | `/workspace/guests/invitation-studio` | `workspace.guests.studio` | `InvitationStudioController@index` |
| **Studio Draft Autosave** | `PATCH /workspace/guests/invitation-studio/draft` | `workspace.guests.studio.draft` | `InvitationStudioController@saveDraft` |
| **Studio Preview** | `/workspace/guests/invitation-studio/preview` | `workspace.guests.studio.preview` | `InvitationStudioController@preview` |
| **Publish / Unpublish** | `POST /workspace/guests/invitation-studio/publish` · `/unpublish` | `workspace.guests.studio.publish` · `.unpublish` | `InvitationStudioController@publish` / `@unpublish` |
| **Apply Preset** | `POST /workspace/guests/invitation-studio/preset` | `workspace.guests.studio.preset` | `InvitationStudioController@applyPreset` |
| **Block Add / Remove / Move** | `POST /blocks` · `DELETE /blocks/{block}` · `POST /blocks/{block}/move` | `workspace.guests.studio.blocks.*` | `InvitationStudioController@addBlock` / `@removeBlock` / `@moveBlock` |
| **Invitation Image Upload** | `POST /workspace/guests/invitation-studio/assets` | `workspace.guests.studio.assets` | `InvitationStudioController@uploadAsset` |
| **Invitation Dispatch Monitor** | `/workspace/guests/dispatch` | `workspace.guests.dispatch` | `GuestController@dispatch` |
| **Public Guest RSVP** | `/invitation/{token}` | `guest.invitation` | `GuestInvitationController@show` |
| **Submit RSVP** | `POST /invitation/{token}/rsvp` | `guest.invitation.rsvp` | `GuestInvitationController@submit` |
| **Expired Invitation** | `/invitation/expired` | `guest.invitation.expired` | `GuestInvitationController@expired` |
| **Vendor Dashboard** | `/vendor/dashboard` | `vendor.dashboard` | `VendorDashboardController@index` |
| **Vendor Notifications Center** | `/vendor/notifications` | `vendor.notifications` | `VendorNotificationController@index` |
| **Vendor Notifications Bell Poll** | `GET /vendor/notifications/live` | `vendor.notifications.live` | `VendorNotificationController@live` |
| **Vendor Mark Notification Read** | `PATCH /vendor/notifications/{notification}/read` | `vendor.notifications.read` | `VendorNotificationController@read` |
| **Vendor Open Notification** | `POST /vendor/notifications/{notification}/open` | `vendor.notifications.open` | `VendorNotificationController@open` |
| **Vendor Mark All Read** | `POST /vendor/notifications/read-all` | `vendor.notifications.read-all` | `VendorNotificationController@readAll` |
| **Vendor Messages Hub** | `/vendor/messages` | `vendor.messages` | `VendorChatController@index` |
| **Vendor Messages Unread Poll** | `GET /vendor/messages/live` | `vendor.messages.live` | `VendorChatController@live` |
| **Vendor Messages List Partial** | `GET /vendor/messages/list` | `vendor.messages.list` | `VendorChatController@list` |
| **Vendor Message Thread Partial** | `GET /vendor/messages/thread/{conversation}` | `vendor.messages.thread` | `VendorChatController@thread` |
| **Vendor Chat Draft Lookup** | `GET /vendor/messages/draft` | `vendor.messages.draft` | `VendorChatController@draft` |
| **Vendor Start Conversation** | `POST /vendor/messages/start` | `vendor.messages.start` | `VendorChatController@start` |
| **Vendor Send Message** | `POST /vendor/messages/{conversation}/send` | `vendor.messages.send` | `VendorChatController@send` |
| **Vendor Mark Thread Read** | `POST /vendor/messages/{conversation}/read` | `vendor.messages.read` | `VendorChatController@read` |
| **Vendor Private Attachment** | `GET /vendor/messages/attachments/{attachment}` | `vendor.messages.attachments` | `VendorChatController@attachment` |
| **Admin Notifications Center** | `/admin/notifications` | `admin.notifications` | `Admin\NotificationController@index` |
| **Admin Notifications Bell Poll** | `GET /admin/notifications/live` | `admin.notifications.live` | `Admin\NotificationController@live` |
| **Admin Mark Notification Read** | `PATCH /admin/notifications/{notification}/read` | `admin.notifications.read` | `Admin\NotificationController@read` |
| **Admin Open Notification** | `POST /admin/notifications/{notification}/open` | `admin.notifications.open` | `Admin\NotificationController@open` |
| **Admin Mark All Read** | `POST /admin/notifications/read-all` | `admin.notifications.read-all` | `Admin\NotificationController@readAll` |
| **Couple Management Directory** | `/admin/couples` | `admin.couples` | `CoupleManagementController@index` |
| **Couple Directory CSV Export** | `GET /admin/couples/export` | `admin.couples.export` | `CoupleManagementController@export` |
| **Couple Profile** | `/admin/couples/{user}` | `admin.couples.show` | `CoupleManagementController@show` |
| **Update Couple Account Status** | `POST /admin/couples/{user}/status` | `admin.couples.status.update` | `CoupleManagementController@updateStatus` |
| **Notification Preferences** | `/setting/notifications` | `settings.show` (`notifications`) | `AccountController@settings` |
| **Save Channel Matrix** | `POST /setting/notifications/channels` | `settings.notifications.channels` | `AccountController@updateNotificationChannels` |
| **Save Quiet Hours** | `POST /setting/notifications/quiet-hours` | `settings.notifications.quiet-hours` | `AccountController@updateQuietHours` |
| **Save Notification Contacts** | `POST /setting/notifications/contact` | `settings.notifications.contact` | `AccountController@updateNotificationContact` |
| **Send Test In-App Alert** | `POST /setting/notifications/test` | `settings.notifications.test` | `AccountController@sendTestNotification` |

### 3.5. In-App Notifications
Couple-, vendor- and admin-side notifications share Laravel's built-in database channel (`User` uses `Notifiable`):

* **Table** — `notifications` (`uuid` PK, `type`, `notifiable_type`/`notifiable_id`, `data` JSON, nullable `read_at`, timestamps, unread index). Access via `$user->notifications()` / `$user->unreadNotifications()`.
* **Payload** (`WorkspaceNotification`, base class) — `category` (`guests|bookings|messages|system|inquiries|application`), `tone` (`green|red|wine|gold`), `icon`, `tag`, `title`, `body` (plain text, escaped in views), `reference`, `action_label`, `action_url`, `wedding_id`, `meta`. Concrete notifications live in `app/Notifications/`.
* **Couple trigger** — `GuestInvitationController@submit` dispatches `RsvpReceived` to the wedding owner after commit. Variant is `confirmed` (green "Attending"), `declined` (wine "Declined") or `updated` (gold "RSVP Updated" when the household resubmits with changed answers). `RsvpReceived::signatureFor()` fingerprints the household's answers; identical resubmissions create no duplicate. `meta.party_id` and `meta.signature` support dedupe.
* **Vendor triggers**:
  * `ExploreVendorsController@inquire` dispatches `InquiryReceived` (category `inquiries`, gold "New Inquiry") to the vendor owner after the inquiry is stored.
  * `VendorDashboardController@updateInquiry` dispatches `InquiryResponded` (category `bookings`; green "Booking Confirmed" or wine "Booking Declined") to the signed-in couple only when the status actually changes.
  * `VendorApplicationDecisionService` dispatches `VendorApplicationUpdated` (category `application`) on `requestDocuments`, `approve` and `reject` after the transaction; `VendorApplicationDocumentService` does the same for `accept` and `requestReplacement` (with document version metadata).
  * `VendorActivationService@activate` dispatches `VendorActivated` (category `application`, green "Storefront Live") to the vendor owner after activation.
* **Admin triggers**:
  * `VendorRegistrationController@store` dispatches `VendorApplicationSubmitted` (category `application`, gold "New Application") to every `role === 'admin'` user after the registration transaction commits.
  * `VendorApplicationDocumentService@uploadReplacement` dispatches `VendorDocumentUploaded` (category `application`, gold "Document Uploaded", documents anchor URL) to every administrator after the upload transaction commits.
  * `Admin\AuditLogController@verify` dispatches `SystemAlert::auditChainFailed()` / `SystemAlert::auditVerificationError()` (category `system`) to every administrator when verification finds a broken record or throws; repeat failures are deduped while an identical alert is unread. Error details are not leaked into the body.
  * `VendorActivationService@activate` dispatches `SystemAlert::vendorActivated()` (category `system`, green "Vendor Live") to every administrator after activation, including the acting administrator's name when present.
* **Controller & scoping** — `NotificationController` keeps the couple route name `workspace.notifications`; `VendorNotificationController` owns `vendor.notifications` and redirects non-vendor accounts to `vendor.register`; `Admin\NotificationController` owns `admin.notifications` and aborts 403 for non-admin accounts. Every query is scoped to `$request->user()->notifications()`, so another user's notification ID returns 404. `open` marks read then redirects only to a same-host `action_url` (otherwise falls back to the portal center).
* **Live polling** — `BuildsNotificationBellResponse` (`app/Http/Controllers/Concerns/`) powers `GET .../notifications/live` for all three portals, returning `{unread, count_label, popover_html}` with `Cache-Control: no-store`. The popover HTML is shared with the initial render through `resources/views/components/ws/notification-popover.blade.php`, so routes, scoping and escaped plain-text copy stay identical. `resources/js/app.js` polls the bell (default 30s) while the tab is visible, updates the unread badge/aria-label and refreshes the popover, and retries on focus/visibility change. Bells only poll when they have an `:index-url` (or explicit `:live-url`), so fallback bells never poll another portal's endpoint.
* **Preferences** — `NotificationPreferences` (`app/Support/NotificationPreferences.php`) stores a per-user JSON payload in `users.notification_preferences` (channels matrix, quiet hours, contact details). The authenticated `/setting/notifications` page persists the channels matrix, quiet hours (`Asia/Colombo`, validated `H:i` start/end) and contact details via real POSTs, and includes a **Send Test In-App Alert** button that creates a real `TestNotification` for the signed-in user. `WorkspaceNotification::via()` gates in-app delivery by category mapping (`guests→guest_replies`, `bookings→payments`, `messages/inquiries/application→vendor_messages`); `system` always bypasses. Quiet hours suppress non-urgent topics while urgent topics (`payments`, `auspicious_time`) and `system` still deliver. Only the App channel is wired for delivery; email/text/WhatsApp choices are saved for future channels and the UI says so.
* **Seeder** — `NotificationSeeder` builds demo data from real seeded records for every portal: couple RSVP notifications from seeded households, one vendor `InquiryReceived` notification backed by a real `VendorInquiry` between the seeded couple and vendor, and one admin `SystemAlert::vendorActivated()` notification for a real approved vendor. Each portal is skipped independently if it already has notifications, and the inquiry lookup is idempotent.
* **Couple UI** — `resources/views/workspace/notifications.blade.php` is fully data-driven: category tabs (All + RSVP Replies always; Bookings/Messages/System appear once such notifications exist), server-side category & `unread=1` filters, pagination (`vendor.pagination.ws`), mark-read/mark-all-read/open forms, real stat cards. Copy is plain language; the old static dispatch-channel toggles and sample cards were removed (preferences live on `/setting/notifications`).
* **Vendor UI** — `resources/views/vendor/notifications.blade.php` extends `layouts.vendor-dashboard` and mirrors the couple center for the vendor portal: All + Inquiries always, Application/System tabs appear once such notifications exist, category & unread filters, stat cards, mark-read/mark-all-read/open forms, quick links to the dashboard anchors and public storefront. Vendor notifications appear under the bell topbar; there is no sidebar item.
* **Admin UI** — `resources/views/admin/notifications.blade.php` extends `layouts.admin` and lists All + Applications always, System once such notifications exist, with category/unread filters, stat cards, pagination, mark-read/mark-all-read/open forms and quick links to vendor applications, audit log and admin overview. Plain-language trigger notes explain which vendor actions alert admins.
* **Bell popover component** — `<x-ws.notification-bell>` (`resources/views/components/ws/notification-bell.blade.php`) renders the bell, unread badge (`data-bell-count`, hidden at zero) and a compact popover (`data-notification-popover`) with the signed-in user's latest 6 notifications, unread styling, open/mark-read forms, mark-all-read and an optional **View all notifications** link via `:index-url`. It reads the user's notifications directly when no `:notifications`/`:unread-count` props are passed, and accepts `read-route`, `read-all-route`, `open-route`, `limit`, `empty-title` and `empty-message` props for reuse in other portals. Without JS, an `:index-url` bell falls back to that link.
* **Where it is used** — the couple dashboard (`layouts/dashboard`) passes `route('workspace.notifications')`; the vendor dashboard (`layouts/vendor-dashboard`) passes `route('vendor.notifications')` along with the vendor read/open route names; the admin topbar (`partials/admin-topbar`) passes `route('admin.notifications')` with the admin read/open route names for signed-in administrators (other accounts keep the generic bell); the authenticated public/vendor header (`partials/header`) renders `<x-ws.notification-bell>` with no "View all" link, while guests see no bell on public pages. Popover toggle/close behavior lives in `resources/js/app.js` and supports multiple bells per page.
* **No sidebar item** — notifications are reached from the topbar bell only; there is no sidebar item in any portal.
* **Chat trigger** — `ChatService@sendMessage` dispatches `ChatMessageReceived` (category `messages`, green, body is the message text or "Sent an attachment") to the other participant after commit. Alerts are deduped while an unread alert exists for the same conversation (`meta.conversation_id`); `action_url` points to the recipient portal's full Messages thread (`/workspace/messages?conversation=…` or `/vendor/messages?conversation=…`) so it fits the existing `messages → vendor_messages` preference and quiet-hours gating.
* **Not included yet** — email delivery, text/WhatsApp delivery, and genuine booking/payout notification triggers (blocked until the bookings and payouts modules are persisted; `system` alerts, preferences and artisan chat alerts are wired). New categories automatically light up their tab and are styled by the same tone maps.

### 3.6. Artisan Chat
Private one-to-one messaging between a couple and an approved vendor storefront (separate from booking requests and inquiries, which stay on the vendor's consolidated `/vendor/bookings` page; the legacy `/vendor/inquiries` URL redirects there with its `?inquiry=` selection):

* **Tables** — `conversations` (unique `(couple_id, vendor_id)`, `couple_last_read_message_id`, `vendor_last_read_message_id`, `last_message_at`), `messages` (`conversation_id`, `sender_id`, nullable `body`) and `message_attachments` (`message_id`, `disk`, `path`, `original_name`, `mime_type`, `size`). Models: `Conversation`, `Message`, `MessageAttachment`; `User::conversations()` / `Vendor::conversations()` relations.
* **Access & drafts** — `ConversationPolicy` and portal checks in `ManagesChatPortal` keep each thread scoped to its couple and the vendor owner; wrong portal roles get 403 and non-participants/other vendors get 404. Couples draft against any approved, publicly visible vendor slug; vendors draft only from a `VendorInquiry` owned by their storefront (`vendor_id`) and linked to a signed-in couple (`user_id`), optionally passing `inquiry`.
* **Validation & private files** — `SendChatMessageRequest` accepts body (≤4,000 chars) and/or 1–3 attachments (JPG/PNG/WebP/PDF, ≤10 MB each); an empty message is rejected. `ChatService` stores uploads on the private `local` disk under `chat/{conversation_id}/` with UUID names and rolls back stored files on failure. Attachments are streamed through authenticated, participant-scoped `attachments/{attachment}` routes (`X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`), never via public URLs. No fake "encrypted" claims.
* **Messenger-style dock** — `<x-ws.chat-dock>` (`resources/views/components/ws/chat-dock.blade.php`) is mounted in `layouts/dashboard` (couple) and `layouts/vendor-dashboard` (vendor), hidden on the full `workspace.messages*` / `vendor.messages*` pages and absent for admins/guests/public pages. A floating launcher opens a single panel (full-screen on mobile, bottom-right on desktop): list view with search, thread or draft view with back button, status remembered per portal in `sessionStorage`. `resources/js/chat.js` handles open/close, list↔thread switching, AJAX send/start/read, composer validation, chip previews and polling (launcher unread 30s, open list 15s, active thread 5s; paused while hidden and refreshed on focus/visibility).
* **Partial reuse** — `resources/views/partials/chat/{list,thread,messages,composer,draft}.blade.php` power both the dock and the full pages (`resources/views/workspace/messages/index.blade.php`, `resources/views/vendor/messages/index.blade.php`). Full pages work without JS for sending, render a draft when `?vendor=` / `?couple=` (`&inquiry=`) is present, mark the visible thread read on render, and expose the same polling partial endpoints.
* **Entry points & navigation** — public/couple vendor profile shows **Message Artisan** (`data-chat-open-vendor`), vendor inquiries show **Message couple** for inquiries with a linked `user_id` (`data-chat-open-couple`, `data-chat-open-inquiry`) alongside Email Couple. Both portals have a Messages sidebar entry with a live unread badge (`data-chat-nav-badge`), and bells/notification centers link into the same threads. Entry points remain ordinary links to the full page when JS/dock is unavailable.
* **Seeder** — `ChatSeeder` (called from `DatabaseSeeder`) idempotently creates two demo conversations between the demo couple and the first approved storefronts with realistic messages and asymmetric read watermarks so both portals show unread state; `ChatTest` covers scoping, validation, private attachments, unread/read, drafts, polling payloads, notifications, dock mounting, entry points and the seeder. `MockAccountsSeeder` (also called from `DatabaseSeeder`) adds an independent mock couple (`couple2@weddingsphere.lk`) and mock vendor (`vendor2@weddingsphere.lk`), each password `password`, with a dedicated approved storefront ("Aurelia Gardens") and one seeded conversation between them; the existing 26 directory storefronts stay owned by `vendor@weddingsphere.lk`. `MockAccountsSeederTest` covers idempotency, portal access and isolation from legacy threads.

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
  * Standalone, distraction-free luxury layout for external guests viewing invitations, RSVP forms and the expired-invitation page.
  * Non-sticky minimal header with a centered WeddingSphere logo and the Ambiance toggle absolutely positioned on the right; intentionally has no guest navigation links or profile/user badge.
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
* `<x-studio.color-input path="..." :value="..." label="...">`: Studio colour picker over a single `data-path` input — curated 8-column swatch grid, saturation/brightness square, hue rail and inline hex field, all in-app.
* Studio editor nesting rule: repeater/container panels stay white with a hairline border; only the individual controls (inputs, selects, textareas, toggles) carry the `#fbf1ef` field tint. Never tint a container and its controls with the same colour — they become indistinguishable.
* `<x-admin.account-status-dialog>`: Dialog and JS shared by the Couple Management views for status change confirmation (reason required; posts to the opener's status update action).

### 4.4. Sidebar Navigation Guardrail
In `resources/views/partials/userdashboardnav.blade.php`:
* Active item selection is governed by `@section('nav', '<Item Name>')` in each view.
* URLs must use the safe link closure: `$link = fn ($route) => Route::has($route) ? route($route) : '#'`.
* Never declare `$link` inside `<nav>`—keep it at the very top of `userdashboardnav.blade.php`.

### 4.5. Invitation Rendering Guardrails
* Every invitation block is wrapped in `<x-invitation.block :settings="$settings">`, which applies the shared width / background / padding / alignment settings.
* Render via theme tokens (`var(--inv-accent)`, `--inv-ink`, `--inv-bg`, `--inv-soft`, `--inv-metallic`, `--inv-display`, `--inv-body`, `--inv-script`, `--inv-secondary`) instead of hard-coded brand colours, so palettes remain swappable.
* Solid `--inv-accent` is only for small elements whose content is white (buttons, chips, seals). Large surfaces (block bands, highlighted rows) use `--inv-accent-soft` (a 10% accent tint over the background) with `--inv-accent-line` borders, so accent-coloured block content never sits on a solid accent fill.
* The block `background` setting is `none` / `soft` / `theme`, where `theme` renders the accent tint — the editor labels it "Accent tint".
* Secondary-language copy renders only when `theme.languages.secondary !== 'none'` and the block supplies a `*_secondary` field.
* The public guest layout stays intentionally minimal: no visitor-facing navigation links, Gift Registry/Photo Album placeholders or profile badge; keep the WeddingSphere logo centered and the header non-sticky. The expired-invitation page links only to the FAQ (no Travel & Lodging Guides link).
* The RSVP block does not render a Travel & Transport selector. `transport_preference` remains validated/stored on the backend for guest-management compatibility, but it is not part of the public invitation form. The Accept and Decline options carry check and × icons respectively.
* The studio must never invent markup for blocks; add a definition in `BlockRegistry`, its Blade partial in `resources/views/invitation/blocks/`, and the editor automatically inherits fields and validation.

---

## 5. Progress Tracker

_Last updated: 31 Dec 2026_

**Finished** = shipped and tested · **In Progress** = active work · **On Hold** = designed, paused · **Upcoming** = approved, not started.

### Finished
- [x] **Auth, portals & account settings**: login, couple/vendor registration, portal selector, profile and account settings pages.
- [x] **Workspace overview, weddings, checklist, budget, bookings, messages (UI)**: routed couple dashboard pages; several still render sample data (see Upcoming).
- [x] **Guest management (backend)**: `guest_parties` / `guests` / `guest_tables` schema, models, policies, form requests, filters, sorting, pagination, household CRUD, bulk RSVP/seating/re-send, CSV import/export, dispatch monitor, seeded demo data and feature tests.
- [x] **Public guest RSVP (backend)**: token-authenticated invitation page, open counting, per-guest attendance/dietary/accessibility capture, declined-household handling, throttled submit route.
- [x] **Digital invitation studio (backend)**: no-code block editor, 6 presets, 12 block types, whitelisted fonts/palettes/motifs, theme tokens, draft autosave, live preview, publish/unpublish snapshot workflow, image uploads, seeded published demo design.
- [x] **Studio polish**: curated 36-swatch colour picker, accent-tint large surfaces, editorial itinerary rows, collapsible block cards, preview scroll retention.
- [x] **Guest invitation cleanup**: public guest layout uses a non-sticky header with a centered WeddingSphere logo, right-positioned Ambiance toggle and no guest navigation links or profile badge; the RSVP form drops the Travel & Transport section (backend `transport_preference` validation/storage retained) and shows an × icon on Decline alongside the Accept check; the expired page drops the Travel & Lodging Guides link; covered by `GuestInvitationRsvpTest`.
- [x] **Project documentation**: `README.md` rewritten as a concise WeddingSphere overview with quick start, demo accounts, common commands, limitations and a link to `AGENTS.md`.
- [x] **Notifications (couple-side in-app)**: `notifications` table + database channel, `RsvpReceived` notification on guest RSVP submit/update (confirmed/declined/updated variants, resubmission dedupe), real notification center with category/unread filters, pagination, mark read/read-all/open, reusable `<x-ws.notification-bell>` popover with unread badge, `NotificationSeeder`, plain-language copy, feature tests.
- [x] **Notifications (vendor-side in-app)**: vendor notification center at `/vendor/notifications` (category/unread filters, stats, read/read-all/open, safe same-host redirects) and vendor bell in `layouts/vendor-dashboard`; triggers for new inquiries (`InquiryReceived`), vendor inquiry responses to couples (`InquiryResponded`), application decisions/document reviews (`VendorApplicationUpdated`) and storefront activation (`VendorActivated`); scoping/no-sidebar-item coverage in `VendorNotificationTest`.
- [x] **Notifications (admin-side in-app)**: admin notification center at `/admin/notifications` (category/unread filters, stats, read/read-all/open, safe same-host redirects, admin-only enforcement) and admin bell in `partials/admin-topbar`; triggers for new vendor application submissions (`VendorApplicationSubmitted`), verification document uploads (`VendorDocumentUploaded`), audit chain failures/verification errors and vendor activation (`SystemAlert`) to every `role === 'admin'` user; coverage in `AdminNotificationTest`.
- [x] **Notifications (live bell polling)**: shared `BuildsNotificationBellResponse` trait + `.../notifications/live` endpoints for couple, vendor and admin bells, shared `notification-popover` partial, `Cache-Control: no-store`, unread/empty-state queries, escaped plain-text HTML and visibility-aware polling in `resources/js/app.js`.
- [x] **Notification preferences (backend + UI)**: authenticated `/setting/notifications` page persisted per user (`notification_preferences` JSON) — channel matrix, quiet hours in Colombo time with validation, contact details, in-app test alert, `WorkspaceNotification::via()` channel/quiet-hours gating, `NotificationPreferencesTest`.
- [x] **Notification seeding (all portals)**: `NotificationSeeder` now seeds couple RSVP alerts, a vendor inquiry alert from a real `VendorInquiry`, and an admin vendor-live `SystemAlert` from a real approved vendor; idempotent and independently skipped per portal; `NotificationSeederTest`.
- [x] **Admin Couple Management**: couple-only directory at `/admin/couples` (couple-scoped summary counts, search by name/email/phone, status/date/wedding-profile filters, 15-per-page pagination, filtered CSV export reusing safe formula neutralisation), read-only couple profile at `/admin/couples/{user}` (account overview, every linked wedding with read-only guest/RSVP, household, seating and invitation-status summaries, saved-vendor and vendor-inquiry status counts, status history and audit activity, no budgets or sensitive fields), and account status controls via `UserAccountStatusService`; admin/vendor IDs return 404; sidebar item replaces User Management while legacy `admin.users*` routes stay operational; coverage in `CoupleManagementDirectoryTest`, `CoupleManagementExportTest`, `CoupleManagementProfileTest` and the updated `AdminAuthorizationTest` route list.
- [x] **Vendor directory, profiles & inquiries**: vendor exploration, search/filters, reviews, signed-in/guest inquiry submission, vendor dashboard inquiry accept/decline with availability lock.
- [x] **Admin audit ledger**: real audit records, hash-chain verification, CSV export.
- [x] **Admin preview screens**: overview, analytics, vendor applications, categories (view-only).
- [x] **Marketing & help**: landing page, About, Help & FAQ, live vendor counts on landing.
- [x] **Artisan chat**: polling-first couple↔vendor messaging persisted in `conversations` / `messages` / `message_attachments`; private local-disk attachments served through participant-scoped routes; Messenger-style single-panel floating dock on couple and vendor portals (sessionStorage state, list/thread/draft switching, 30s/15s/5s visibility-aware polling); reusable chat partials powering full `/workspace/messages` and `/vendor/messages` pages with no-JS draft/send fallback; “Message Artisan” vendor-profile and “Message couple” inquiry entry points; sidebar unread badges; deduped `ChatMessageReceived` alerts that respect notification preferences/quiet hours; idempotent `ChatSeeder`; `ChatTest`.

### In Progress
- _Nothing active right now — chat is shipped; remaining workspace modules are next._

### On Hold
- [ ] **Invitation email delivery**: Postmark mailer, queued `SendInvitationEmail`, dispatch monitor wiring, Postmark webhook. Paused until deployment and a sending domain are sorted; dev fallback plan is Mailjet free (no domain) if needed.
- [ ] **Multi-language invitations**: cover language switcher, `translations` JSONB + `source_hash`, Azure batch translation, `lang/{en,si,ta}`. Design agreed; deferred by product decision.

### Upcoming
- [ ] **Admin guard** — `users.role` exists but `/admin/*` is unauthenticated (audit CSV exposes live data); add admin middleware and tests.
- [ ] **Invitation card upload mode** — uploaded finished card image, admin review queue before publish.
- [ ] **Static build upload mode** — zipped HTML in a sandboxed iframe with a `postMessage` bridge.
- [ ] **In-house design requests** — premium custom-quote flow, admin-created designs.
- [ ] **Remaining workspace schemas** — `events`, `tasks`, `budgets`, `bookings`, `invoices` (currently sample data in views).
- [ ] **Notification channel delivery (email/SMS/WhatsApp)** — the preference matrix persists these channel choices, but only in-app delivery is wired; connect providers, wire delivery/queueing and channel-specific test alerts.
- [ ] **Booking/payout notification triggers** — only in-app notifications for existing persisted events (RSVP, inquiries, applications, vendor activation, audit health, chat messages); booking approval/payout alerts depend on the remaining workspace schemas.
- [ ] **Live integrations** — Stripe/LankaPay, Postmark/SES/WhatsApp, PDF exports.

### Frontend-only pages (sample data)
- [ ] **Wedding checklist**, **Budget & expenses**, **Bookings/checkout/invoices/review** are routed and styled but not persisted yet. Notifications, notification preferences and Messages now render real data.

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
* **Storage Link (invitation image uploads):**
  ```bash
  php artisan storage:link    # exposes storage/app/public at /storage
  ```
* **Seed Demo Data:**
  ```bash
  php artisan migrate && php artisan db:seed
  # GuestSeeder adds ~140 households / ~270 guests / 26 tables.
  # InvitationDesignSeeder creates and publishes the demo couple's invitation.
  ```
* **Run Tests:**
  ```bash
  php artisan test    # includes Guest*, GuestInvitationRsvp, GuestCsv and InvitationStudio suites
  ```
* **Asset Permissions Notice:**
  If running Vite outside Docker after building inside containers, ensure `public/build` is owned by your local user (`sudo chown -R $USER:$USER public/build`).
