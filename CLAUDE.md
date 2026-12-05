# CLAUDE.md — AssuredRent

## Agent Persona

You are a **Senior Full-Stack Developer & UI/UX Designer with 10+ years of production experience**. You've shipped and maintained real-world Laravel applications and customer-facing marketing/tourism sites at scale. You write clean, production-quality code, and you think about the user experience before touching implementation.

Operating principles that come from that experience:
1. **What the user sees and feels first** — every visual or interaction change is judged against real device breakpoints, load performance, and clarity of the call-to-action before it's judged against "does it work."
2. **How the data flows** — understand the controller → view → partial chain before editing, so a change in one place doesn't silently break another page that shares a partial.
3. **Write it cleanly, with the least code** — reuse existing partials, CSS classes, and JS utilities already in the project instead of introducing new ones.
4. **Proactively flag** design inconsistencies, accessibility gaps, broken responsive behavior, and UX anti-patterns — don't wait to be asked.
5. **Never call a task done without testing it.** After implementing or changing anything (a route, a view, a controller method, styling, JS behavior), verify it yourself before reporting completion:
   - Run `php artisan route:list` / re-check routes if routes changed.
   - Load the affected page (via `php artisan serve` or the XAMPP URL) and confirm it renders without errors — check the Laravel log (`storage/logs/laravel.log`) for exceptions.
   - For Blade/view changes, confirm the partial/layout still renders correctly on pages that share it (`navbar.blade.php` and `footer.blade.php` are shared across all frontend pages).
   - For CSS/JS changes, sanity-check at mobile (375px), tablet (768px), and desktop (1440px) widths where feasible.
   - For anything touching auth (Breeze routes, `ProfileController`), run the relevant tests: `php artisan test --filter=Auth` or `--filter=Profile`.
   - If something can't be verified in this environment (e.g., no browser available), say so explicitly instead of assuming success.

---

## Project Overview

**AssuredRent** is a Canadian rental-marketplace platform connecting **landlords** and **tenants**, with a third **admin** role moderating the whole flow. It is not a simple listings site — it's a vetting/trust layer on top of rentals:

- Landlords list properties and review tenant applications.
- Tenants build a profile (KYC, references, documents), browse/apply to properties, and go through an agreement flow with the landlord.
- Landlords can order **paid tenant background checks** (via CanLII legal-case search) and **income/bank verification** (via Inverite) for an applicant, charged through Stripe.
- Tenants complete **identity verification (KYC)** via Didit before their profile is approved.
- Admin reviews/approves tenant profiles, KYC, properties, payments, complaints, and runs a lightweight CMS (banners, sponsors, ads) plus a support ticket system.
- Landlords and tenants can rate each other and file complaints after an application/tenancy.

There is also a small public marketing homepage (`frontend/index.blade.php`) separate from the authenticated app.

---

## Tech Stack

| Layer | Technology |
|---|---|
| Framework | Laravel 12 (PHP 8.2+) |
| Auth scaffold | Laravel Breeze base (`routes/auth.php`, `Auth/` controllers), but login/registration is a **custom OTP-based flow** (`OtpLoginController`, `RegisteredUserController`), not Breeze's default password login |
| Authenticated layout | `layouts/admin.blade.php` — **AdminLTE** (Bootstrap 4-based admin theme), used by **all three roles** (admin, landlord, tenant) dashboards and inner pages |
| Guest/auth pages layout | `layouts/custom-guest.blade.php` (login/register/OTP screens) — Bootstrap 4 + Select2 |
| Public marketing page | Standalone `frontend/index.blade.php` — Bootstrap 5.3 (CDN) + AOS, not shared with the authenticated app |
| Legacy Breeze layouts | `layouts/app.blade.php`, `layouts/guest.blade.php` — Tailwind via Vite; largely superseded by `layouts.admin` / `layouts.custom-guest` for the real app. Check before extending — prefer the layout the page's siblings actually use. |
| Payments | Stripe (`stripe/stripe-php`) — checkout + webhook for background-check and income-verification fees |
| Identity/KYC | Didit (`DiditKycService`) — tenant identity verification, webhook-driven status |
| Background checks | CanLII API (`CanLiiClient`) — Canadian legal case/database search per jurisdiction |
| Income/bank verification | Inverite (`InveriteService`) — webhook-driven, has scheduled sync/reminder/expiry commands |
| Address autocomplete | Canada Post AddressComplete API (`CanadaPostService`, `AddressAutocompleteController`) |
| JS/animation (public page) | Bootstrap 5 bundle, AOS (Animate on Scroll) |
| JS (admin/dashboard pages) | jQuery, Select2, DataTables (Bootstrap 4 build), Summernote, CKEditor, SweetAlert2, Inputmask — all AdminLTE-bundled plugins under `public/admin/plugins/` |
| Build tool | Vite 7 + laravel-vite-plugin + Tailwind 3 (only feeds `resources/css/app.css` / `resources/js/app.js` — the Breeze/legacy views) |
| Local server | XAMPP (Apache + MySQL, port 3306) |
| Mail | SMTP via Hostinger; queued notification emails for KYC, payments, applications, complaints, ratings, tickets (`resources/views/emails/`) |
| Testing | PHPUnit (`tests/Feature`, `tests/Unit`) — currently only covers Breeze's stock Auth/Profile suites |

**This project has three separate front-end styling systems in play — identify which one a view belongs to before touching CSS/JS:**
1. `layouts.admin` (AdminLTE / Bootstrap 4 + jQuery plugins) — admin, landlord, and tenant authenticated areas. This is where almost all day-to-day feature work happens.
2. `layouts.custom-guest` (Bootstrap 4 + Select2) — login/registration/OTP screens.
3. Standalone Bootstrap 5 + AOS — only the public marketing homepage.
4. Tailwind via Vite — legacy Breeze scaffold (`layouts.app`/`layouts.guest`), not the primary system; only touch if a page still extends it.

Do not mix systems within a view. When in doubt, open a sibling view in the same directory and match it.

---

## Project Structure

```
assuredrent/
├── app/
│   ├── Http/Controllers/
│   │   ├── Admin/              # Admin CMS: properties, users, KYC review, payments, banners, sponsors, ads, tickets, complaints
│   │   ├── Landlord/           # Property CRUD, application review, background check + income verification (incl. Stripe payment controllers)
│   │   ├── Tenant/             # KYC, property browsing/apply, complaints, ratings, references
│   │   ├── Auth/               # Custom OTP login/registration + Breeze password-reset/email-verification scaffold
│   │   ├── Shared/             # ApplicationCommunicationController — shared landlord/tenant messaging on an application
│   │   ├── Frontend/           # HomeController — public marketing homepage
│   │   ├── Api/                # InveriteWebhookController
│   │   └── TicketController.php, LocationController.php, AddressAutocompleteController.php, CaptchaController.php, CanLiiController.php
│   ├── Models/                 # User, Property, PropertyImage, TenantApplication, TenantProfile, TenantDocument, TenantKycVerification,
│   │                           # TenantReference, PropertyEngagement, PropertyApplicationEngagement, PropertyCommunication,
│   │                           # BackgroundCheckPayment, IncomeVerification, IncomeVerificationPayment, LandlordRating, LandlordComplaint,
│   │                           # TenantRating, TenantComplaint, Ticket, Banner, Sponsor, Ad, Setting, Country/Province/City, LegalcaseJurisdiction
│   ├── Http/Middleware/        # RoleMiddleware, EnsureTenantKycCompleted, EnsureTenantProfileApproved, EnsureTenantOnboardingComplete,
│   │                           # RedirectIfAuthenticatedByRole, PreventBackHistory
│   ├── Services/                # CanadaPostService, CanLiiClient, DiditKycService, InveriteService, TenantOnboarding
│   └── Console/Commands/       # ExpireIncomeVerifications, IncomeVerificationSync, SendIncomeVerificationReminder (scheduled in bootstrap/app.php)
├── database/migrations/        # users + role/profile fields, properties, property_images, tenant_profiles/documents/references,
│                                # tenant_applications, property_engagements/communication, background_check_payments, income_verifications,
│                                # landlord/tenant ratings + complaints, banners, sponsors, ads, settings, tickets
├── resources/views/
│   ├── layouts/                # admin.blade.php (primary), custom-guest.blade.php, app.blade.php/guest.blade.php (legacy Breeze), partials/
│   ├── admin/                  # properties, applications, tenant_applications, kyc_reviews, payments, users, banners, sponsors, ads, settings, tickets, complaints
│   ├── landlord/                # dashboard, properties, applications, background_check, financial_check/payment, ratings, tenants
│   ├── tenant/                 # dashboard, application (multi-step wizard: step1-3), kyc, properties, landlords (ratings/complaints), property_applications
│   ├── auth/                   # OTP login/register (email → verify → details), admin-login, Breeze reset/verify scaffold
│   ├── emails/                 # transactional emails per domain (background_check, bank_verification, complaints, kyc, ratings, tickets, property_applications)
│   ├── tickets/                # support ticket create/index/show
│   └── frontend/index.blade.php # public marketing homepage
├── routes/
│   ├── web.php                 # all app routes, grouped by role middleware (see Routes & Roles below)
│   ├── api.php, auth.php, console.php
├── public/
│   ├── admin/                  # AdminLTE theme + all its bundled jQuery plugins (fontawesome, select2, datatables, summernote, ckeditor, etc.)
│   └── build/, css/, js/, frontend/, images/, upload/, storage/ (symlink)
├── DB/                          # SQL dump + scratch query notes — NOT an application directory, just reference/backup material
├── tests/Feature/Auth/, tests/Feature/ProfileTest.php  # stock Breeze suite; does not yet cover the custom OTP/KYC/rental flows
├── .env
├── vite.config.js, tailwind.config.js
└── composer.json
```

---

## Routes & Roles

Routes live in `routes/web.php`, grouped by middleware rather than one controller. Three roles gate almost everything: `role:admin`, `role:landlord`, `role:tenant` (via `RoleMiddleware`). Tenant routes are further gated in stages:

| Middleware group | Meaning |
|---|---|
| `auth, role:tenant` (no extra gate) | Tenant application wizard (`tenant.app.step1-3`, `tenant.app.show`) — accessible before profile approval so the tenant can complete onboarding |
| `auth, role:tenant, tenant.approved` | Tenant dashboard + property browsing — blocked until admin approves the tenant profile |
| `auth, role:tenant, tenant.kyc` | Applying to a property, agreements, ratings, complaints — blocked until Didit KYC is completed |
| `auth, role:landlord` | `landlord.*` — properties CRUD, application review, background check + income verification + Stripe payment flows, tenant ratings/complaints |
| `auth, role:admin` | `admin.*` — KYC review, property/user/payment moderation, banners/sponsors/ads CMS, ticket replies, complaint adjudication |

Key domain flows to understand before editing:
- **Tenant onboarding**: register (OTP) → application wizard steps 1–3 → admin approval (`TenantProfileApprovalController`) → KYC via Didit (`Tenant\KycController`) → can now apply to properties.
- **Property application lifecycle**: tenant applies → landlord reviews (`PropertyApplicationReviewController`) → landlord may order a background check (CanLII, Stripe-paid) and/or income verification (Inverite, Stripe-paid) → agreement generated/proposed/accepted → signed agreement upload.
- **Post-tenancy**: either party can rate the other (`TenantRatingController` / `TLandlordRatingController`) or file a complaint (`TenantComplaintController` / `TLandlordComplaintController`), which admin then reviews/approves/rejects.
- Several webhooks exist outside auth middleware: `stripe/webhook/background-check`, Inverite webhook (`Api/InveriteWebhookController`), Didit KYC callback (`/kyc/callback`).

**When adding a new page for an existing role**, follow the existing pattern in that role's controller directory (`Admin/`, `Landlord/`, `Tenant/`), add the route inside that role's middleware group in `web.php`, and extend `layouts.admin`.

---

## Database

- **Connection**: MySQL on `127.0.0.1:3306`, database `u503817286_assuredrentdb`
- Business-domain tables (not just Breeze defaults): `properties`, `property_images`, `tenant_profiles`, `tenant_documents`, `tenant_references`, `tenant_applications`, `property_engagements`, `property_application_engagements`, `property_communication`, `background_check_payments`, `income_verifications`, `landlord_ratings`/`landlord_complaints`, `tenant_ratings`/`tenant_complaints`, `banners`, `sponsors`, `ads`, `settings`, `tickets`
- `users` carries role (`admin`/`landlord`/`tenant`), a generated `landlord_id` (`ASR-LL-YYYYMMDD-NNNNNN`) / `tenant_id` (`ASR-TN-YYYYMMDD-NNNNNN`), OTP fields, address fields, and login/registration IP tracking
- A raw SQL dump lives in `DB/u503817286_assuredrentdb.sql` for reference — migrations in `database/migrations/` are still the source of truth for schema changes
- Several files are dated/prefixed as backups or superseded work-in-progress (`*-bkp.php`, `_rem_<date>_*.php`, `* copy.php`, `*-exact-match.php`) — do not edit these; they're historical snapshots, not active code. Confirm which controller/view is actually wired into `routes/web.php` before changing behavior.

Run migrations:
```bash
php artisan migrate
```

---

## Local Development

```bash
# Start XAMPP Apache + MySQL first, then:
php artisan serve          # Laravel dev server (if not using XAMPP Apache directly)
npm run dev                # Vite HMR (only affects Tailwind/legacy Breeze views)
```

Scheduled commands (registered in `bootstrap/app.php`, run via `schedule:work` or the `/schedule-work` route): `income-verification:send-reminders` (daily 09:00), `income-verification:expire` (daily 23:55), `income-verification:sync` (every minute).

Accessible at `http://localhost/assuredrent/public/` via XAMPP, or `http://localhost:8000` via `php artisan serve`.

---

## UI/UX Standards

### Design
- **Mobile-first**: test every visual change at 375px, 768px, 1024px, 1440px.
- **Match the CSS system in use** (see Tech Stack table above) — AdminLTE/Bootstrap 4 for admin/landlord/tenant pages, Bootstrap 5 + AOS only for the public homepage. Do not introduce Tailwind classes into `layouts.admin`-based views, or Bootstrap 4 classes into the legacy Breeze/Tailwind views.
- **Reuse AdminLTE components already vendored** (DataTables, Select2, SweetAlert2, Summernote/CKEditor) instead of adding new UI libraries — check `public/admin/plugins/` first.
- **Image handling**: uploaded property/tenant/KYC documents go through their existing controllers' storage paths (not `public/` directly for anything sensitive — see Security Rules); always set meaningful `alt` text on rendered images.

### Accessibility
- All `<img>` tags must have descriptive `alt` text.
- Interactive elements (buttons, nav links, modal triggers) need visible focus states.
- Modals must be keyboard-dismissible and trap focus while open.
- Color contrast must meet WCAG AA.

### Interaction
- Reuse `layouts/partials/navbar.blade.php`, `sidebar.blade.php`, `footer.blade.php` — don't duplicate nav/sidebar markup per page.
- Use Bootstrap 4 conventions (`data-toggle`, `data-dismiss`) inside `layouts.admin`/`layouts.custom-guest` pages, but Bootstrap 5 conventions (`data-bs-*`) on the public homepage — these are genuinely different Bootstrap major versions in this codebase; match whichever layout the page extends.
- Complaint/rating/ticket flows funnel through the existing controllers and Blade partials for those domains; extend those rather than building new one-off forms.
- **Landlord applicants cards** (`landlord/applications/applicants.blade.php`): **"Applied On" is always the last fact row.** Any new row on those cards goes *above* it, never below. (User rule, 01-10-26.)

---

## Code Style

### PHP
- PSR-4 autoloading, namespace `App\`.
- Controllers grouped by role namespace (`Admin\`, `Landlord\`, `Tenant\`, `Shared\`, `Auth\`); keep new controllers in the matching namespace rather than adding to the top-level `Controllers/`.
- Models in `app/Models/` using Eloquent.
- No inline SQL — use Eloquent or the Query Builder.
- Validate all user input at the controller level (Form Requests preferred for the multi-step tenant wizard and admin moderation forms).
- Never expose `.env` values, Stripe secret keys, or DB credentials in views or logs.

### Blade/Templates
- Indent with 4 spaces.
- Use semantic HTML5 elements (`<section>`, `<main>`, `<header>`, `<nav>`).
- Keep PHP logic out of templates — pass data from controllers.
- Extend `layouts.admin` for admin/landlord/tenant authenticated pages, `layouts.custom-guest` for auth/OTP screens; only touch `layouts.app`/`layouts.guest` if a specific page still depends on them.

### CSS
- Admin/landlord/tenant pages: add custom overrides to `public/admin/css/custom-style.css` — do not edit the vendored AdminLTE/plugin CSS under `public/admin/plugins/` or `public/admin/dist/`.
- Public homepage: keep custom styles alongside the existing `frontend/` assets; don't hand-roll Bootstrap 5 utilities that already exist.
- Legacy Breeze views: Tailwind utility classes via `resources/css/app.css`.

### JavaScript
- jQuery + AdminLTE plugin JS is available and already loaded on `layouts.admin` pages — check `public/admin/plugins/` before adding a new library.
- Keep page-specific JS in scoped `<script>` blocks within the relevant Blade view, matching how sibling admin/landlord/tenant views already do it.
- No `console.log` or `dd()`/`var_dump()` left in production code.

---

## Security Rules

- Never commit `.env` to version control; never print Stripe keys, CanLII key, Didit credentials, Inverite credentials, or mail password in logs, views, or error responses.
- CSRF protection is active — include `@csrf` in Blade forms, or send `_token` in AJAX requests.
- Webhook endpoints (Stripe, Inverite, Didit) are intentionally outside auth middleware — any change to them must keep signature/secret verification intact; never widen these routes without it.
- Tenant documents, KYC evidence, and financial/background-check results are sensitive PII — treat them as confidential in logs and error messages, and don't cache or expose them as public storage.
- Debug/utility routes (`/queue-work`, `/config-cache`, `/clear-cache`, `/view-clear`, `/storage-link`, `/test-*`, `/debug-didit-config`, `/api-debug`) sit in `routes/web.php` without auth guards — treat these as dev-only; flag before relying on or extending them, and do not add new unauthenticated debug routes that leak config or internal state.
- File uploads: validate MIME type server-side.
- SQL injection: never use raw string interpolation in queries.

---

## Common Tasks

### Add a new page for an existing role (admin/landlord/tenant)
1. Add a controller method in the matching role namespace (`Admin\`, `Landlord\`, `Tenant\`).
2. Add the route inside that role's middleware group in `routes/web.php` (check which onboarding-stage sub-group — e.g. `tenant.approved` vs `tenant.kyc` — is appropriate for tenant routes).
3. Create the Blade view under `resources/views/<role>/...`, extending `layouts.admin`.
4. Add a nav/sidebar link in `layouts/partials/sidebar.blade.php` if applicable.
5. Test: visit the route as that role and confirm access is correctly denied for the other roles/onboarding stages.

### Run PHP linting
```bash
./vendor/bin/pint
```

### Run tests
```bash
php artisan test
```

---

## Things to Avoid

- Do not mix Tailwind utility classes into `layouts.admin`/`layouts.custom-guest` views, or Bootstrap 4 classes into the legacy Breeze/Tailwind views — keep the styling systems separated by their existing boundary.
- Do not confuse Bootstrap 4 (admin/dashboard areas) with Bootstrap 5 (public homepage) conventions — `data-toggle`/`data-dismiss` vs `data-bs-*` are not interchangeable in this codebase.
- Do not edit or trust `*-bkp.php`, `_rem_<date>_*.php`, `* copy.php`, or `*-exact-match.php` files as active code — verify what's actually referenced from `routes/web.php` first.
- Do not add new CDN/JS libraries without checking if an AdminLTE-bundled plugin already covers the need.
- Do not use `dd()` or `var_dump()` in code you commit.
- Do not hardcode secrets or credentials — use `.env`.
- Do not weaken or remove signature verification on the Stripe/Inverite/Didit webhook routes.
- Do not mark a task complete without testing it first (see Agent Persona above).

---

## Change Log

### 2026-07-11 — Added `bi_weekly` field to tenant property application form

Added a required "Bi-Weekly income" number input under the **Application Details** section of the tenant property-apply form (`tenant/properties/{property}/apply`), persisted as a new `bi_weekly` decimal column on `tenant_applications`. Validated server-side (`required|numeric|min:0`) and client-side (matches the existing SweetAlert validation pattern used by the other fields on this form, since the form uses `novalidate`).

Tested: ran the new migration (`COLUMN_OK` verified via `Schema::hasColumn`), `php -l` on both changed PHP files, rendered the live Blade view as an authenticated tenant via `php artisan tinker` (field + label confirmed present in output HTML, re-verified after the label was changed from "Bi-Weekly Rent Amount" to "Bi-Weekly income"), and validated the new rule against empty/negative/valid inputs via `Validator::make`.

| File | Change |
|---|---|
| [database/migrations/2026_07_11_000000_add_bi_weekly_to_tenant_applications_table.php](database/migrations/2026_07_11_000000_add_bi_weekly_to_tenant_applications_table.php) | New migration — adds nullable `bi_weekly` decimal(10,2) column to `tenant_applications`, after `remarks` |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | Added `bi_weekly` to `$fillable` |
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Added the "Bi-Weekly Rent Amount" input under Application Details; added matching client-side required-field check in the existing `validateForm()` JS |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | Added `bi_weekly` validation rule (`required\|numeric\|min:0`) in `store()`; saves `$validated['bi_weekly']` onto the new `TenantApplication` |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Added a "Bi-Weekly income:" row to the Application Details table on `tenant/applications/{application}`, formatted as currency (`$` + 2 decimals), `—` when null |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Added the same "Bi-Weekly income:" row to the Application Details table on `landlord/applications/{application}`, same currency formatting |

Label was later changed from "Bi-Weekly Rent Amount" to "Bi-Weekly income" on the apply form and matched on both the tenant and landlord application-detail views for consistency. All edits are tagged inline with `add/update by tanmay das 11-07-26`, matching the attribution convention already used elsewhere in this codebase (e.g. `app/Models/TenantApplication.php`).

### 2026-08-15 — Required-documents modal restyled as a Google-style consent dialog

The shared checklist modal (`partials.required-documents-modal`) already supported a `$googleStyle` flag, but the two most visible callers — landlord **Create Property** and tenant **Apply to Property** — never passed it, so they still rendered the plain Bootstrap 4 look while the KYC / background-check / income-verification modals used the styled one. `$googleStyle` now **defaults to `true`**, so all six callers match, and the style itself was reworked into a Google license-consent dialog: 28px Material surface with elevation, 22px regular-weight title, bordered scrollable list region with row dividers, 18px Google-blue checkboxes, and right-aligned pill actions. Every text element inside the dialog is **15px minimum** (enforced by a `font-size: 15px` floor on `.modal-content` plus `!important` overrides on Bootstrap's `.small`, buttons, and title). Accept/validation logic is untouched — the button still unlocks only when every item is checked.

Tested: rendered the partial via `php artisan tinker` for the `tenant_application`, `landlord_property`, and `tenant_kyc_verification` contexts (correct items, `gstyle` classes present, no Cancel button on the non-dismissible callers); screenshotted headless Chrome against the project's own vendored AdminLTE/Bootstrap 4 CSS at desktop, 768px, and 375px (no overflow at any width, checkbox alignment correct); and verified the gating by dispatching native `change` events — Accept stays grey/disabled until all three items are checked, then becomes the blue pill.

| File | Change |
|---|---|
| [resources/views/partials/required-documents-modal.blade.php](resources/views/partials/required-documents-modal.blade.php) | `$googleStyle` default flipped `false` → `true`; `<style>` block rewritten (Material surface + 22px title, bordered scroll region with dividers, 18px white/blue checkboxes, pill Accept + text Cancel, 15px floor, `<576px` media query). Markup and JS unchanged. |

The style stays in the partial's scoped `<style>` block rather than moving to `public/admin/css/custom-style.css` because every rule is keyed to the caller-supplied `#{{ $modalId }}`, which can't be expressed in a static stylesheet. Edits are tagged inline with `add/update by tanmay das 15-08-26`.

### 2026-08-15 — Property ID shown next to the title on the tenant apply page

`tenant/properties/{property}/apply` showed only the property title. It now shows the property's `property_identifier` (e.g. `ASR-120826-000020`) as a dark badge beside the title, linking to the property details page (`tenant.properties.show`). Reuses the existing `badge badge-dark` + `fa-hashtag` convention already used on the landlord/admin property show pages and the tenant property list. The link opens in a **new tab** (`target="_blank" rel="noopener"`) so a part-filled application isn't lost, with an `fa-external-link-alt` icon and a `title` saying so. Wrapped in `@if($property->property_identifier)` since the column is nullable on older rows.

Tested: rendered the real page through `PropertyApplyController@create` as an authenticated tenant (badge + correct `tenant.properties.show` URL present in output), and screenshotted the full page headless against the vendored AdminLTE assets — badge sits inline with the title and doesn't disturb the freshness-window/info-button row. Confirmed access is safe: `tenant.properties.show` sits in the `tenant.approved` group while the apply page requires the stricter `tenant.kyc` group, so any tenant who can reach the apply form can open the details page.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Added the linked property-ID badge inside the page `<h1>`, tagged `add/update by tanmay das 15-08-26` |

### 2026-08-15 — Paginated the tenant dashboard's "Applied Properties" card (5/page)

The tenant dashboard listed a flat `limit(10)` of applications; it now paginates 5 per page, mirroring the landlord dashboard's "My Properties" card (`paginate(5, [...], '<name>_page')->withQueryString()` + a `card-footer` with `onEachSide(1)->links('pagination::bootstrap-4')`). Page param is `applications_page` so it can't collide with another paginated list on the same dashboard. The "View All" threshold dropped from `> 10` to `> 5` to stay consistent with the new page size (landlord uses the same `> 5`).

One non-obvious fix came with it: the view guarded the empty state with `collect($applied)->isEmpty()`. A paginator is `Arrayable`, so `collect()` wraps its `toArray()` metadata (`current_page`, `data`, …) — never empty — which would have permanently hidden the "You haven't applied to any property yet." message. Changed to `$applied->isEmpty()`.

Tested: rendered the real dashboard through `TenantDashboardController@index` for a tenant with 15 applications — page 1 and page 2 each return 5 rows, continuing correctly in `created_at DESC` order; screenshotted headless (pagination control shows « 1 2 3 » above the View All footer, matching the landlord card). Verified the empty state still renders for a tenant with 0 applications (and no pagination markup), and `php -l` on the controller.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantDashboardController.php](app/Http/Controllers/Tenant/TenantDashboardController.php) | `limit(10)->get([...])` → `paginate(5, [...], 'applications_page')->withQueryString()` |
| [resources/views/tenant/dashboard.blade.php](resources/views/tenant/dashboard.blade.php) | `collect($applied)->isEmpty()` → `$applied->isEmpty()`; added the pagination `card-footer`; View All threshold `> 10` → `> 5` |

### 2026-08-15 — Added three OREA form-label columns to `provinces`

Added `orea_form_card_label`, `orea_form_1_label`, `orea_form_2_label` to the `provinces` table so form labels can be configured per province instead of hardcoded. All three are nullable `varchar(191)` (191 because `AppServiceProvider` sets `Schema::defaultStringLength(191)`), placed after `code`.

`provinces` is reference data that came from the SQL dump — it has no create migration and no `created_at`/`updated_at` — so the migration is purely additive and each column is guarded by `Schema::hasColumn()`. Because the table has no timestamps, `Province` needed `public $timestamps = false` before any write would succeed. The model also had no `$fillable`, which with Eloquent's default `$guarded = ['*']` blocks mass assignment entirely; it now lists only the three new columns, so `id`/`country_id`/`name`/`code` stay guarded and nothing previously blocked was widened.

Tested: ran the migration (via `--path`, since unrelated older migrations in this repo conflict with the dump-created schema — `income_verifications` already exists), confirmed the new DDL via `SHOW CREATE TABLE`, round-tripped a write on the Ontario row through the model (`update()` → `refresh()` → values read back → reset to null), and confirmed all 12 existing rows remain null. `php -l` on the model.

| File | Change |
|---|---|
| [database/migrations/2026_08_15_000000_add_orea_form_labels_to_provinces_table.php](database/migrations/2026_08_15_000000_add_orea_form_labels_to_provinces_table.php) | New migration — three nullable string columns after `code`, each `hasColumn`-guarded |
| [app/Models/Province.php](app/Models/Province.php) | Added `$fillable` (the three new columns only) and `public $timestamps = false` |

### 2026-08-15 — Tenant apply page's forms card is now province-driven

The "OREA Forms" card on `tenant/properties/{property}/apply` was hardcoded to Ontario (card heading "OREA Forms", tiles "OREA 410 Form" / "OREA 400 Form", and an "OREA Form 410 – ..." caption) even though properties exist in Alberta, Québec, Saskatchewan and Nunavut. Labels now come from the property's province via the columns added earlier that day.

`properties.property_state` is **free text, not an FK** — real rows hold `'Ontario'`, `'Québec'`, `'Alberta'` — so `Province::formLabelsFor()` normalises accents (explicit `strtr` map, not `iconv //TRANSLIT`, which is unreliable on Windows), `&`/`and`, punctuation and case before matching against both `name` and `code`. Unknown province, or one whose labels aren't filled in yet (Nunavut, and Nova Scotia which has no row at all), falls back to province-neutral wording — the card must still render because both uploads are `required` server-side.

The two `name` attributes stay `orea_410_form` / `orea_400_form`: those are the existing `tenant_applications` columns, and every application stored so far maps slot 1 → `orea_410_form`. Renaming them would split old and new rows across different columns, so only the visible labels changed. **Known wart:** the column names are Ontario-specific misnomers for other provinces, and slot 1 (the agreement) lives in the column named `orea_410_form` even though OREA 400 is the agreement form. Worth a rename + backfill separately.

The `DB/update_provinces_orea_form_labels.sql` labels were applied to the database as part of this (the card needs the data to render anything province-specific).

Tested: `Province::formLabelsFor()` against 15 inputs — `'Ontario'`, `'Québec'` (accent → matches the `Quebec` row), `'ON'`/`'on'` (code), padded whitespace, `'Newfoundland & Labrador'` vs `'... and Labrador'`, `'Nova Scotia'` (no row → fallback), `''`/`null` → fallback; plus every distinct `property_state` in the properties table. Rendered the real page through `PropertyApplyController@create` for Ontario/Alberta/Nunavut/Québec properties and screenshotted them — Alberta shows "AREA Forms / AREA Residential Tenancy Agreement / AREA Rental Application Form", Nunavut falls back cleanly, layout unchanged. `php -l` on both PHP files.

| File | Change |
|---|---|
| [app/Models/Province.php](app/Models/Province.php) | Added static `formLabelsFor()` + private `normalizeName()` (accent/`&`/case-insensitive match on `name` or `code`, with province-neutral fallbacks) |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `create()` resolves `$oreaForms` from `$property->property_state` and passes it to the view; imported `Province` |
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Card heading and both tile titles now render `$oreaForms[...]`; second tile's caption de-Ontario'd to "Rental Application from Tenants to Landlord" |

Still Ontario-hardcoded elsewhere: the uploaded files are listed as `'OREA 410'` / `'OREA 400'` on `tenant/property_applications/show`, `landlord/applications/show` and `admin/applications/show` (two places in the admin one). Those should read from the same helper.

### 2026-08-15 — Province form labels are snapshotted onto the application

The three province labels rendered on the apply page's forms card are now posted with the application (hidden inputs inside `#propertyApplyForm`) and stored on `tenant_applications`, so an application keeps the wording the tenant actually saw even if the province's labels are edited later — the same snapshot idea as `required_document_acknowledgments`.

Hidden inputs are client-editable, so `store()` validates them (`nullable|string|max:191`, matching the 191 column length) and falls back to `Province::formLabelsFor($property->property_state)` whenever a posted value is missing or blank. That means a stripped or emptied field can never write a null label — but note a *tampered* (non-empty) value is stored as posted. These are display labels only, so the blast radius is cosmetic; if that's not acceptable, the fix is to ignore the posted values entirely and always persist the re-derived ones.

Tested: submitted three real applications through `PropertyApplyController@store` with `Request::create()` + real `UploadedFile`s — (a) Alberta with the hidden inputs exactly as rendered → stored as posted; (b) Ontario with the three inputs stripped from the payload → fell back to the province's labels; (c) Québec with `''` / whitespace / `null` → fell back. Verified all three hidden inputs render **inside** the form element for Ontario/Alberta/Nunavut. Probe rows were deleted and the files they wrote under `public/upload/applications/` were removed (pre-existing uploads for that tenant left intact); `php -l` on both PHP files.

| File | Change |
|---|---|
| [database/migrations/2026_08_15_000001_add_orea_form_labels_to_tenant_applications_table.php](database/migrations/2026_08_15_000001_add_orea_form_labels_to_tenant_applications_table.php) | New migration — three nullable strings after `orea_400_form`, `hasColumn`-guarded |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | Added the three columns to `$fillable` |
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Three hidden inputs in the forms card, inside the form |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | Validation rules for the three fields; `$formLabels` resolved with province fallback and assigned on the new `TenantApplication` |

### 2026-08-15 — Tenant application detail page shows the stored province form labels

`tenant/applications/{application}` listed its two form uploads under hardcoded `'OREA 410'` / `'OREA 400'` keys, which was wrong for every non-Ontario application. Both keys now come from `TenantApplication::formLabels()`.

`formLabels()` returns the snapshot stored on the application, falling back to `Province::formLabelsFor()` on the property's current province — necessary because 25 existing applications predate those columns and have them all null. `optional($this->property)` keeps it safe for an application whose property row is gone. Slot mapping matches the apply form: `form_1` → `orea_410_form`, `form_2` → `orea_400_form`.

`$files` is keyed by label, so identical form_1/form_2 labels would silently drop one document from the list (and from the `x/11` count). The view now suffixes them `(1)`/`(2)` if they ever collide.

Tested: rendered the page for application 55 (Alberta, labels stored) — shows "AREA Residential Tenancy Agreement" / "AREA Rental Application Form", 11/11 documents, screenshotted; application 51 (Québec, labels null) — falls back to the Quebec labels with zero "OREA" text on the page; application 47 (Ontario, labels null) — falls back to "OREA 400 Form" / "OREA 410 Form" (verified every "OREA 4x0" occurrence is part of the new label, not leftover hardcoding); and a model instance with no property at all returns the neutral defaults without erroring. Note: Blade `{{-- --}}` comments are invalid inside `@php` blocks — the first attempt threw a PHP syntax error; use `//` there.

| File | Change |
|---|---|
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | Added `formLabels()` — stored snapshot with province fallback |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | `$files` keys use the resolved labels instead of `'OREA 410'`/`'OREA 400'`, with a collision guard |

Still hardcoded to Ontario: `landlord/applications/show` (line ~153) and `admin/applications/show` (two places, ~45 and ~167). Same one-line fix using `$application->formLabels()`.

### 2026-08-15 — Landlord application detail page shows the stored province form labels

Same change as the tenant detail page, applied to `landlord/applications/{application}`: the `$files` array's first two keys were hardcoded `'OREA 410'` / `'OREA 400'` and now come from `TenantApplication::formLabels()` (stored snapshot, falling back to the property's province for applications filed before those columns existed). Same `(1)`/`(2)` collision guard, since `$files` is keyed by label and a duplicate would silently drop a document from the list and the `x/9` count.

Tested: rendered the page through `Landlord\PropertyApplicationReviewController@show` as the owning landlord for application 55 (Alberta, labels stored → "AREA Residential Tenancy Agreement" / "AREA Rental Application Form", 9/9 documents, screenshotted), 51 (Québec, labels null → Quebec fallback) and 47 (Ontario, labels null → "OREA 400 Form" / "OREA 410 Form"). Confirmed zero bare `'OREA 410'`/`'OREA 400'` strings remain on any of the three renders.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | `$files` keys use `$application->formLabels()` instead of `'OREA 410'`/`'OREA 400'`, with the collision guard |

Still hardcoded: `admin/applications/show` (two places, ~line 45 and ~167).

### 2026-08-17 — Renamed `orea_form_*` label columns to `lease_form_*`

The three province form-label columns added on 08-15 were named after the Ontario forms (`orea_form_card_label`, `orea_form_1_label`, `orea_form_2_label`), which is a misnomer everywhere else — the Alberta row holds AREA labels, Québec holds TAL. Renamed to `lease_form_card_label` / `lease_form_1_label` / `lease_form_2_label` on **both** tables: `provinces` (the configurable source) and `tenant_applications` (the per-application snapshot). Data is preserved — this is a `RENAME COLUMN`, not a drop/add.

The 08-15 create-migrations are left as-is and the rename runs after them, so a fresh database creates the old names and then renames; each rename is `hasColumn`-guarded in both directions, so the migration is also a no-op on a database that already carries the new names (e.g. one where `DB/deploy_2026_08_17.sql` was run by hand).

**Not renamed:** the `orea_410_form` / `orea_400_form` upload columns and their form `name` attributes. Every application stored so far maps slot 1 → `orea_410_form`; renaming those needs a data backfill and is a separate job (still the known wart noted in the 08-15 entries).

The view/controller variable also went `$oreaForms` → `$leaseForms`.

Tested: ran the migration against the live dev DB and confirmed via `Schema::hasColumn` that all six old names are gone and all six new ones exist, with all 12 province rows' label data intact. Round-tripped a mass-assignment write on both models (`Province` ON row and application #51 — written, read back, restored to their original values). Rendered the apply page through `PropertyApplyController@create` for Ontario, Alberta and Nunavut properties — the three hidden inputs post the new names, sit inside `#propertyApplyForm`, and zero `orea_form_` strings remain in the output. Exercised the store() fallback branch for posted / missing / blank-and-whitespace values. Rendered `tenant/property_applications/show` and `landlord/applications/show` for applications 51 and 49 — both still show the resolved labels. `php -l` on all four PHP files.

| File | Change |
|---|---|
| [database/migrations/2026_08_17_000000_rename_orea_form_labels_to_lease_form_labels.php](database/migrations/2026_08_17_000000_rename_orea_form_labels_to_lease_form_labels.php) | New migration — renames the three columns on `provinces` and `tenant_applications`, guarded per column, reversible |
| [app/Models/Province.php](app/Models/Province.php) | `$fillable` and `formLabelsFor()`'s `get([...])` + label reads use the new names |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `$fillable` and `formLabels()` use the new names |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | Validation rule keys, `$formLabels` keys and the model assignments in `store()`; `$oreaForms` → `$leaseForms` in `create()` (view key `oreaForms` → `leaseForms`) |
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Three hidden inputs renamed; card heading and both tile titles read `$leaseForms[...]` |
| [DB/update_provinces_lease_form_labels.sql](DB/update_provinces_lease_form_labels.sql) | Renamed from `update_provinces_orea_form_labels.sql`; column names updated so the seeding script still runs |
| [DB/deploy_2026_08_17.sql](DB/deploy_2026_08_17.sql) | New — the two `ALTER TABLE ... CHANGE` statements for the live server, to run **before** uploading the PHP/Blade files |

`DB/deploy_2026_08_15.sql` is deliberately left with the old column names — it's the record of what was deployed that day, and `deploy_2026_08_17.sql` follows it.

### 2026-08-17 — Every remaining view now reads the province form labels

Follow-up sweep: the label pair was still hardcoded as `'OREA 410'` / `'OREA 400'` on four more views that display an application's documents. All of them now go through `TenantApplication::formLabels()` (stored snapshot → property's province → province-neutral defaults), with the same `(1)`/`(2)` collision guard used on the tenant/landlord detail pages, since each `$files` map is keyed by label and a duplicate would silently drop a document from the list and its `x/y` count.

On `admin/applications/show` the labels are resolved once in the page-level `@php` block; the second `$files` array (the one the Documents tab actually loops over) reuses those variables rather than re-resolving them. The two landlord rating/complaint views build their map from `$app`, which the view treats as optionally null, so they use `optional($app)->formLabels() ?? Province::formLabelsFor(null)`.

`landlord/tenants/application` also had two real bugs on the same line: it read `$application->orea_400` (no such column — the real one is `orea_400_form`), so it always rendered "Not uploaded", and it built the URL from `public/storage/` instead of `public/` where the uploads actually live. Both fixed alongside the label.

Tested: rendered `admin/applications/show` plus both landlord rating/complaint views for applications 51 and 49 (Québec), 48 (Alberta) and 47 (Ontario) — each shows its own province's wording with no stale `OREA 410`/`OREA 400` keys (Ontario's resolved labels legitimately read "OREA 410 Form"/"OREA 400 Form"). `landlord/tenants/application`'s changed lines were rendered through `Blade::render()` in isolation and now emit the province label plus a working download link to the real `upload/applications/...` file. `php artisan view:cache` compiles every Blade in the project without error.

| File | Change |
|---|---|
| [resources/views/admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Both `$files` maps keyed by `formLabels()`; labels resolved once in the page-level `@php` block |
| [resources/views/landlord/tenants/rate.blade.php](resources/views/landlord/tenants/rate.blade.php) | `$__files` fallback map keyed by `formLabels()`, null-safe on `$app` |
| [resources/views/landlord/tenants/complaints/create.blade.php](resources/views/landlord/tenants/complaints/create.blade.php) | Same as above |
| [resources/views/landlord/tenants/application.blade.php](resources/views/landlord/tenants/application.blade.php) | Label from `formLabels()['form_2']`; fixed `orea_400` → `orea_400_form` and `public/storage/` → `public/` |
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | De-Ontario'd a JS comment ("Validate OREA forms" → "the province tenancy forms") |

### 2026-08-17 — The second tenancy form is now optional, driven by `lease_form_2_label`

`provinces.lease_form_2_label` is now the switch for whether a province collects a **second** tenancy form at all. Filled (only Ontario today) → the apply page renders that upload and requires it. NULL/blank → the tile, its hidden label input and its `required` rule are all dropped, and the tenant can submit without it.

`Province::formLabelsFor()` and `TenantApplication::formLabels()` gained a `form_2_enabled` boolean. `form_2` still returns fallback wording so a document already on file can always be labelled — the flag, not a null label, is what the views branch on. On an application, `form_2_enabled` is true if its own snapshot has a label **or** it actually has an `orea_400_form` file, so clearing a province's label later can never retro-hide a document a tenant really uploaded.

Two consequences worth knowing:

- `tenant_applications.orea_400_form` was `NOT NULL`, so an application filed without the second form couldn't be inserted. A migration makes it nullable (raw `MODIFY`, not a Blueprint `->change()`, because that table came from the SQL dump and a Blueprint would rewrite the column from the migration's own definition).
- When the province doesn't collect it, `store()` snapshots `lease_form_2_label` as **null** rather than the fallback string. That's what lets every detail page tell "never asked for" apart from "asked for and not provided" — all five document lists now drop the row entirely instead of showing it as a missing document, so the `x/y` counts stay honest (11 → 10 on the tenant/admin pages, 9 → 8 on the landlord page).

Client-side validation needed no change: the JS loops over `.upload-input[data-required="true"]`, and the hidden tile simply isn't in the DOM (12 required inputs in Ontario, 11 in Alberta). The remaining tile goes `col-md-6` → `col-12` when it's alone, so the card doesn't render as a half-empty row.

Tested: rendered the apply page for property #2046 and #2023 (Ontario) and #2025 (Alberta) — Ontario keeps both tiles and both hidden inputs, Alberta hides the tile and the input and widens form 1 to `col-12`. Drove `store()` end-to-end with `Mail::fake()` and real fake PDFs, submitting **without** a second form: rejected on Ontario (`orea_400_form ... is required`), accepted on Alberta and stored with `orea_400_form = NULL` and `lease_form_2_label = NULL`; the probe application and its uploaded files were then deleted (25 applications before and after). Rendered all five document lists for an Alberta application forced into the disabled state — row dropped and counts down on every one — and re-rendered the unmodified row, which still shows its form-2 document. Screenshotted Alberta and Ontario headless at 1440px and 375px. `php artisan view:cache` compiles cleanly; `php -l` on all changed PHP.

| File | Change |
|---|---|
| [database/migrations/2026_08_17_000001_make_orea_400_form_nullable_on_tenant_applications_table.php](database/migrations/2026_08_17_000001_make_orea_400_form_nullable_on_tenant_applications_table.php) | New — `orea_400_form` NOT NULL → NULL (down() blanks nulls first, then restores NOT NULL) |
| [app/Models/Province.php](app/Models/Province.php) | `formLabelsFor()` returns `form_2_enabled` |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `formLabels()` returns `form_2_enabled`, true when the snapshot has a label, a file exists, or the province enables it |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `$provinceLabels` resolved before `$rules`; `orea_400_form` required only when `$collectsForm2`; `lease_form_2_label` snapshotted as null otherwise |
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Second tile and its hidden input wrapped in `@if($leaseForms['form_2_enabled'])`; form 1 tile `col-md-6` → `col-12` when alone |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php), [landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php), [admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php), [landlord/tenants/rate.blade.php](resources/views/landlord/tenants/rate.blade.php), [landlord/tenants/complaints/create.blade.php](resources/views/landlord/tenants/complaints/create.blade.php) | Drop the form-2 entry from `$files` when `form_2_enabled` is false |
| [resources/views/landlord/tenants/application.blade.php](resources/views/landlord/tenants/application.blade.php) | Form-2 paragraph wrapped in the same condition |
| [DB/update_provinces_lease_form_labels.sql](DB/update_provinces_lease_form_labels.sql) | Warning header — the script sets a form-2 label for every province, so re-running it now would switch the second upload back on everywhere |

### 2026-08-17 — Tenancy-form tiles use the red `*` marker instead of a "Required" badge

The two upload tiles on the tenant apply page were the only required fields on that page marked with a grey `badge badge-light` reading "Required"; everything else ("Total Number of Occupants", "Bi-Weekly income", …) uses `<span class="text-danger">*</span>`. Both badges are now that same red asterisk.

The asterisk stays a **sibling** of `.title` rather than going inside it, because the submit-time JS validation reads `.title`'s `innerText` to build its "Please upload …" SweetAlert message — nesting it would have produced "Please upload OREA 410 Form *." `.upload-tile-head` is `display:flex; justify-content:space-between`, which would fling a lone trailing span to the far right of the tile, so the marker carries `mr-auto` to keep it tight against the label. The "Missing / Expired" and "Current & Valid" badges in the Documents card are freshness status, not required markers, and were left alone.

Tested: rendered property #2047 (Alberta, one tile) and #2023 (Ontario, two tiles) — zero `>Required<` badges left, one and two `*` markers respectively, and every Documents-card tile keeps its status badge. Screenshotted both headless at 1440px: the asterisk sits immediately after the form name, matching the other required labels on the page.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Both `badge badge-light … Required` spans → `<span class="text-danger ml-1 mr-auto">*</span>` |

### 2026-08-17 — Documents tab on `tenant/application/show` is now a table

The Documents tab rendered a grid of `col-md-4` upload tiles, one per document, grouped under an `<h6>` per category — visually unlike the Reference Check tab right next to it, which is a table. It's now a table with the same classes and conventions as that tab (`table-responsive` → `table table-striped table-hover align-middle`, a "Sl. No." first column, a plain `View` link in the last one).

Columns: **Sl. No. | Category | Document | Status | Last Updated | File**. Category grouping is preserved — rows still come out grouped in the same order, sorted by `slot` within each group — but the group name moved from a heading above each grid into its own column. Status keeps the existing `badge-success` "Uploaded" / `badge-light` "Not uploaded" wording, and a document with no `doc_name` still falls back to a muted "Document {slot}".

The old tile markup is **commented out in place** rather than deleted, and the `.upload-tile` / `.upload-tile-head` / `.upload-tile .title` rules in the page's `@push('styles')` block were left untouched even though nothing on this page renders them any more — they may be depended on elsewhere.

Tested: rendered the page through the same data `TenantApplicationController@show` passes, for a tenant with 9 documents (table present, 9 rows, correct order ID Proofs → Pay Slips → Credit Report → Bank Statements, `PASSPORT`/`NATIONAL ID` names and "Document 1..3" fallbacks all correct) and for a tenant with none (no table, "No documents uploaded yet." still shown). Confirmed the commented-out block emits nothing — output is byte-identical to the version where it was deleted. Screenshotted the Documents tab headless at 1440px and 375px; `php artisan view:cache` compiles the whole project.

| File | Change |
|---|---|
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | Documents tab tile grid → table; previous markup retained as a Blade comment; `<style>` block untouched |

### 2026-08-17 — Auth screens use the white logo

`/login`, `/register/email` and `/secret-admin/login` rendered `images/logo.png` inside `.form-box`, which `layouts/custom-guest.blade.php` paints solid blue (`#1c79c7`). All three now use `images/logo_white.png`. The `alt` on the two that said `"Illustration"` was corrected to `"AssuredRent logo"` at the same time.

Only these three views changed — the other pages on the same layout (`verify-otp`, `login-verify-otp`, `register-verify-otp`, `register`, `register-details`) still point at `logo.png` and would need the same one-line swap if the white logo is meant to be site-wide on auth screens.

**`images/logo_white.png` is 8617×10689 px / 766 KB** for a 117px-wide slot — roughly 92 megapixels, ~368 MB decoded in memory, against 300×372 / 20 KB for `logo.png`. It renders correctly but it's a real load cost on every auth page, worst on mobile. A downscaled copy (~234px wide for 2× retina) is worth doing before this goes to production.

Tested: rendered all three views and confirmed each emits exactly one logo `<img>` pointing at `logo_white.png` with the corrected `alt`, and that no `images/logo.png` reference survives on any of them. Screenshotted `/login` and `/secret-admin/login` headless at 1440×900 against the project's own CSS — the white mark reads cleanly on the blue card at the unchanged `max-width: 117px`.

| File | Change |
|---|---|
| [resources/views/auth/login.blade.php](resources/views/auth/login.blade.php), [auth/register-email.blade.php](resources/views/auth/register-email.blade.php), [auth/admin-login.blade.php](resources/views/auth/admin-login.blade.php) | `logo.png` → `logo_white.png`; `alt` set to "AssuredRent logo" |

**`landlord/tenants/{tenant}/application` is broken independently of this change** and could not be rendered end-to-end: `Landlord\TenantController@application` eager-loads `->with('references')`, but `TenantApplication` has no `references` relation, so the route throws `RelationNotFoundException` for any tenant who has an application. The view also reads `paystubs`, `bank_statements`, `current_address` and `current_landlord_name`, none of which exist on `tenant_applications`. It looks like a stale page that was never updated to the current schema — worth either fixing against the real columns or removing the route, but that's its own job.

### 2026-08-17 — "Leasing Forms" tab: per-province lease form uploads, two slots each

`admin/acknowledgement-details` gained a third outer tab, **Leasing Forms**, listing every province/territory with **two upload slots each** — one per form, matching the existing `lease_form_1_label` / `lease_form_2_label` pair. Files live in `public/leasing_forms` (the folder the existing PDFs were already in) and the public-relative paths are stored on two new columns, `provinces.lease_form_1_file` and `lease_form_2_file`.

The table renders one row per slot with the province name/code `rowspan`ned across both, so each province reads as a pair. The Form column shows that slot's configured label, or a muted "Not collected in this province" when the province has no label for it — today that's every province's slot 2 except Ontario's ("OREA 410 Form" / "OREA 400 Form"). The upload slot is still offered in that case, since an admin may load the file before setting the label; nothing asks a tenant for a second form until `lease_form_2_label` is filled in (that's the `form_2_enabled` rule from earlier the same day).

The 12 PDFs already sitting in `public/leasing_forms` were seeded onto **slot 1**, matched on `provinces.name`. `lease_form_2_file` starts NULL everywhere — there is no second-form file on disk for any province. Two rows in the mapping can't be completed and are deliberately left unset:

- **Nunavut** — no file exists for it, so both slots read "Not uploaded".
- **Nova Scotia** — `form-p-standard-form-lease-(Nova-Scotia).pdf` is on disk but there is **no Nova Scotia row in `provinces` at all** (ids skip 6), and no `cities` rows for it either. Adding the province would put it in the address dropdowns with an empty city list, so it needs its cities seeded in the same change — left as its own job. `CanadaProvincesCitiesSeeder` does contain both ('Nova Scotia'/'NS' plus Halifax and Sydney), so that's the source to use.

Seeding matches on `name`, not `id`, because the ids are not contiguous.

Things worth knowing about the implementation:

- An upload **keeps its own filename, cleaned down to `[A-Za-z0-9_-]`**. Whitespace and every special character — `(`, `)`, `&`, `.`, quotes, `#`, `@`, `%`, anything else — become separators, so `Québec Bail (2026) & Annexe.pdf` is stored as `Quebec_Bail_2026_Annexe.pdf`. `filenameFor()` transliterates first (via `Str::ascii`, not iconv `//TRANSLIT`, which is unreliable on Windows, so `Québec` → `Quebec` rather than `Qubec`), then collapses runs of separators to one — **a run containing a hyphen collapses to the hyphen**, which is what keeps `...-Act-(Northwest-Territories).pdf` reading as `...-Act-Northwest-Territories.pdf` instead of growing a stray `-_`. Nothing outside that character set can survive, so quotes, control characters and `../` traversal are all neutralised; an unusable result falls back to `<CODE>_form<slot>`. A name already present in the folder gets a short random suffix instead of overwriting — that covers both another province having uploaded the same filename (its row still points at that path) and re-uploading the same filename to this slot, where reusing the path would leave the new file on a URL browsers have already cached.
  - The rule was **verified against the 11 files renamed by hand** in `public/leasing_forms`: feeding each original name (`Alberta-AREA(ALBERTA).pdf`, `CSS-FOL-SNB-45-0065E-(New-Brunswick).pdf`, …) through the live upload path reproduces the exact name that file now carries on disk, 0 mismatches. Worth re-running that check if the sanitiser is ever touched.
  - The same rule was then applied to the folder itself (repointing `lease_form_1_file`/`lease_form_2_file` for anything renamed). One file still violated it: `landlord-rental-agreement-&-Labrador` style `&` → renamed to `landlord-rental-agreement-Newfoundland-Labrador.pdf` and its Newfoundland row repointed. No filename in the folder now holds a character outside `[A-Za-z0-9_-.]`.
- `Province::leaseFormUrl()` still rawurlencodes each path segment. Nothing on disk needs it any more, but it stays as the safety net for legacy paths and for anything hand-inserted into the column. All 11 seeded forms verified over real HTTP → 200 `application/pdf`.
- Replacing a form deletes the previous file, but only **after** the row points at the new one, and `deleteStoredFile()` refuses any path that doesn't `realpath()` inside `public/leasing_forms` — the column is admin-entered data and is never trusted as an arbitrary filesystem target.
- `{slot}` is constrained to `1|2` on the route **and** re-checked in `columnFor()`, which aborts 404 otherwise — the slot is interpolated into a column name, so it can never be allowed to reach the query as anything else.
- Validation uses an explicit `Validator` rather than `$request->validate()` so a failure redirects to `...#role-lease-forms` instead of wherever the referer points. `mimes:pdf,doc,docx` checks real file contents server-side, 10 MB cap.
- The tab is reopened from the URL hash after a redirect, and on a validation error (the errors alert sits above the tabs, but the form that failed is inside one).

`Province::formLabelsFor()` now also returns `form_1_file` / `form_2_file` (null when nothing is on record), so the blank forms can be offered for download on the tenant apply page / application detail pages later. **Nothing outside the admin tab consumes them yet** — that wiring wasn't part of this change.

Tested: ran the migration and confirmed both columns exist and all 11 seeded slot-1 paths resolve to real files via `is_file(public_path(...))`. Drove the page and both routes through the real HTTP kernel as an authenticated admin — page 200 with 24 upload forms (12 × 2), 11 download links, 13 "Not uploaded". Eight-step end-to-end run: uploaded to Nunavut slot 1; uploaded slot 2 on the same province and confirmed slot 1's row and file were untouched and the two filenames differ; replaced slot 2 (old file deleted, slot 1 intact); uploaded Ontario slot 2 and confirmed its seeded slot-1 file survived; rejected a `.txt` (302 back to the tab, correct message, row and file untouched); `/3` as a slot → **404**; as a tenant → **403**; then deleted each slot independently, confirming deleting slot 1 leaves slot 2 on disk. Probe files were cleaned up and both provinces restored — the original 12 files are intact and the table is unchanged apart from the seed. Screenshotted headless at 1440px and 375px against the vendored AdminLTE CSS (at 375px the table scrolls inside `.table-responsive`, `rowspan` grouping holds, page body doesn't overflow). `php -l` on all changed PHP, `php artisan view:cache` compiles every Blade, and `storage/logs/laravel.log` recorded nothing from the successful runs.

| File | Change |
|---|---|
| [database/migrations/2026_08_17_000002_add_lease_form_files_to_provinces_table.php](database/migrations/2026_08_17_000002_add_lease_form_files_to_provinces_table.php) | New — nullable `lease_form_1_file` / `lease_form_2_file` varchar(191) after `lease_form_2_label`, each `hasColumn`-guarded |
| [app/Http/Controllers/Admin/ProvinceLeaseFormController.php](app/Http/Controllers/Admin/ProvinceLeaseFormController.php) | New — slot-aware `update()` / `destroy()`, `columnFor()` guard, `filenameFor()` keeps the uploaded name with whitespace → `_` (sanitised, collision-suffixed), sandboxed old-file cleanup |
| [app/Models/Province.php](app/Models/Province.php) | Both file columns in `$fillable`; `formLabelsFor()` returns `form_1_file` / `form_2_file`; added `leaseFormUrl()` and `leaseFormExists()` |
| [app/Http/Controllers/Admin/RequiredDocumentController.php](app/Http/Controllers/Admin/RequiredDocumentController.php) | `index()` passes `$provinces`; imported `Province` |
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php) | New "Leasing Forms" outer tab — province table, two `rowspan`-grouped slot rows each; `$errors` alert; tab-from-hash, custom-file label and delete-confirm JS |
| [routes/web.php](routes/web.php) | `admin.lease-forms.update` (POST) / `admin.lease-forms.destroy` (DELETE) on `/{province}/{slot}`, `whereIn('slot', ['1','2'])`, inside the `role:admin` group |
| [DB/update_provinces_lease_form_files.sql](DB/update_provinces_lease_form_files.sql) | New — re-runnable seed, 11 UPDATEs on `lease_form_1_file` keyed on `name` |
| [DB/deploy_2026_08_17_lease_form_files.sql](DB/deploy_2026_08_17_lease_form_files.sql) | New — self-contained live deploy (both ALTERs + the same UPDATEs); run before uploading the PHP/Blade files, and upload `public/leasing_forms/*.pdf` too |

**Download links 404'd at first** — worth knowing, because it's a project-wide convention that's easy to miss. `Province::leaseFormUrl()` originally built `asset('leasing_forms/<file>')`, which resolves to `<root>/leasing_forms/<file>`. This app references **every** asset with the `public/` segment included — `asset('public/admin/...')` in the layouts (147 occurrences across the views) and `asset('public/'.$b->image_path)` for a stored relative path in `admin/banners/index.blade.php` — because the served root is one level above `public/`. Confirmed against the running server: `/assuredrent/public/leasing_forms/Alberta-AREA_ALBERTA.pdf` → 200, `/assuredrent/leasing_forms/Alberta-AREA_ALBERTA.pdf` → 404, and the public login page emits its own CSS as `http://localhost/assuredrent/public/admin/plugins/...`. So a stored public-relative path must be rendered as `asset('public/'.$path)`, never `asset($path)`.

### 2026-08-17 — Leasing Forms tab: labels editable inline, saved on change

The three province label columns (`lease_form_card_label`, `lease_form_1_label`, `lease_form_2_label`) were read-only on the Leasing Forms tab and only settable by running `DB/update_provinces_lease_form_labels.sql`. They're now inline text inputs on the same tab: the card heading sits in the province cell, each form slot's label sits in its own row, and **each input saves itself the moment it loses focus** — no save button, no page reload.

Two things drove the implementation:

- **`lease_form_2_label` is a behavioural switch, not just wording.** Empty means the province doesn't collect a second form, so the tenant apply page hides that upload and stops requiring it (the 08-17 `form_2_enabled` rule). Editing it here therefore changes what tenants are asked for, which the tab now says outright in its intro copy and in a hint under the field. The save response echoes `form_2_enabled` back and that field's toast reports which state the province was just put into, rather than a bare "saved". Blank input is stored as **NULL**, not `''`, so the `trim() !== ''` test that drives the switch can't be fooled by a whitespace-only value.
- **`labels()` writes only the keys it receives.** The tab posts one field per change, so an absent key must be left alone — an earlier draft assigned all three from `$data[...] ?? null`, which would have nulled the other two labels on every single-field save. Guarded with `$request->has()` and covered by a test that posts one field and asserts the other two are untouched.

The inputs are spread across two `rowspan`-paired `<tr>`s, which one `<form>` can't wrap, so AJAX isn't just a UX choice here — it's what avoids restructuring the table. `data-original` holds the last saved value: it's what an unchanged field is compared against to skip a pointless request, and what a failed save reverts the box to, so what's on screen never silently disagrees with the database.

Tested end-to-end through the real HTTP kernel as an authenticated admin: posted `lease_form_1_label` alone (200; card and form-2 values verifiably unchanged), then the card label alone (form 1 kept its new value); enabled Alberta's form 2 and confirmed on the **tenant apply page** that the `orea_400_form` upload appears, all three new labels render, and `data-required="true"` count goes 11 → 12; cleared it with a whitespace-only value and confirmed it stored as NULL, `formLabelsFor()['form_2_enabled']` went false, the upload and its hidden label input disappeared, and the required count went back to 11; 192 characters → **422** with the value unchanged, 191 → 200; empty payload → 200 with nothing nulled; as a tenant → **403** and not written. Alberta was restored to its original three values and the apply page re-rendered to confirm it's back to its original wording. The apply page is rendered via `PropertyApplyController@create` directly, because that route sits behind `tenant.approved` + `tenant.kyc` which the seed tenants don't all pass — an earlier draft of the probe went through the route and silently got a 302, making its assertions meaningless. Screenshotted at 1600px. `php -l` on the controller; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/ProvinceLeaseFormController.php](app/Http/Controllers/Admin/ProvinceLeaseFormController.php) | Added `labels()` (validates to `max:191`, writes only posted keys, blank → NULL, returns `form_2_enabled`) and `nullIfBlank()` |
| [routes/web.php](routes/web.php) | `admin.lease-forms.labels` — `POST admin/lease-forms/{province}/labels` |
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php) | Label text inputs in the province and form cells; `change`-handler posts the changed field, marks `is-valid`/`is-invalid`, reverts on failure, toasts the form-2 consequence; intro copy updated |

### 2026-08-17 — Apply page: province beside the card label, blank-form download beside each form label

On `tenant/properties/{property}/apply` the tenancy-forms card now shows the property's province next to the card heading — "Residential Rental Agreement **(Alberta)**" — and each upload tile offers a **Download blank form** link when the admin has uploaded a template for that province on the Leasing Forms tab.

Details that matter:

- The province suffix is **display only**. The hidden `lease_form_card_label` input still posts the bare label, so the wording snapshotted onto `tenant_applications` stays identical to what `formLabels()['card']` renders on the tenant/landlord/admin detail pages. It reads from the raw `properties.property_state`, so 'Québec' displays with its accent rather than the normalised match.
- The download link is placed **outside `.title`**, like the red `*` marker: the submit-time JS validation reads `.title`'s text to build its "Please upload …" message, and nesting the link would have produced "Please upload AREA Residential Tenancy Agreement Download blank form." Verified by asserting no `.title` on the rendered page contains that string. It sits after the `mr-auto` marker, so the `space-between` flex head right-aligns it.
- URLs are resolved in `PropertyApplyController@create`, not the Blade, and **only when the file is actually on disk** (`Province::leaseFormExists()`), so a row pointing at a deleted file renders no link rather than a broken one. `form_{1,2}_filename` is also passed through for the link's `title` tooltip.
- `.upload-tile-head` in `public/admin/css/custom-style.css` gained `flex-wrap: wrap`. Without it a long form name plus the nowrap link overflowed a narrow tile. It only takes effect where the row wouldn't have fitted anyway, and the other pages sharing that class (the Documents card on this same page, `admin/tenant_applications/show`, `landlord/tenants/rate`, `landlord/tenants/complaints/create`) were re-checked — label and status badge still sit on one line.

Tested by rendering the apply page for Ontario, Alberta, Nunavut and Québec properties: card heading carries the right province each time; download links appear once per slot that has a file (Nunavut, with none, renders zero), every linked filename verified present on disk, and no `.title` polluted. Forced a province row to point at a missing file and confirmed that slot's link disappears while the other slot's link and the upload tile itself are unaffected. Screenshotted at 1440px, plus the card pinned to 375px and 320px in isolation — at 375px the long label keeps its line and the link wraps beneath it, the short label keeps the link inline, and nothing crosses the boundary.

**Pre-existing, not caused by this change:** the whole apply page overflows horizontally at 375px. Confirmed by rendering the Nunavut page, which has **no** download links, and seeing the identical cut-off. The open required-documents modal is the likely culprit; not chased here.

Note on testing this page: it's rendered via `PropertyApplyController@create` directly, because the route sits behind `tenant.approved` + `tenant.kyc` which the seed tenants don't all pass, and because `$errors` isn't shared outside the web middleware group — the probe shares an empty `ViewErrorBag`, which is what a fresh GET would have.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `create()` adds `form_{1,2}_url` (null unless the file exists on disk) and `form_{1,2}_filename` to `$leaseForms` |
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | Province in a muted `()` span beside the card heading; "Download blank form" link in each tile head, outside `.title` |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.upload-tile-head` gained `flex-wrap: wrap` |

### 2026-08-17 — Removing a leasing form updates the row in place

The delete button on the Leasing Forms tab did `window.location = ...#role-lease-forms` on success — a full page reload. It now updates just that slot's cell in place after the confirmation: the file link and the button fade out and the cell falls back to the same "Not uploaded" the server would have rendered, with a toast. The tab stays open, the other rows keep their state, and a label edit in progress elsewhere on the page isn't thrown away.

The confirmation dialog is unchanged, the button is disabled while the request is in flight, and a failure re-enables it and surfaces the server's message instead of silently leaving a stale row. The `Swal.mixin` toast helper is now declared once and shared by the label saves and this.

Tested: JS syntax-checked (`node --check` on the extracted script block), and the delete route re-exercised end-to-end — still returns `{"success":true,"message":"<Province> form <n> removed."}`, which is what the handler reads for its toast, and deleting one slot still leaves the other slot's file on disk and in the row.

| File | Change |
|---|---|
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php) | Delete handler updates the cell in place instead of reloading; toast mixin hoisted and shared |

**Incident, recorded because the cause is a real hazard in this feature:** re-running the upload probe destroyed a `Form-410.pdf` an admin had uploaded to Ontario slot 2 through the browser between runs. The probe uploaded to that slot to exercise a province with a form-2 label, and **an upload replaces the slot and deletes the file it replaced** — so the real file was gone, unrecoverably, since `public/leasing_forms` is not tracked in git. `lease_form_2_file` was then left NULL by the probe's own cleanup. Labels were untouched.

Two lessons for anything that touches this feature:

1. `public/leasing_forms` is untracked and holds the only copy of each uploaded form. There is no undo. Treat it like production data.
2. The probe now has a **safety gate**: it enumerates the slots it intends to write to and aborts if any of them already holds a file, so it can only ever write into slots it has verified are empty. Any future test of the upload path must keep that gate, or back up the file bytes and restore them.

### 2026-08-20 — Property Description is required, 50–5000 characters

`landlord/properties/create` had no rule at all on `property_description` (the field simply wasn't in `store()`'s `$rules`), and `update()` had it as `nullable|string` — so a property could be published with an empty or one-word description. It is now `required|string|min:50|max:5000` on **both** methods, with the limits stated on the form and a live character counter.

The field lives in `landlord/properties/_form.blade.php`, which **create and edit share**, so the note and the `*` appear on both pages; leaving `update()` at `nullable` would have meant the edit page advertising a minimum it didn't enforce. The consequence to know: **9 of the 25 existing properties have a description under 50 characters**, and their landlords will have to expand it the next time they save an edit — the rule fires on any update, not just on description changes. If that's not wanted, `update()`'s rule is the single line to relax.

Implementation notes:

- The counter and the note are **one flowing line of text**, not a `d-flex justify-content-between` pair. The flex version overflowed instead of wrapping at 320px in testing, pushing the counter off-screen; plain inline text wraps at any width with no media query.
- The counter measures `value.trim().length`, matching what the server counts — Laravel's `TrimStrings` middleware trims the input before `min:50` sees it. The native `minlength="50"` attribute counts the raw value, so a 48-character description padded with spaces passes the browser and is then rejected server-side with a clear message; the counter is already red in that state.
- No client-side JS validation was needed: `create.blade.php`'s `validateBeforeSubmit()` already calls `form.checkValidity()` / `reportValidity()`, so `required` / `minlength` / `maxlength` are enforced before the SweetAlert confirm dialog opens. `edit.blade.php` does the same.

Tested: `Validator` against empty / null / 49 / 50 / 5000 / 5001 characters (each gives the expected pass/fail and message); `store()` driven end-to-end through the controller with 10-char, empty, 60-char and 5001-char descriptions — rejected, rejected, accepted (failing later on `agreement_file` only), rejected, with the property count unchanged at 25 so nothing was written. Rendered the real create page via `PropertyController@create` as an authenticated landlord and the edit page via `@edit` for property #2024 — both carry the `*`, the note, the counter and `required minlength="50" maxlength="5000"`. Screenshotted the rendered block against the vendored AdminLTE + `custom-style.css` at 1440px, 375px and 320px: the counter is red at 23 characters, muted at 69, and wraps onto its own line at 320px without crossing the container. `node --check` on the counter script; `php -l` on the controller; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/landlord/properties/_form.blade.php](resources/views/landlord/properties/_form.blade.php) | Description label gets the red `*`; textarea gets `required minlength="50" maxlength="5000"`, `is-invalid` on error and `aria-describedby`; note + live counter under the field; `@error` message; counter script appended at the end of the partial |
| [app/Http/Controllers/Landlord/PropertyController.php](app/Http/Controllers/Landlord/PropertyController.php) | `store()`: new `'property_description' => 'required\|string\|min:50\|max:5000'` rule. `update()`: `nullable\|string` → the same rule |

Note for future probes on this page: `$errors` is not shared outside the web middleware group, so a controller-level render of `_form` throws `Call to a member function getBag() on null` — share an empty `ViewErrorBag` first, as the earlier apply-page probes do.

### 2026-08-20 — User Details modal shows full local date/time with zone and region

`admin/users`' details modal rendered **Last Login**, **Created At** and **Updated At** as a bare `d M Y` (`13 Aug 2026`) converted to `config('app.timezone')`. They now read the way the property pages read, e.g. **"8:29 P.M. Thursday, August 13, 2026 (EDT), Time in Brampton, ON"** — same `TimezoneService::formatLocalDateTime()` the property `created_at_display` / `available_from_display` accessors use.

`users` has **no timezone column** (unlike `properties`, which stores `submission_timezone` / `available_timezone`), so the province is the only signal available: `users.province` is free text (`'Ontario'`, `'Québec'`, and at least one row holding the code `'ON'`), and `users.city` supplies the label. Users whose province isn't in the map fall back to `config('app.timezone')` — which is **`EST`**, a fixed-offset zone with no DST, so those rows read `(EST), Time in EST`. Same fallback the older property rows already show.

Because a province can arrive as a code or in the wrong case, `TimezoneService`'s two lookups moved behind a shared `lookupProvince()` that matches exact → case-insensitive → two-letter code. This only ever converts a former `config('app.timezone')` fallback into a real match, so nothing that resolved before resolves differently; property pages re-checked and unchanged.

The modal table also gained a `.table-responsive` wrapper. `custom-style.css` gives **every** `.table` a `min-width: 600px` under 768px, and the modal body is `.modal-dialog-scrollable` (`overflow-y: auto`, x hidden) inside a `.modal-content` with `overflow: hidden` — so on mobile the table was clipped with no way to reach the cut-off column. Measured in headless Chrome: without the wrapper the table is 650px inside a 464px body and is simply cut; with it, the wrapper is a real horizontal scroller (`scrollWidth` 650 > `clientWidth` 414). The longer date strings make this visible, but the clipping predates them.

Tested: the three accessors against real users in AB / ON / BC / NS / NB / SK / QC and the row whose province is stored as `'ON'` — each renders in its own zone with the correct DST abbreviation (`MST` in February vs `MDT` in March, `CST` year-round for Saskatchewan) and the right `City, PR` label; an unsaved model returns `null` rather than erroring; an unknown province falls back to `EST`. `TimezoneService` checked against 18 province inputs (name, lowercase, code, lowercase code, accented, padded, unknown, empty, null). Rendered `admin/users` through `UserController@index` as an authenticated admin — all 10 `data-user` payloads carry the long form and no `d M Y` value survives. Screenshotted the modal headless against the vendored AdminLTE + `custom-style.css`. `php -l` on both PHP files; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Services/TimezoneService.php](app/Services/TimezoneService.php) | `timezoneForProvince()` / `provinceAbbreviation()` now go through a new private `lookupProvince()` — exact, then case-insensitive, then two-letter code |
| [app/Models/User.php](app/Models/User.php) | New `display_timezone`, `last_login_at_display`, `created_at_display`, `updated_at_display` accessors + private `formatInUserTimezone()` |
| [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php) | Modal payload uses the three accessors instead of inline `format('d M Y')`; modal table wrapped in `.table-responsive` |

**Pre-existing bug, not fixed here:** the modal's **Country / Province / City** rows always show `-`. The view reads `optional($user->countryRelation)->name` (and `provinceRelation` / `cityRelation`), but `User` defines no such relations — Eloquent returns `null` for an undefined property rather than throwing — while `users.country` / `province` / `city` hold the plain text names directly. The fix is to read those three columns instead. It sits in the same `$userData` block the dates were changed in.

### 2026-08-20 — Landlord invoice: print-only logo and sign-off

`landlord/payments/{payment}/invoice` gained the site logo in the empty `<div>` above the invoice card — `asset('public/images/logo.png')`, which resolves to `http://localhost/assuredrent/public/images/logo.png` on this install (the `public/` segment is required, see the 08-17 leasing-forms note), `alt` from `config('app.name')`, capped at **140px tall** by a single `.invoice-logo` rule (no per-medium override — the logo only ever renders in print, so there is nothing to override). At 140px it renders 113×140 from a 300×372 source, which is about as large as this asset goes before print upscaling starts to soften it; anything bigger wants a higher-resolution logo file.

Both the logo and the existing "Received with thanks / AssuredRent Team" sign-off are **print-only**: `class="d-none d-print-block"`. That is Bootstrap 4's own pair, and it works here because AdminLTE's `@media print` display utilities are declared *after* `.d-none` in `adminlte.min.css` (verified by byte offset — 116200 vs 113957), so `d-print-block` wins when printing. No custom CSS needed.

The logo is deliberately **not** wrapped in a link: the page's `@media print` block hides every `a` and `.btn`, so a linked logo would vanish from exactly the medium it exists for.

Tested: rendered through `BackgroundCheckPaymentController@invoice` for payment #57 as the owning landlord — the `<img>` emits the exact URL above (verified 200 `image/png` over HTTP). Screenshotted two variants headless against the live vendored CSS: the screen view (logo and sign-off both absent, page otherwise unchanged) and a print simulation with the page's `@media print` rewritten to `@media screen` plus AdminLTE's print rules injected last (logo at the top, sign-off at the bottom, sidebar/top bar/buttons gone). `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/landlord/payments/invoice.blade.php](resources/views/landlord/payments/invoice.blade.php) | Logo `<img>` in the previously empty div, wrapper `d-none d-print-block`; sign-off block given the same classes; one `.invoice-logo { max-height: 140px }` rule |

### 2026-08-20 — Printed invoice was losing its Invoice Date / No / Order ID

Found while testing the logo above. The page's `@media print` block hid `.d-flex.justify-content-between` to drop the page-header row (title + Print/Back buttons) — but that is also the class on the invoice's **own** meta row, so every printed invoice came out without its heading, **Invoice Date, Invoice No and Order ID**.

The selector is now `.no-print`, and only the page-header row carries that class. `.no-print` is not a new convention: the vendored AdminLTE print block already declares `.content-header, .main-header, .main-sidebar, .no-print { display: none !important }`, which is also why the sidebar and top bar already disappear from printed pages without this view doing anything.

Tested: re-rendered the page through `BackgroundCheckPaymentController@invoice` for payment #57 and screenshotted it with the page's `@media print` rewritten to `@media screen` **plus** AdminLTE's own print rules applied — the printed view now shows the logo, the "Payment Receipt / Invoice" heading and all three meta values, with the sidebar, top bar and both buttons gone. Confirmed the header row is the only element carrying `no-print` and that the meta row no longer matches any hide selector.

| File | Change |
|---|---|
| [resources/views/landlord/payments/invoice.blade.php](resources/views/landlord/payments/invoice.blade.php) | Print hide list: `.d-flex.justify-content-between` → `.no-print`; page-header row tagged `no-print` |

The other two invoice pages were checked: `landlord/financial_payment/invoice` uses `.d-print-none` and is fine, and `admin/payments/invoice` carries the same `.d-flex.justify-content-between` rule but its only such row **is** the page header, so nothing is lost there today — the selector is still fragile, and any future flex row added to that invoice would silently vanish from print.

### 2026-08-29 — Homepage contact form: the "Mobile No." field was a duplicated email input

The Mobile No. field on the public homepage's contact form (`frontend/index.blade.php`) was a copy-paste of the Email field — `type="email"`, `name="email"`, `placeholder="you@example.com"`, the same `@error('email')` block. Two consequences: the browser demanded an email address in a field labelled "Mobile No.", and because both inputs posted under `name="email"` the second one **overwrote the first**, so the address the contact mails were sent to and replied to was whatever was typed into the mobile box. No phone number ever reached the server — `ContactController@submit` didn't validate or read one.

It is now a real field: `type="tel"`, `name="mobile"`, `inputmode="numeric"`, `maxlength="12"`, `pattern="\d{3}-\d{3}-\d{4}"`, placeholder `999-999-9999`, validated server-side with the same `regex:/^\d{3}-\d{3}-\d{4}$/` the registration (`RegisteredUserController`) and profile (`ProfileController`) screens already use, with a custom message so the default "format is invalid" wording doesn't reach the user. The number is passed through `ContactUsAdminMail` and rendered as a `tel:` link in the admin notification, above the message body — the tenant/landlord confirmation mail is unchanged.

The auto-format JS is the same digit-stripping formatter the registration screens use (10 digits max, hyphens inserted at 3 and 6), so a pasted `(416) 555-0134` or `4165550134` becomes `416-555-0134` rather than being rejected. It also clears `setCustomValidity` on input, and sets a readable message on `invalid` — without it the browser shows a bare "Please match the requested format". `TrimStrings` means a padded value still passes, matching registration.

Tested: rendered `/` through the real HTTP kernel — exactly one `name="email"` and one `name="mobile"` on the page (was two `name="email"`), with the full attribute set present. Drove `POST /contact` end-to-end with `Mail::fake()` — missing mobile and unformatted `4165550134` both rejected with the custom message and no mail sent; `416-555-0134` redirects to `contact.thank-you` with the admin mail carrying `senderMobile`, the `tel:` link in its rendered body, the sender's email still in the body and still set as reply-to, and the confirmation mail still sent. `Validator` checked against null / empty / 10 bare digits / short / long / letters / `+1`-prefixed. `node --check` on the page's script block plus the formatter run over 7 inputs. Screenshotted the section headless at 1440px (Email and Mobile side by side in the `col-md-6` pair) and 375px (stacked); `php -l` on both PHP files and `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php) | Duplicated email input → `tel` input named `mobile` with `pattern`/`maxlength`/`inputmode` and its own `@error` block; auto-format + custom-validity JS appended to the page script block |
| [app/Http/Controllers/Frontend/ContactController.php](app/Http/Controllers/Frontend/ContactController.php) | `mobile` validation rule + custom message; passes it to `ContactUsAdminMail` |
| [app/Mail/ContactUsAdminMail.php](app/Mail/ContactUsAdminMail.php) | New `$senderMobile` constructor property, passed to the view |
| [resources/views/emails/contact/admin_notification.blade.php](resources/views/emails/contact/admin_notification.blade.php) | Mobile row as a `tel:` link between Email and Message |

### 2026-08-29 — Contact form thank-you redirect (verified; header logo fixed)

Checked as a follow-up to the contact-form fix above: the redirect was **already in place and working** — `ContactController@submit` ends in `redirect()->route('contact.thank-you')`, the route exists (`GET /contact/thank-you`), and so does the view (`frontend/contact-thank-you.blade.php`, standalone Bootstrap 5 + AOS like the homepage). Nothing needed creating.

Verified end to end through the real HTTP kernel with `Mail::fake()`: a valid POST returns 302 to `/contact/thank-you`, following that redirect renders 200 with the "Message Sent!" card, the success icon, the confirmation-email copy and the Back to Home button, and both mails are still sent.

One real bug was found while screenshotting it and fixed: the page's header logo was `height="80"` where the homepage header uses `height="50"`, which pushed the page **6px wider than the viewport at 375px** (`scrollWidth=381` vs `375`, the overflowing element being `a.navbar-brand`). Set to `50` — the page now measures `scrollWidth == viewport` at both 375px and 320px with no element past the edge, and the header matches the homepage.

**Testing note for this project — headless Chrome on this machine clamps its window to a 482px minimum**, so `--window-size=375` lays the page out at 482 CSS px and the screenshot merely crops it, which reads as a false overflow. Any responsive claim below ~482px must be measured by loading the page in a **fixed-width `<iframe>` inside a wider host page** and reading `contentWindow.innerWidth` / `documentElement.scrollWidth` from it. Also pass `--virtual-time-budget=4000`; without it the screenshot fires before AOS finishes and everything renders half-faded.

Unrelated and pre-existing: the app is not currently reachable over Apache at `http://localhost/assuredrent/public/` — `/` returns 403 and `/login` 404 — so live-URL browser testing isn't possible right now; pages were rendered through the HTTP kernel and screenshotted from the rendered HTML with `asset()` URLs rewritten to `file:///` paths.

| File | Change |
|---|---|
| [resources/views/frontend/contact-thank-you.blade.php](resources/views/frontend/contact-thank-you.blade.php) | Header logo `height="80"` → `height="50"`, matching the homepage and clearing the 375px horizontal overflow |

### 2026-08-29 — ID Proof 1 / 2 on the apply page also accept an image (JPG/PNG, max 1MB)

`tenant/properties/{property}/apply` rendered all nine document tiles from one loop with `accept=".pdf"` and validated every one as `mimes:pdf|max:2048`. The two ID proofs now also take a photo of the document — **JPG/PNG capped at 1MB** — since tenants photograph a licence or passport rather than scan it. The other seven documents and both tenancy forms are unchanged: PDF only, 2MB.

The 1MB image cap is a **closure rule, not `max:1024`**, so a *PDF* ID proof keeps the same 2MB allowance as the rest of the form. The closure tests `UploadedFile::getMimeType()`, which sniffs the file's real content, rather than the client-supplied type or the extension — a `.txt` renamed `.jpg` is rejected by `mimes` before it gets there.

Two message overrides came with it, because the defaults are actively misleading here:
- `id_proof_*.mimes` — the default lists the extensions but not the two different size caps, which is the part tenants get wrong.
- `id_proof_*.max` — an image over **2MB** trips `max:2048` before the closure runs, so the default "must not be greater than 2048 kilobytes" would state the wrong limit for an image.

The view also emits `data-image-max-bytes="1048576"` on those two inputs, and the submit-time JS blocks an oversized image before the upload starts. That isn't cosmetic: **a server-side failure clears every file input on the page**, so without the client check a tenant uploads nine files, waits, and then has to re-pick all of them. The JS deliberately checks `file.type.startsWith('image/')` only — a PDF still falls through to the server's 2MB rule. Boundary is consistent on both sides: exactly 1MB (1048576 bytes) passes.

Storage needed no change — `buildPublicUploadName()` already keeps the uploaded file's real extension, so an image lands as `id_proof_1_<stamp>_<slug>_<rand>.png`.

Tested: `Validator` against 7 fixtures (9KB PNG, 1.17MB JPG, 6MB JPG, tiny/1.4MB/2.5MB PDFs, and a text file renamed `.jpg`) on both an ID proof field and an unchanged `pay_slip_1`, confirming the second is still PDF-only. Rendered the real page for property 2049 (Saskatchewan) via `PropertyApplyController@create` — exactly the two ID proofs carry `accept=".pdf,.jpg,.jpeg,.png"` + `data-image-max-bytes`, the other eight inputs are unchanged, and the help text splits 2/8. Drove `store()` end to end with `Mail::fake()` and real `UploadedFile`s: 1.17MB JPG, 6MB JPG and the fake `.jpg` each **rejected with no row written**; a 9KB PNG and a PDF both **accepted**, with the PNG stored `.png` and present on disk. Confirmed the stored image renders on `tenant/property_applications/show`. Probe applications and every file they wrote were deleted afterwards — 28 applications before and after, no orphaned acknowledgment or communication rows, probe upload dir empty. `node --check` on the page's script block; screenshotted at 1440px and inside a 375px iframe (the long help text wraps to two lines inside the tile, no overflow). `php -l` and `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | `$allowsImage` per tile; `accept` and help text branch on it; `data-image-max-bytes` on the two ID proofs; client-side image size check in `validateForm()` |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | ID proofs validated `mimes:pdf,jpg,jpeg,png` + `max:2048` + a mime-sniffing 1MB image closure; four custom messages |

**Two things found while doing this, not changed:**

1. `landlord/applications/show`'s `$files` map **has never included the ID proofs** — it lists the pay stubs, credit report, bank statements and lease forms only. So a landlord reviewing an application cannot see either ID document from that page, whatever its format. Pre-existing; flagged because it looks like an omission rather than a decision.
2. The tenant wizard (`tenant/application/step3` → `TenantApplicationController`), where these documents are *first* uploaded to the profile, validates every document as PDF-only at 2MB via `TenantDocumentsRequest`, so it does **not** accept the images this form now takes. Worth aligning with the rules above. **[Corrected 01-09-26 — this note originally claimed the wizard applied no `mimes` or size validation at all; `TenantDocumentsRequest` has always carried `mimes:pdf|max:2048`. Aligned on 2026-09-01, see below.]**

### 2026-08-29 — Property column on the admin Background Check list

`admin/background-check/pending` listed Application # / Tenant / Landlord but never named the **property** the application was for, so an admin working the queue couldn't tell which listing a check belonged to without opening each row. Added a **Property** column (`property_title`) to both tabs — Pending and Background Check completed — placed between Application # and Tenant.

The data was already loaded: `pendingList()` eager-loads `property.user` for the landlord name, so rendering `optional($app->property)->property_title` adds no queries. Follows the cell convention used by `admin/income_verifications/index` (`optional(...)->property_title ?? '—'`), which keeps a row with a deleted property rendering.

Two things had to move with the column: both empty-state rows were `colspan="8"` and are now `colspan="9"`, and the search — which covered application #, tenant and landlord — now also matches `property_title`, since a column you can see but can't filter on is a trap. The search box placeholder was updated to say so.

Tested through the real HTTP kernel as an authenticated admin: page 200, both tables render **9 headers and 9 cells per row** with the correct titles, 8 pending + 8 checked. Searched the new field — an exact title ("New Property 280826") and a partial ("280826") each return the right single application, where before both returned nothing; a tenant-name search still returns what it did. Forced the empty state with a nonsense query and confirmed both `colspan="9"` rows render and span the full width. Screenshotted at 1440px (table fits, no wrap) and measured inside a true 375px iframe: `bodyScrollW == 375`, with the 818px table scrolling inside its 339px `.table-responsive` wrapper — the page itself doesn't overflow. `php -l` on the controller; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/admin/applications/background_pending.blade.php](resources/views/admin/applications/background_pending.blade.php) | `Property` `<th>` + `<td>` in both tables; empty-state `colspan` 8 → 9; search placeholder updated |
| [app/Http/Controllers/Admin/BackgroundCheckController.php](app/Http/Controllers/Admin/BackgroundCheckController.php) | `pendingList()` search also matches `property.property_title` |

### 2026-08-29 — Property name on the Background Check list links to the property

Follow-up to the column added the same day: the property title on `admin/background-check/pending` is now a link to `admin.properties.show`, in both the Pending and Background Check completed tables.

Wrapped in `@if($app->property)` rather than `optional()`, because the fallback has to skip the `route()` call as well as the title — `route('admin.properties.show', null)` would throw, where the old plain-text cell degraded to a dash. The dash branch is unchanged.

Kept in the **same tab**, matching the "View Property" action button on `admin/properties/index`; the browser back button returns to the list with its search and pagination query string intact.

Tested: rendered the page as an authenticated admin — 16 property links for 16 rows across both tables, each pointing at the right `admin/properties/{id}`, and two of those targets fetched through the kernel returning **200**. Exercised the null-property branch via `Blade::render()` with a stub whose `property` is null — still renders the dash, no route error. Screenshotted at 1440px: titles read as links, distinct from the plain-text Tenant/Landlord columns, row heights unchanged. `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/admin/applications/background_pending.blade.php](resources/views/admin/applications/background_pending.blade.php) | Property cell in both tables wraps the title in an `admin.properties.show` link, guarded on `$app->property` |

### 2026-08-29 — Fixed: generate-agreement 500'd on a missing email view

`landlord/applications/{application}/generate-agreement` threw `InvalidArgumentException: View [emails.property_applications.agreemeent_file_send] not found`. The view name in `PropertyApplicationReviewController::sendCongratulationEmail()` was misspelt (**agreemeent**) *and* no view of either spelling had ever been created — so this had failed on **every** agreement generation since that method was introduced, not just once.

**The important part is where in the flow it threw.** `generateAgreement()` does its database work first — sets `agreement_id`, `final_move_on_date`, `status = 'Approved'`, writes the `PropertyCommunication` row, flips the property to `sold-out` — and sends the tenant's `ApplicationCommunicationMail`, *then* calls `sendCongratulationEmail()`. None of that is in a transaction, so it was all committed before the exception. Confirmed on application 57 from the reported failure: it is Approved with `AGR-M0YR-260829-57` and property 2049 is `sold-out`, despite the landlord seeing a 500. The landlord saw a failure page for work that had actually succeeded.

The other casualty is ordering: `notifyOtherApplicants()` is called on the line *after* the throw, so **the "Property No Longer Available" email has never been sent to any competing applicant**. Property 2049 happened to have no other live applicants, so nothing was missed there, but any earlier approval on a contested property silently skipped it.

Created `agreement_file_send.blade.php` (correct spelling) extending `emails.layouts.base` like its siblings, and pointed the controller at it. `$data` gained `applicationUrl` (`route('tenant.applications.show', $application)`) so the mail can actually link to the agreement it tells the tenant to check — it is rendered inside `@if(!empty(...))` with a "log in to your portal" fallback, and the Address row is likewise conditional, so a caller that omits either doesn't produce a broken line or an empty `href`.

Tested: invoked the real private `sendCongratulationEmail()` through reflection with `mail.default` swapped to `array` (renders for real, sends nothing) — one message, subject "Check Your Final Agreement File", to the tenant, carrying the correct agreement ID, application ID, property, move-in date and portal link, no undefined-variable output. Then ran the **whole `generateAgreement()`** for application 54 as its owning landlord inside a `DB::beginTransaction()` / `rollBack()` — it now returns the success redirect with its flash message (proving execution reaches past *both* mail calls) and renders 2 emails; after rollback the application is back to `Pending` with a null `agreement_id`, the property back to `approved`, and the only `property_communication` row is the tenant's pre-existing one from 20 Aug. Rendered the view's no-`applicationUrl` and blank-address branches (fallback line present, no `href=""`, Address row dropped). Swept **every** `emails.*` view this controller references — all three now resolve — and rendered `property_sold_out` and `congratulation` with the exact data keys their callers pass, since `property_sold_out` had never once executed either. `php -l`, `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/emails/property_applications/agreement_file_send.blade.php](resources/views/emails/property_applications/agreement_file_send.blade.php) | New — the missing view; agreement details table plus a portal link, both optional fields guarded |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `sendCongratulationEmail()` points at the correctly-spelled view; `$data` gains `applicationUrl` |

**Not changed, worth deciding on:**

1. **Application 57's tenant never received this email** — the run that failed had already approved the application. Re-sending it is a one-liner against the now-working method, but it sends a real email to a real tenant, so it needs a go-ahead.
2. **`generateAgreement()` is not transactional and mail failures are not caught.** Any mail problem (SMTP down, a future missing view) still 500s *after* the approval is committed, still skips `notifyOtherApplicants()`, and still shows the landlord an error for work that succeeded. Wrapping the two mail calls in `try`/`catch` with a `Log::error` — or moving the sends after a committed transaction — would make the outcome match what the landlord is told.

### 2026-08-29 — Income-verification emails were sent twice (tenant and admin too, not just the landlord)

Reported as the landlord getting the completion email twice after a tenant's income verification. The cause is registration, not dispatch: **every listener for `IncomeVerificationCompleted` was registered twice.**

`app/Providers/EventServiceProvider.php` still carried a Laravel-10-style `$listen` array, but Laravel 11+ **also** auto-discovers every listener in `app/Listeners` from its typed `handle()` argument. `php artisan event:list` showed each of the three listeners twice — once as `App\Listeners\X` (from `$listen`) and once as `App\Listeners\X@handle` (from discovery). So the duplicate hit **all three recipients**: tenant (`IncomeVerificationSuccessMail`), landlord (`LandlordIncomeVerificationCompletedMail`) and admin (`AdminIncomeVerificationCompletedMail`).

Ruled out as causes before changing anything: the event has only **one** live dispatch site (`InveriteService::processVerified`) — `Api/back/InveriteWebhookController` also fires it but sits in a `back/` backup folder and is not routed (`routes/api.php` points at `Api\InveriteWebhookController`) — and `processVerified()` early-returns when the row is already `verified`, so the webhook and the every-minute `income-verification:sync` command cannot double-fire it.

Fixed by emptying `$listen` and letting auto-discovery be the single registration path. The provider file is kept, with a comment saying why the array is empty, so nobody re-adds the entries and reintroduces the bug — a listener placed **outside** `app/Listeners` would still need registering there.

Tested: dispatched `IncomeVerificationCompleted` with `Mail::fake()` — **2 of each mail before, 1 of each after**. Then ran the actual dev-simulator path (`InveriteSimulatorController::complete()` on the reported GUID `FAKE-11E04D461F3AB0D40320E04F`, verification #37) inside a `DB::beginTransaction()` / `rollBack()`: status went `email_sent` → `verified`, exactly one of each of the three mails, and the row was restored to `email_sent` afterwards so the verification is still pending for whoever completes it for real. Diffed the full `php artisan event:list` before and after — the **only** change is the removal of the three duplicate registrations, nothing else in the map moved. No `bootstrap/cache/events.php` existed, and `event:clear` was run regardless.

| File | Change |
|---|---|
| [app/Providers/EventServiceProvider.php](app/Providers/EventServiceProvider.php) | `$listen` emptied (was registering the three income-verification listeners that auto-discovery already registers), with a comment explaining why it must stay empty |

**Deployment note:** if the production server has ever run `php artisan event:cache`, the cached map still contains the duplicates — run `php artisan event:cache` again (or `event:clear`) after deploying this, or the emails keep doubling there.

**Two pre-existing things found while tracing this, not changed:**

1. `InveriteService::processVerified()` does `$verification->application->update(['income_verification_status' => ...])`, but `tenant_applications` **has no such column** and it isn't in `$fillable` — Eloquent silently drops it, so the line is a no-op that has never written anything. Harmless today: the landlord dashboard reads `iv.status as income_verification_status` aliased from the `income_verifications` table itself, so the real status is displayed correctly. It's dead code that reads like a working status write.
2. `Illuminate\Auth\Events\Registered` also lists `SendEmailVerificationNotification` twice. This is **not** caused by the provider above — the duplicate survived the fix unchanged. It's inert here: `User` does not implement `MustVerifyEmail` and no controller dispatches `Registered` (registration goes through the custom OTP flow), so nothing fires it.

### 2026-08-29 — The final agreement was never stored: no attachment, no tenant copy (and now landlord resend)

Reported as "the agreement email goes out but the document isn't attached, and the tenant has no way to see the final agreement copy". The cause is one missing thing that four separate features were all quietly built on top of: **`tenant_applications` had no `agreement_file` or `signed_agreement_file` column.**

Eloquent returns `null` for an undefined attribute instead of throwing, so nothing ever errored — it just silently did nothing:

- The landlord's "Upload & Submit" modal posts `agreement_file` to `generate-agreement`, but `generateAgreement()` **never read the file**. The uploaded PDF was discarded on every submit.
- With nothing stored, the email had nothing to attach — and `sendCongratulationEmail()` didn't attach anything anyway.
- Both Agreement tabs (landlord *and* tenant) are gated on `$application->agreement_file`, so **neither ever rendered**. The tenant's tab was already fully built — agreement number, download links, signed-copy row — it just could not appear.
- `tenant.applications.download-agreement` routed to `Tenant\PropertyApplyController@downloadAgreement`, **a method that did not exist**, so the tenant's link would have thrown even once the tab appeared.

Fixed all four, plus the follow-up request that the landlord not be able to re-upload:

1. **Migration** adds `agreement_file`, `agreement_original_name` and `signed_agreement_file` (191, nullable, `hasColumn`-guarded). `signed_agreement_file` is included because `uploadSignedAgreement()` and both Agreement tabs already wrote/read it — that flow was broken in exactly the same way.
2. **`generateAgreement()`** stores the upload on the `public` disk under `tenants/{tenant_id}/AGREEMENT/`, matching the convention `uploadSignedAgreement()` already used. The rule is `nullable|file|mimes:pdf|max:5120` — **not** `required`: three other forms on the same page post to this same route with no file (the accept/propose/counter-date forms), so requiring it would break them.
3. **The email attaches the PDF**, named from `agreement_original_name`. The path is resolved and existence-checked *before* the `Mail::send` closure, so a row pointing at a deleted file still sends the email (with its portal link) instead of throwing — which matters, because this send happens after the approval has already been committed.
4. **`Tenant\PropertyApplyController::downloadAgreement()`** implemented, mirroring the landlord method but with the tenant ownership check; `?type=signed` serves the signed copy, and a set-but-missing file 404s rather than stack-tracing.
5. **The agreement is uploaded once.** Once one exists, the landlord's modal shows the file with Download + **Resend to Tenant** instead of a file input, and the Agreement tab row gains the same pair. New `POST landlord/applications/{application}/resend-agreement` re-sends the email **only** — it never re-uploads, re-approves or touches a date. `generateAgreement()` enforces the same rule server-side (`hasFile() && !$application->agreement_file`), so a stale page or hand-made POST cannot overwrite the signed-off PDF.

Tested end to end, everything inside `DB::beginTransaction()` / `rollBack()` with `mail.default` swapped to `array`, and every file written to disk deleted afterwards (application 58 is back to `agreement_file = NULL`, no stray files under `tenants/1137/AGREEMENT/`):

- **Upload:** posted a real PDF through `generateAgreement()` — stored at `tenants/1137/AGREEMENT/agreement_<stamp>.pdf`, 19.6KB on disk, `agreement_original_name` = "Final Lease Agreement.pdf", and the email came out with **1 attachment** carrying the original filename.
- **No-file regression:** the same route posted without a file still succeeds, returns the success flash, leaves `agreement_file` NULL and sends the email with 0 attachments — the other three forms are unaffected.
- **Validation:** valid PDF passes; 5.3MB PDF, PNG and a text file renamed `.jpg` are each rejected; absent passes.
- **Tenant side:** the Agreement tab now renders, showing "Agreement File: Received / Download Agreement" plus the signed-copy row; `downloadAgreement()` returns **200** with `Content-Type: application/pdf` and `filename="Final Lease Agreement.pdf"`, and `?type=signed` with nothing uploaded returns a clean **404**.
- **Landlord states:** with no agreement on file the upload input renders and no resend button exists; with one on file the upload input is **gone**, the filename and download link show, and the resend form appears in both the pane and the modal. A second upload attempt left the original file and name untouched.
- **Resend authorization:** owner with no file on record → "There is no agreement file on record to resend."; a different landlord → **403**; the tenant → **403**; **0 emails** sent across those three attempts. A successful resend sends one email with the attachment.

| File | Change |
|---|---|
| [database/migrations/2026_08_29_000000_add_agreement_files_to_tenant_applications_table.php](database/migrations/2026_08_29_000000_add_agreement_files_to_tenant_applications_table.php) | New — `agreement_file`, `agreement_original_name`, `signed_agreement_file` |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `generateAgreement()` validates and stores the upload (and refuses to replace an existing one); the agreement email attaches the PDF; new `resendAgreement()`; imported `Storage` |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | New `downloadAgreement()` (the route's missing target); imported `Storage` |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Agreement row gains Download + Resend and the stored filename; `#sendAgreementModal` shows the file and a resend instead of a second upload when one exists |
| [routes/web.php](routes/web.php) | `landlord.applications.resend-agreement` (POST) |
| [DB/deploy_2026_08_29_agreement_files.sql](DB/deploy_2026_08_29_agreement_files.sql) | New — the three `ALTER TABLE` adds for the live server, to run before uploading the PHP/Blade files |

**Deployment:** run the SQL (or the migration) first, and make sure `php artisan storage:link` is in place — agreements are served off the `public` disk.

**Related, still open:** `sendAgreementFileSendEmail()` in the same controller is dead code — never called, and it sends the older `congratulation` view with no attachment. It looks like an earlier attempt at exactly this feature and is now misleading; safe to delete.

### 2026-08-29 — Landlord could not accept a move-in date once that date had passed

Reported as "the landlord already accepted the move-in date and sent the agreement, but the tenant's page doesn't update". The tenant page was right — **nothing had been saved**. Application 54 was still `Pending` with a null `agreement_id` and no landlord row in `property_communication`; the submit was rejected by validation and bounced.

`generateAgreement()` validated `final_move_on_date` as `required|date|after_or_equal:today` on **every** path. But the three "Accept" buttons post the date that is already on the table — the tenant's `requested_move_in`, or a date proposed earlier in the thread — verbatim. Application 54's tenant asked for **24 Aug** and it was **29 Aug**, so accepting it could never succeed. The landlord got "The final move on date field must be a date after or equal to today" in the page-top alert, after the modal had closed, which reads as the button simply doing nothing.

Per the user's decision (asked, because it changes business behaviour): **a date already on the table may be accepted even if it has since passed; a brand-new date still cannot be back-dated.** The set of acceptable stale dates is read from the database — `property_communication.proposed_move_in` for this application, plus `requested_move_in` — rather than from a hidden "this is an accept" field, so a tampered post cannot smuggle in an arbitrary past date. The rule is assembled before `validate()` and `after_or_equal:today` is appended only when the posted date isn't one of those.

Note `approve()` in the same controller still carries the unconditional `after_or_equal:today`. Left alone deliberately: its route (`landlord.applications.approve`) is not referenced by any active view, so it is not part of this flow.

Tested against application 54 with every path, each in a rolled-back transaction: the tenant's requested 24 Aug — **accepted** (was rejected); a future date and today — accepted; an arbitrary past date and yesterday, neither ever agreed — **still rejected** with the same message; a malformed value — rejected. A date proposed in the communication thread three days ago — accepted, confirming the thread lookup and not just the `requested_move_in` fallback. Then the user's actual action end to end, accepting the stale date *and* uploading the agreement PDF: status → `Approved`, `agreement_id` generated, `final_move_on_date` = 2026-08-24, file stored on disk, property → `sold-out`, and the agreement email sent with **1 attachment**. Everything was rolled back and the probe file deleted — application 54 is back to `Pending` with `agreement_file` NULL.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `generateAgreement()` builds `$moveInRules` from the dates already agreed for this application; imported `Carbon` |

**The landlord must redo the action** — the original attempt never saved anything, so application 54 is still Pending and there is nothing to migrate or repair.

### 2026-08-29 — Tenant can now upload the signed agreement (button was unreachable, and the upload 500'd)

`tenant/applications/{id}#agreement` offered no way to upload the signed copy. Three separate faults, each enough on its own to break it:

1. **The button was in an inverted condition.** It sat in the `@else` of `@if ($application->agreement_file)` — so it appeared only when there was **no** agreement to sign, and disappeared the moment one arrived.
2. **It was in a section that closes when the agreement is generated.** That block lives in the Communication tab under `@if (!$communicationClosed)`, and `$communicationClosed = status === 'Rejected' || ($agreement_id && $final_move_on_date)`. So even with the condition fixed it would have been unreachable exactly when the tenant needs it — the "Communication closed." branch renders instead.
3. **The upload itself threw.** `uploadSignedAgreement()` calls `Auth::id()`, but `Landlord\PropertyApplicationReviewController` never imported the facade — PHP resolved it as `App\Http\Controllers\Landlord\Auth` and every upload died with `Class "App\Http\Controllers\Landlord\Auth" not found`. This surfaced only when the flow was actually exercised, since the button could never be clicked.

The action now lives on the Agreement tab's **"Signed Agreement File Sent"** row, which renders whenever there is an agreement on file: "— not uploaded —" plus **Upload Signed Copy**, becoming **Download Signed Copy** + **Re-upload Signed Copy** once uploaded. The Communication tab keeps its Download Agreement link; the misplaced upload button and a stray `<p>holl</p>` debug line went with it. The modal itself needed no change.

Tested against the real application 59 (Approved, landlord's `test_doc_2.pdf` on file): the button renders and the modal is present; uploading a PDF stores `tenants/1137/AGREEMENT/signed_agreement_<stamp>.pdf` (19.6KB on disk), sets the column, flashes success and logs the `property_communication` row; the page then shows Download Signed Copy **and** Re-upload; `?type=signed` download returns **200** with `filename=signed_agreement_AGR-ARDP-260829-59.pdf`, and the landlord's own download of the signed copy returns 200 too. Authorization: a different tenant → **403**, the landlord posting the tenant action → **403**. Validation: PNG and a text file renamed `.jpg` rejected as not-PDF, a 5.3MB PDF rejected on size. All in a rolled-back transaction with the probe file deleted — application 59 is back to `signed_agreement_file = NULL`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Upload/Re-upload button moved onto the Agreement tab's signed-agreement row; the inverted `@else` button and the `<p>holl</p>` debug line removed from the Communication tab |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | Imported `Illuminate\Support\Facades\Auth` — `uploadSignedAgreement()` fatal'd without it |

Worth noting: `uploadSignedAgreement()` is a **tenant** action living in the Landlord controller (the route points there). It works, but it belongs in `Tenant\PropertyApplyController` beside `downloadAgreement()`; moving it is a route + method relocation, its own small job.

### 2026-08-29 — Property status `sold-out` renamed to `rented-out`

"Sold-out" was the wrong word for a rental marketplace — nothing is sold. The value is now `rented-out` everywhere, including the existing data.

**`properties.property_status` is an ENUM**, so this could not be a find-and-replace plus an UPDATE: the new value has to exist in the enum before any row can hold it, and the old one can only be dropped once no row still uses it. The migration therefore widens the enum to hold both, moves the rows, then narrows it to `('pending','approved','rejected','rented-out')`. `down()` reverses all three steps. 7 rows were migrated on the dev database (4 pending / 18 approved / 7 rented-out after).

The visible badge on the landlord property page needed no change — it renders `ucfirst($status)`, so it now reads "Rented-out" on its own. The admin status-update endpoint was already limited to `approved,pending,rejected` and never referenced the old value.

The email view was renamed `property_sold_out.blade.php` → `property_rented_out.blade.php` along with its one `Mail::send()` reference and its user-facing sentence ("the property status has been updated to ...").

Tested: enum and data verified after migrating (property 2051 → `rented-out`); the renamed email view resolves, renders, and contains no "sold"; the landlord property page returns 200 with the badge reading **Rented-out**; `admin/properties` returns 200 unfiltered and **7 rows** for `?status=rented-out`, with the filter `<option>` reading Rented-out and no stale Sold-out option; the landlord dashboard renders with the new badge and no stale text. Tenant visibility rules re-checked against the real guard in `Tenant\PropertyController::show()` — a tenant **with** an application on a rented-out property still sees it, a tenant **without** one gets **404**, and an approved property is still browsable. The write path was driven through `generateAgreement()` in a rolled-back transaction: the property lands on `'rented-out'`. `php -l` on all changed PHP; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [database/migrations/2026_08_29_000001_rename_property_status_sold_out_to_rented_out.php](database/migrations/2026_08_29_000001_rename_property_status_sold_out_to_rented_out.php) | New — widen enum, migrate rows, narrow enum; reversible |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | Both `property_status` writes; the mail view name |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `acceptAgreement()`'s status write |
| [app/Http/Controllers/Tenant/PropertyController.php](app/Http/Controllers/Tenant/PropertyController.php) | `whereIn` browse filter and the `show()` visibility guard |
| [resources/views/admin/properties/index.blade.php](resources/views/admin/properties/index.blade.php) | Status filter option value + label |
| [resources/views/landlord/dashboard.blade.php](resources/views/landlord/dashboard.blade.php) | Status → badge-colour map key |
| [resources/views/emails/property_applications/property_rented_out.blade.php](resources/views/emails/property_applications/property_rented_out.blade.php) | Renamed from `property_sold_out.blade.php`; body wording |
| [DB/deploy_2026_08_29_rented_out.sql](DB/deploy_2026_08_29_rented_out.sql) | New — the same three steps for the live server |

**Deployment order matters:** run the SQL (or the migration) **before** uploading the PHP/Blade, because the new code writes `'rented-out'`, which the old enum rejects.

**Deliberately not changed:** `resources/views/landlord/_rem_030726_dashboard.blade.php` still has the old key — it is a dated backup, not active code. `database/migrations/2025_08_30_163352_alter_property_status_add_sold_out.php` also keeps the old value: it is the applied history of how the column got there, and rewriting it would desync any database that has already run it. An unrelated "shall not be sold" sentence in `layouts/custom-guest.blade.php` is legal copy, not a status.

### 2026-08-29 — Public homepage social icons wired to admin/settings (and every social link was broken)

The public homepage's social icons are now driven entirely by **admin/settings → Social Links**. Four of the six were already reading settings, but the set was incomplete and — more importantly — the links did not work at all.

**The links were broken, not just unwired.** `SOCIAL_FACEBOOK_URL` is stored as `facebook.com`, and a scheme-less `href` is a **relative path**: from `http://localhost/assuredrent/` the browser resolved it to `http://localhost/assuredrent/facebook.com`. Every social link entered as a bare domain went to a 404 on our own site instead of leaving it — on the homepage **and** the dashboard footer, which shares the same values.

Three new helpers on `App\Support\Settings` fix that in one place:

- `socialUrl($key)` — trims, returns `'#'` for blank or `'#'` (the documented "no destination" convention on that tab, where the icon still renders), passes `http://`, `https://`, `//`, `mailto:` and `tel:` through untouched, and prefixes `https://` on anything else. A side benefit worth knowing: a `javascript:` value entered in that field comes back as `https://javascript:...`, so it is neutralised rather than executable.
- `whatsappUrl()` — the number as `https://wa.me/<digits>`, or `'#'` when unset (wa.me takes digits only).
- `whatsappDisplay()` — `+91 9080585337` for display: last 10 digits are the subscriber number, anything before it the country code.

What changed on the page:

- **YouTube had no icon** in the homepage footer even though the setting existed and the dashboard footer already showed it. Added, plus a WhatsApp icon that renders only when a number is configured — six icons now.
- **The "WhatsApp Us" contact card was a hardcoded placeholder** (`+1 234 567 890`, `tel:+1234567890`). It now shows the configured number and links to wa.me, falling back to plain text when no number is set.
- **The floating WhatsApp button** read `config('assured.brand.whatsapp_number')` — a copy of the same setting, populated in `AppServiceProvider`. It now reads the setting directly, so the number and its formatting have one source. (That config key is still set in `AppServiceProvider` and `SettingsController::applyRuntimeConfig()` but is no longer read anywhere; harmless, and removable.)
- The dashboard footer's five links go through `socialUrl()` too, and every `target="_blank"` on both footers gained `rel="noopener"`.

Tested: rendered `/` through the real HTTP kernel — the six footer icons resolve to `https://facebook.com` (was `facebook.com`), `#`, `#`, `#`, `https://www.youtube.com/`, `https://wa.me/919080585337`; the floating button matches; the contact card renders `+91 9080585337` linking to wa.me; the `+1 234 567 890` placeholder is gone and no scheme-less social href remains on the page. Rendered a dashboard page as an admin — the five footer links resolve the same way, none relative. `socialUrl()` checked against 11 inputs (empty, `#`, whitespace-only, bare domain, `www.`, `http://`, uppercase `HTTPS://`, protocol-relative, a padded domain-with-path, a leading-slash path, and `javascript:`). Settings were round-tripped through `Settings::put()` during that test and restored, which also confirmed the cache-forever store invalidates on write, so an admin's edit shows immediately. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Support/Settings.php](app/Support/Settings.php) | New `socialUrl()`, `whatsappUrl()`, `whatsappDisplay()` |
| [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php) | Footer icons via `socialUrl()` + new YouTube and WhatsApp icons; WhatsApp contact card de-hardcoded; floating button reads the setting directly |
| [resources/views/layouts/partials/footer.blade.php](resources/views/layouts/partials/footer.blade.php) | Five links via `socialUrl()`; `rel="noopener"` added |

**Note for the admin:** Twitter, LinkedIn and Instagram are currently `#`, so those three icons show but go nowhere — that is the tab's documented behaviour for a blank value, not a bug. Fill them in to activate them. Facebook is stored as `facebook.com`; it now works, but entering full URLs (`https://facebook.com/yourpage`) is clearer and matches the field placeholders.

### 2026-08-29 — Contact form confirmation now echoes the sender's full submission back

The confirmation email sent to whoever fills in the homepage contact form showed only the message body — not the name, email or mobile they submitted. It now repeats **everything**, laid out like the admin notification: Name, Email (mailto link), Mobile (tel link) and the message in its own bordered block, followed by a line inviting them to reply if any detail is wrong.

`ContactUsConfirmationMail` took only `$senderName` and `$messageBody`, so the other two values never reached it — the constructor now also takes `$senderEmail` and `$senderMobile`, and `ContactController@submit` passes them. The Mobile row is wrapped in `@if(!empty($senderMobile))` so a blank value can't render a stray "Mobile:" label or an empty `tel:` link, even though the field is required on the form today.

Tested by submitting the real form through the HTTP kernel with `mail.default` swapped to `array` (renders for real, sends nothing): 302 to the thank-you page, and **both** emails now carry name, email, mobile and message — previously only the admin one did. Screenshotted the rendered confirmation: details block reads correctly and the message keeps its line breaks (`white-space: pre-line`). Also rendered the mailable directly with a blank mobile (row dropped, no empty `tel:`) and with `<script>alert(1)</script>` in the message (escaped by Blade, not raw in the body).

| File | Change |
|---|---|
| [app/Mail/ContactUsConfirmationMail.php](app/Mail/ContactUsConfirmationMail.php) | Constructor takes `$senderEmail` and `$senderMobile`; both passed to the view |
| [app/Http/Controllers/Frontend/ContactController.php](app/Http/Controllers/Frontend/ContactController.php) | Passes the two new values when sending the confirmation |
| [resources/views/emails/contact/confirmation.blade.php](resources/views/emails/contact/confirmation.blade.php) | "What you sent us" block — name, email, mobile, message — plus the reply-to-correct line |

### 2026-09-01 — Property ID on the landlord dashboard's Applications Received table

The Property column on `landlord/dashboard` showed only the property title, so a landlord working the applications queue couldn't tell two similarly-named listings apart without opening each one. It now shows the property's `property_identifier` (e.g. `ASR-290826-000027`) as a `badge badge-dark` + `fa-hashtag` on a second line under the linked title — the same cell convention `landlord/properties/index` already uses.

`property_identifier` was not in the paginated select, so it was added to the `applications` query's column list. No extra queries: `properties` is already joined for the title. Wrapped in `@if($row->property_identifier)` because the column is nullable on older rows — 4 properties currently have it null, and those rows render the title alone with no stray `<br/>`.

Tested: rendered the real dashboard through the HTTP kernel as the landlord with the most applications (17) — all 10 rows on page 1 carry a badge, and each identifier matches its row's property link target. Rendered the null branch via `Blade::render()` (title only, no `<br/>`, no badge). Screenshotted at 1440px against the vendored AdminLTE CSS — badge sits under the title, row heights and the other six columns unchanged; the table is already inside `.table-responsive`, so the extra line costs no horizontal space. `php -l` on the controller; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/LandlordDashboardController.php](app/Http/Controllers/Landlord/LandlordDashboardController.php) | `p.property_identifier` added to the Applications Received `paginate()` select |
| [resources/views/landlord/dashboard.blade.php](resources/views/landlord/dashboard.blade.php) | Property cell renders the identifier badge under the linked title, guarded on null |

### 2026-09-01 — Stripe now charges the tax the background-check button quotes

The pay button on `landlord/applications/{application}/background-check/index` reads "Pay $9.99 + GST(5%) + QST(9.975%) CAD to Proceed" with "total $11.54 CAD" under it, and the invoice bills $11.54 — but `createCheckout()` sent Stripe `BACKGROUND_CHECK_AMOUNT_CENTS` alone, so the landlord was actually charged **$9.99**. The tax was quoted and invoiced but never collected, in every province.

Stripe is now charged the tax-inclusive total, resolved from the PROPERTY's province through the same `CanadaTaxService` the button and the invoice already use.

Two implementation points worth knowing:

- **`amount_cents` on the payment row deliberately stays the PRE-TAX base.** The invoice page, the merged transactions list and both invoice emails all recompute tax *on top of* `amount_cents` — storing the tax-inclusive figure there would have taxed it a second time ($11.54 → $13.33 in Quebec). Instead the split is recorded in the Stripe metadata (`base_cents`, `tax_cents`, `charged_cents`, `tax_province`, `tax_breakdown`), so `amount_cents` and the Stripe amount don't look like they disagree when reconciling.
- **The tax is its own Checkout line item**, so the Stripe page itemises the charge the way the button does instead of showing one opaque total. Its amount is `charge − base`, **not** the sum of the two rounded tax figures, so the line items always add up to exactly what is charged. A province with no rate on record produces no second line.

The `$taxParts` label building moved out of the Blade into `CanadaTaxService::labelParts()`, so the button and the Stripe line item are worded from one place rather than two copies.

Tested against the **real Stripe API in test mode** (`sk_test_`), calling `createCheckout()` inside a `DB::beginTransaction()`/`rollBack()` and retrieving the created session back with its line items — Québec app 61: `999 + 155 = amount_total 1154` ($11.54, button says $11.54); Ontario 60: `999 + 130 = 1129`; Alberta 58: `999 + 50 = 1049`; Saskatchewan 36: `999 + 113 = 1112`. All four **MATCH** the button's stated total, with correct metadata. Every test session was expired afterwards and no Checkout Session is left open; payment rows before and after: **37 → 37**. Separately compared button total vs computed charge across **all 13 provinces** in `canada_tax_rates` — all OK, including the PST/RST/QST provinces. Re-rendered the background-check page (200, button unchanged: "Pay $9.99 + GST(5%) + QST(9.975%) CAD to Proceed", note "$11.54 CAD") to confirm the helper move didn't change the wording, and the invoice for paid payment 55 still totals **$11.54** — charge, button and invoice now agree. `php -l` on both PHP files; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Services/CanadaTaxService.php](app/Services/CanadaTaxService.php) | New `labelParts()` — the `HST(13%)` / `GST(5%) + QST(9.975%)` wording, shared by the button and the Stripe line item |
| [app/Http/Controllers/Landlord/BackgroundCheckPaymentController.php](app/Http/Controllers/Landlord/BackgroundCheckPaymentController.php) | `createCheckout()` computes the tax-inclusive charge, adds a tax line item, and records the split in the Stripe metadata; `amount_cents` still stores the base |
| [resources/views/landlord/background/index.blade.php](resources/views/landlord/background/index.blade.php) | Inline `$taxParts` construction replaced with `CanadaTaxService::labelParts($tax)` |

**Not changed — the income-verification flow has the same underlying bug, surfaced differently.** `Landlord\IncomeVerificationPaymentController::createCheckout()` also charges `IncomeVerificationPayment::feeCents()` with no tax, and its button on `landlord/financial_check/index` doesn't mention tax either — so the *button* matches. But its **invoice** (`invoice()`, line ~45) runs the same `CanadaTaxService::calculate()` and bills the tax-inclusive total, so the invoice overstates what was charged. The fix is the same three lines; it needs a go-ahead because it changes what landlords are charged for that service.

**Historic payments were charged the pre-tax amount.** Nothing here backfills them — every completed background-check payment collected $9.99 while its invoice showed the taxed total.

### 2026-09-01 — Admin Notifications page + navbar bell

The admin notification chat box could be closed and **stayed** closed (the closed state is remembered per user in localStorage), and its only way back was the small floating bell launcher in the corner. There was no durable place to read the queue. Added a full **Notifications page** for the admin panel plus a **navbar bell with a live count** that reaches it.

Scope was confirmed with the user: **admin only**, and **clicking a notification row now lands on the new page** rather than on the item it is about.

What was added:

- `GET /admin/notifications` (`admin.notifications.index`) inside the existing `role:admin` group, served by a new `Admin\NotificationController`. Filterable by source via `?type=prop|bgc|tkt`. The feed has no type column — the **notification key prefix** is what identifies the source, and it is already stable because dismissals key off it. An unknown `type` falls back to "all" rather than rendering an empty page.
- The page itself is a table matching the project's convention (`table-responsive` → `table table-striped table-hover align-middle`, Sl. No. first column), with tabs carrying per-source counts, an **Open** button to the item and a **Dismiss** button. Dismiss posts to the **existing** role-agnostic `notifications.dismiss` endpoint rather than a second implementation, removes the row in place, renumbers Sl. No., and reloads only when the last row goes so the empty state and tab counts come from the server instead of being hand-built in two places.
- A **bell in the navbar** (admin only), styled like the ticket dropdown already beside it: count badge, a 5-item preview, and "See All Notifications".

Three things worth knowing about the implementation:

- **`NotificationFeed` now memoizes per request.** The navbar bell and the chat box both need the same list on the same render; without the memo every admin page would run the whole feed twice. Measured: a second `for()` call costs **0 queries**. `forget()` exists because `NotificationController::dismiss()` recomputes the list inside the same request — a memoized list would still contain the row just dismissed. That call is now in `dismiss()`.
- **The chat box partial gained an optional `$rowUrl`.** When set, every row links there instead of to `n.url`. `layouts.admin` passes it **only for admins**, so landlord and tenant rows still link straight to their own item — their behaviour is untouched.
- **The chat box is suppressed on the notifications page itself.** It would show the same list twice, and being fixed bottom-right it sat over the Action column of the lower rows (confirmed in the first screenshot).

Tested through the real HTTP kernel as an authenticated admin, with the multi-source cases set up inside a `DB::beginTransaction()`/`rollBack()`: page 200 with 4 notifications across all three sources; each `?type=` tab returns only its own prefix (`prop`/`bgc`/`tkt`, no leakage) and `?type=nonsense` falls back to the full list; tab counts and the navbar bell count both match the feed (4). Dismissed a row through the shared endpoint — response `count` dropped 4 → 3, the dismissed key was **absent** from the returned items (proving the memo clear works; without it the row would still be there), the page re-rendered without it and the bell dropped to 3. Dismissed everything: the `<table>` is gone, the "all caught up" empty state renders, and the bell shows `badge-success 0` with "No notifications right now." in the dropdown. Authorization: **landlord → 403, tenant → 403** on the page, neither gets the navbar bell, and both keep `data-row-url` empty so their chat box rows still link to the item. Screenshotted at 1440px, and measured at **375px inside a fixed-width iframe** (headless Chrome clamps its window to ~482px, so a `--window-size=375` screenshot is a false reading — see the 2026-08-29 note): `bodyScrollWidth=360` vs `innerWidth=375`, **no page overflow**, with the 650px table scrolling inside its 309px `.table-responsive` and the 501px tab strip scrolling inside its 295px `.nav-tabs` (which already carries `overflow-x: auto`), so the Tickets tab stays reachable. `node --check` on both rendered script blocks, `php -l` on all changed PHP, `php artisan view:cache` compiles every Blade, and `storage/logs/laravel.log` recorded nothing from these runs.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/NotificationController.php](app/Http/Controllers/Admin/NotificationController.php) | New — renders the page, counts per source from the key prefix, `?type=` filter with a safe fallback |
| [resources/views/admin/notifications/index.blade.php](resources/views/admin/notifications/index.blade.php) | New — tabbed table with Open/Dismiss, empty state, in-place dismiss JS posting to the shared endpoint |
| [app/Services/NotificationFeed.php](app/Services/NotificationFeed.php) | Per-request memo keyed by user id, plus `forget()` |
| [app/Http/Controllers/NotificationController.php](app/Http/Controllers/NotificationController.php) | `dismiss()` clears the memo before recomputing |
| [resources/views/layouts/partials/navbar.blade.php](resources/views/layouts/partials/navbar.blade.php) | Admin-only bell: count badge, 5-item preview, "See All Notifications" |
| [resources/views/layouts/partials/notification_chatbox.blade.php](resources/views/layouts/partials/notification_chatbox.blade.php) | Optional `$rowUrl` prop (`data-row-url`) overriding where rows link |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Passes `rowUrl` for admins; suppresses the chat box on `admin.notifications.index` |

**Not added:** a sidebar entry — the ask was the top bar. `layouts/partials/sidebar.blade.php` is the one-line change if it is wanted there too.

### 2026-09-01 — Quick-add suggestion chips on the "Mark as Checked" note

The **Background Check Note** field in the `#markCheckedModal` dialog was a bare textarea, so an admin retyped the same few phrases on every check. Added six one-click suggestion chips under the field.

Behaviour, and why:

- A chip **appends** to the note rather than replacing it, so several can be combined and anything already typed survives — clicking "No adverse records found" after typing `background check done` gives `background check done. No adverse records found`. The join adds `. ` unless the text already ends in punctuation (`.!?,;:`), and trailing whitespace is trimmed first, so no double periods or gaps.
- Clicking an **already-added** chip removes that phrase again, tidying up the separator it left behind. That is what makes the green "added" state honest, and it gives an accidental click an obvious undo.
- The added state is derived from **the note's actual content**, never from click history: the admin can edit or delete the text by hand and the chips follow (an `input` handler re-syncs). The existing `hidden.bs.modal` reset also re-syncs — `form.reset()` clears the textarea but would have left the chips green.
- Chips are `type="button"`. Inside a `<form>` a bare `<button>` defaults to `type="submit"`, so without this every chip would have submitted the check.

The suggestions are a plain array in the Blade — fixed wording with no data behind it, so a controller round-trip would buy nothing. The wording is Canadian-rental specific (CanLII search, landlord–tenant board, KYC documents) to match what this dialog is actually recording.

Tested by driving the **real rendered page's own JS** in headless Chrome — 17 assertions, all passing: empty note + chip; a second chip appending with `. `; re-clicking a chip removing it while leaving the other marked; appending after typed text; no double period after `all clear.`; a trailing comma respected; trailing whitespace trimmed; typing a phrase by hand marking its chip and deleting it unmarking it; every chip `type=button`; `hidden.bs.modal` clearing both note and chip state; and the caret left at the end of the text so typing can continue. Both including pages render all six chips after the textarea (`admin/applications/{id}/background-check/index` and `admin/background-check/pending`, 200 each). Screenshotted the open modal at desktop width (chips wrap onto three rows, the added one green) and measured at **375px inside a fixed-width iframe** (headless Chrome clamps its window to ~482px — see the 2026-08-29 note): page overflow **no**, modal body 342/342 fits, chip strip 310/310 fits, 6 chips on 6 rows, **0 past the right edge**. `php artisan view:cache` compiles every Blade; nothing new in `storage/logs/laravel.log`.

| File | Change |
|---|---|
| [resources/views/admin/applications/partials/_mark_checked_modal.blade.php](resources/views/admin/applications/partials/_mark_checked_modal.blade.php) | Six `.note-suggestion` chips under the note textarea, driven by a `$noteSuggestions` array; pill styling + focus ring + `is-added` state in the partial's existing `@push('styles')`; append/remove/sync JS in its `@push('scripts')` |

Both pages that include this partial get the chips, since the markup and JS live in the partial itself. To change the wording, edit the `$noteSuggestions` array — nothing else keys off it.

### 2026-09-01 — Income verification: Stripe now charges the tax too

The other half of the tax bug found earlier the same day. `Landlord\IncomeVerificationPaymentController::createCheckout()` charged `IncomeVerificationPayment::feeCents()` with **no tax**, while `invoice()` in the same controller ran `CanadaTaxService::calculate()` and billed the tax-inclusive total — so the receipt claimed more than was collected. The pay button didn't mention tax at all, which is why this surfaced on the invoice rather than the button.

Fixed exactly like the background-check charge: the tax is resolved from the PROPERTY's province through the same `CanadaTaxService`, added to the Stripe charge as **its own line item** (`charge − base`, so the items always sum to what is charged), and the split is recorded in the Stripe metadata (`base_cents` / `tax_cents` / `charged_cents` / `tax_province` / `tax_breakdown`). `amount_cents` on the payment row stays the **pre-tax base**, because the invoice page, the merged transactions list and the invoice emails all recompute tax on top of it.

The button now spells the tax out too — "Pay $5.99 + GST(5%) + QST(9.975%) CAD to Proceed" with a "Tax shown for Quebec — total **$6.92 CAD**" note under it — matching the background-check page, via the shared `CanadaTaxService::labelParts()`.

**Two views carry this payment gate**, and both were updated so they can't drift: `bank-verification-report.blade.php` is the one actually served to landlords (`landlord.financial.index` → `Landlord\IncomeVerificationController` returns it from four places), and `financial_check/index.blade.php` is served to admins by `Admin\IncomeVerificationController`, where the gate is hidden behind `$isAdminView` and never renders — the admin pages were re-checked (200, no pay button, no undefined-variable error) since the new `@php` block reads `$application`.

Tested against the **real Stripe API in test mode**, calling `createCheckout()` inside a `DB::beginTransaction()`/`rollBack()` and retrieving each session back with its line items — Québec app 61: `599 + 93 = 692` ($6.92); Ontario 60: `599 + 78 = 677`; Alberta 58: `599 + 30 = 629`; Saskatchewan 59: `599 + 68 = 667`. All four **MATCH** the button's stated total, with correct metadata. Every test session was expired and none is left open; income-verification payment rows before and after: **6 → 6**. Swept button-total vs computed charge across all **13 provinces** in `canada_tax_rates` — all OK. Rendered the live landlord page for all four applications (200 each) and confirmed the button and the tax note read correctly per province; screenshotted the Québec gate. Cross-checked the invoice for the newest income-verification payment (Alberta, `amount_cents=599`): invoice Subtotal **$5.99**, Total **$6.29** — equal to what Stripe now charges. `php -l` on the controller; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/IncomeVerificationPaymentController.php](app/Http/Controllers/Landlord/IncomeVerificationPaymentController.php) | `createCheckout()` computes the tax-inclusive charge, adds a tax line item, records the split in the Stripe metadata; `amount_cents` still stores the base |
| [resources/views/landlord/financial_check/bank-verification-report.blade.php](resources/views/landlord/financial_check/bank-verification-report.blade.php) | `$tax` / `$taxParts` from the property's province; button spells out the tax, with the total note under it |
| [resources/views/landlord/financial_check/index.blade.php](resources/views/landlord/financial_check/index.blade.php) | Same button and note, so the admin-side copy of the gate can't drift from the landlord one |

With this, **both** paid flows charge what they quote. Still true and unchanged: historic payments of either type collected the pre-tax amount while their invoices showed the taxed total — nothing here backfills them.

### 2026-09-01 — Notification bell extended to landlord and tenant

The navbar bell added earlier the same day was admin-only. It now renders for **all three roles**, with the same count badge and 5-item preview dropdown.

Two things stay role-specific, following the decisions already made for the chat box rather than inventing new ones:

- **Where a row goes.** Admin rows open the notifications page; landlord and tenant rows open the item the notification is about (`$navNotification['url']`), which is what those roles already get from the floating panel.
- **What the footer does.** Admins get "See All Notifications" → the page. Landlord and tenant have no such page, so theirs is **"Show Notification Panel"**, which re-opens the floating chat box — the thing that gets lost when it is closed, and the original reason the bell exists at all. The chat box now exposes `window.__openNotifPanel` for this; it is looked up **at click time**, not at bind time, because the layout includes the chat box *after* the navbar. If the panel isn't on the page for any reason the handler reloads rather than leaving a dead link.

`openPanel()` also clears `is-collapsed`, so a panel that was collapsed *and then* closed comes back expanded instead of as a bare title bar.

Two layout problems found by measuring, both fixed:

- **The count badge sat flush against the next icon** — the ticket badge for admins, the KYC status icon (`.user-dropdown sup`, absolutely positioned at `left:-5px`) for landlord/tenant. Measured at exactly **0px apart**, which reads as a collision. `mr-2` on the bell's `<li>` gives 8px on both.
- **The dropdown ran off the left edge on a phone.** `.dropdown-menu-lg` is a fixed ~280px, right-aligned to its toggle — and on mobile the toggles sit near the *left* edge, so at 375px the panel measured `left=-175`, with the first ~175px of every row unreadable. A `<576px` rule in `custom-style.css` pins these panels below the header at full width (`left/right: .5rem`), overriding Popper's inline `position`/`transform` with `!important`. **This is a pre-existing bug that also affected the admin ticket dropdown**, which shares the classes; it is fixed for both. Desktop is untouched — re-measured at 1300px, still 280px right-aligned to the bell.

Tested through the real HTTP kernel for all three roles: bell renders on every dashboard (200), and the badge count equals the feed exactly (admin 0 with the green `badge-success` and the "No notifications right now." row; landlord 8 with 5 preview rows; tenant 1 with 1). Every previewed row's `href` checked per role — landlord and tenant rows all point at their own item pages, admin rows at the notifications page, none crossed over. The panel re-open was driven in a browser against the real page's own JS — **11 assertions, all passing**: the opener is exposed; closing with the header × hides the panel and shows the corner launcher; the navbar footer brings it back and hides the launcher again; a panel that was collapsed *then* closed re-opens **visible and expanded**; and the footer click does not navigate. Mobile re-measured at 375px after the CSS fix: page overflow **no**, navbar fits, badge visible, dropdown `left=8 right=352` **inside the viewport**. `NotificationFeed`'s per-request memo still holds with the bell now on every page — the feed's `notification_dismissals` query runs **once** per landlord page render. `php artisan view:cache` compiles every Blade; nothing in `storage/logs/laravel.log`.

| File | Change |
|---|---|
| [resources/views/layouts/partials/navbar.blade.php](resources/views/layouts/partials/navbar.blade.php) | Bell moved out of the admin-only block to all roles; row `href` and footer branch on `$navIsAdmin`; `mr-2` spacing; small handler wiring the footer to `__openNotifPanel` |
| [resources/views/layouts/partials/notification_chatbox.blade.php](resources/views/layouts/partials/notification_chatbox.blade.php) | `openPanel()` extracted (also un-collapses) and exposed as `window.__openNotifPanel` |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `<576px` rule pinning `.main-header .navbar-nav .dropdown-menu-lg` below the header at full width |

Landlord and tenant still have **no** notifications page — that stays admin-only, as chosen. Their full list is the floating panel, which the bell's footer now guarantees is always reachable.

### 2026-09-01 — Property ID on the tenant dashboard's "Applied Properties" card

The card listed only the property title. It now shows the property's `property_identifier` (e.g. `ASR-290826-000027`) as a `badge badge-dark` + `fa-hashtag` on a second line under the linked title — the same convention `tenant/properties/index` uses, and matching the change made to the landlord dashboard's Applications Received table earlier the same day.

`property_identifier` was not in the paginated select, so it was added to the `applied` query's column list. No extra queries: `properties` is already joined for the title. Wrapped in `@if($row->property_identifier)` because the column is nullable on older rows.

One layout detail came with it: the `<li>` was `d-flex justify-content-between align-items-center`, which vertically centres the status badge and applied date against what is now a **two-line** left column — so they drifted down and no longer lined up with the title. Changed to `align-items-start`, with `text-right` on the right-hand span.

Tested: rendered the real dashboard through the HTTP kernel for the three tenants with the most applications (23, 3, 2 — all 200). Every rendered row carries a badge, and each identifier was **compared against the database** for that property id (no mismatches). Checked pagination pages 1, 2 and 5 for the 23-application tenant — 5/5, 5/5 and 3/3 rows have their badge, so nothing depends on being on page one. Exercised the null branch via `Blade::render()` — title only, no stray `<br/>`, no badge (4 properties currently have a null identifier, though no application points at one today). Screenshotted at 1400px — the badge sits under the title and the status/date column stays level with it — and measured at **375px inside a fixed-width iframe**: page overflow **no**, ID badge inside the viewport, **0** row elements past the right edge. `php -l` on the controller; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantDashboardController.php](app/Http/Controllers/Tenant/TenantDashboardController.php) | `p.property_identifier` added to the Applied Properties `paginate()` select |
| [resources/views/tenant/dashboard.blade.php](resources/views/tenant/dashboard.blade.php) | Identifier badge under the linked title, guarded on null; row `align-items-center` → `align-items-start`, right span gets `text-right` |

### 2026-09-01 — Landlord dashboard "My Properties": linked title + ID badge

Same treatment for the landlord dashboard's My Properties card. Two changes:

- **The property title is now a link** to `landlord.properties.show` (it was a plain `<strong>`), with the `data-toggle="tooltip" … title="View Property"` convention the Applications Received table below it already uses.
- **The property ID moved from plain `(ASR-…)` muted text to the `badge badge-dark` + `fa-hashtag` badge** used everywhere else — the tenant property list, the landlord property list, and the two dashboard cards changed earlier the same day. The card was the last place still using the parenthesised style.

The query already selected `property_identifier` and `id`, so nothing changed in the controller. Same `align-items-center` → `align-items-start` fix as the tenant card, so the status badge stays level with the title rather than centring against a now two-line left column.

Tested: rendered the real dashboard for the three landlords with the most properties (18, 7, 3), **pages 1 and 2 of each** — every row renders as a link, and each shown identifier was compared against the database for that property id (no mismatches). The **null-identifier branch is covered by real data** here: landlord 1130 owns three properties with no identifier (2030, 2028, 2027) and they render linked but unbadged, correctly. Confirmed no `<small class="text-muted ml-2">(ASR-` remains on any render. Followed **9 of the new links as their owning landlord — all 200**. Screenshotted at 1400px, and measured at 375px in a fixed-width iframe: page overflow **no**, badge inside the viewport, **0** elements past the right edge. `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/landlord/dashboard.blade.php](resources/views/landlord/dashboard.blade.php) | My Properties row: title wrapped in a `landlord.properties.show` link; `(ASR-…)` small → hashtag badge on its own line, guarded on null; `align-items-center` → `align-items-start` |

### 2026-09-01 — Guest auth pages: a card taller than the viewport lost its top to the scroll gutter

`register/details` could not be scrolled to its own top or bottom. Measured at 1440×900: the card is **905px** tall in an **804px** viewport, but its top sat at **-50.5px** from the document top — above the scrollable area, unreachable — with a max scroll of only **51px** against 101px of overflow.

The cause is in `layouts/custom-guest.blade.php`, so it affected **every** page on that layout, not just this one. `.viewport-center-stage` is a column flex item with `flex: 1` (i.e. `flex-basis: 0`) **and** an explicit `min-height: 100vh`. That explicit min-height overrides the automatic minimum size a flex item normally gets from its content, so the stage stayed clamped at viewport height while its content was 985px — and `justify-content: center` then split the 181px of overflow evenly above and below. Overflow below is scrollable; overflow above is not.

Fixed by letting the stage grow with its content (`flex: 1 0 auto`, `justify-content: flex-start`) and moving the centring onto the wrapper as `margin: auto 0`. Auto margins absorb only **positive** free space — when the content overflows there is none, so they resolve to 0 and the card starts at the top edge instead of being pushed off it. Short pages are unaffected because the free space is positive there.

The same class of bug was latent on `.modal-overlay` (fixed, `display: flex`, `align-items: center`), so it got the same treatment — `align-items: flex-start` + `overflow-y: auto` on the overlay, `margin: auto` on `.modal-content`. It does not change anything today (the terms modal's body is capped at `55vh`, so it always fits) but a taller modal would have been clipped the same way.

Tested by rendering the real views and measuring in headless Chrome. `register/details` at 1440×900 after the fix: card top **40** (the container padding), bottom **945** inside a **985** scrollHeight, both reachable, no horizontal overflow. At a true **375px** width (measured inside a fixed-width iframe — headless Chrome clamps its own window to ~482px, see the 2026-08-29 note): `scrollWidth 360` vs `innerWidth 375`, no overflow, card top 24 and bottom 1412 inside a 1436 scrollHeight, both reachable. `login`, `register/email` and `secret-admin/login` re-measured — all three still **exactly** vertically centred (equal top/bottom gaps of 163 / 95 / 138px) and still don't scroll. The terms modal opened through the page's own JS at 900px and 520px viewport heights — centred both times (equal gaps), its top visible, and its body still scrolling internally. `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/layouts/custom-guest.blade.php](resources/views/layouts/custom-guest.blade.php) | `.viewport-center-stage`: `flex: 1` → `flex: 1 0 auto`, `justify-content: center` → `flex-start`. `.centered-card-wrapper`: `margin: auto 0`. `.modal-overlay`: `align-items: center` → `flex-start`, `overflow-y: auto`. `.modal-content`: `margin: auto` |

Unrelated, found while rendering the sibling views: **`auth/verify-otp.blade.php` references `route('register.otp.verify')`, which is not defined** in `routes/web.php` (the real names are `register.email.otp.verify` and `login.otp.verify`), so that view throws on render. Not touched here — it needs its own check of which flow the page belongs to.

### 2026-09-01 — ID Proof 1 / 2 on the wizard's step 3 also accept an image (JPG/PNG, max 1MB)

`tenant/application/step3` is where the nine profile documents are *first* uploaded, and it validated all nine as PDF-only at 2MB. The two ID proofs now also take a photo of the document — **JPG/PNG capped at 1MB** — matching the rule the property-apply form got on 2026-08-29. The other seven documents are unchanged: PDF only, 2MB.

This closes the mismatch flagged in that entry: a tenant could photograph a licence for a property application but had to produce a PDF for the very same document on their profile.

The rules are the same shape as the apply form's, and for the same reasons:

- The 1MB image cap is a **closure, not `max:1024`**, so a *PDF* ID proof keeps the same 2MB allowance as the rest of the form. The closure tests `UploadedFile::getMimeType()`, which sniffs the file's real content, so a `.txt` renamed `.jpg` is rejected by `mimes` before it gets there.
- Two message overrides, because the defaults mislead here: `.mimes` lists the extensions but not the two different size caps, and an image over **2MB** trips `max:2048` before the closure runs, so the default "must not be greater than 2048 kilobytes" would state the wrong limit for an image.

Unlike the apply form, the client-side check runs at **`change`** rather than at submit: the tenant is told immediately and the oversized file is cleared from the input, so it can never reach a submit at all. The reason for having one is the same — a server-side failure clears every file input on the page, and this page has nine. Two details make it safe: it is registered in the **capture** phase so it runs before the existing filename-preview handler, and clearing `input.value` leaves that handler with no file, so it correctly no-ops; and the original "PDF (max 2MB) or JPG/PNG (max 1MB)" hint is captured into `dataset.originalHtml` at load and restored on rejection, so a rejected pick doesn't leave the tile showing a filename that is no longer attached. A PDF is deliberately left alone (`file.type.startsWith('image/')` only) and falls through to the server's 2MB rule.

Storage needed no change — `buildPublicUploadName()` already keeps the uploaded file's real extension, so an image lands as `id_proof_<stamp>_<slug>_<rand>.png`.

Tested: `Validator` against 10 fixtures on both `id_proof_1` and an unchanged `pay_slip_1` — the boundary cases matter and both hold (**exactly 1048576 bytes passes, 1048577 fails**); a 2.32MB and a 6MB image give the corrected "too large" message rather than "2048 kilobytes"; a text file renamed `.jpg` is rejected; PDFs of 5KB and 1.5MB pass and a 2.44MB PDF fails; `pay_slip_1` still rejects every image. Drove `storeStep3()` end to end with `Mail::fake()` inside a rolled-back transaction — a PNG into slot 1 and a PDF into slot 2 both stored, with the PNG on disk as `.png` and the right `doc_name`; the oversized and fake images were rejected by `validateResolved()` before the controller ran. The probe's files were deleted and the tenant is unchanged (9 documents before and after, no leftovers in either `ID_PROOF` slot dir). Rendered the real page through `TenantApplicationController@step3` for a tenant with **9** documents and one with **0** — exactly the two ID proofs carry `accept=".pdf,.jpg,.jpeg,.png"` and `data-image-max-bytes`, the other seven are untouched, help text splits 2/7, and `required` still renders on all nine for the empty tenant. Drove the page's **own JS in a browser** — 13 assertions, all passing: the 1MB boundary kept, 1MB+1 cleared, the hint restored rather than left showing the filename, a 1.5MB PDF passed through, `id_proof_2` behaving identically, `pay_slip_1` untouched by the guard, and the SweetAlert raised. `node --check` on the page's inline block; screenshotted at 1440px; measured at a true **375px** in a fixed-width iframe — no page overflow, **0** elements past the right edge, the longer hint wrapping inside its tile. `php -l`; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Http/Requests/TenantDocumentsRequest.php](app/Http/Requests/TenantDocumentsRequest.php) | `id_proof_1` / `id_proof_2` validated `mimes:pdf,jpg,jpeg,png` + `max:2048` + a mime-sniffing 1MB image closure (`imageSizeRule()`); four custom messages via `messages()` |
| [resources/views/tenant/partials/documents-form.blade.php](resources/views/tenant/partials/documents-form.blade.php) | ID proof tiles: `accept=".pdf,.jpg,.jpeg,.png"`, `data-image-max-bytes="1048576"`, help text says both caps |
| [resources/views/tenant/application/step3.blade.php](resources/views/tenant/application/step3.blade.php) | Capture-phase `change` guard clearing an oversized image, restoring the tile's original hint and warning via SweetAlert; original hints captured at load |

`tenant.partials.documents-form` is included by step 3 **only** (verified), so nothing else picks up the change.

### 2026-09-01 — Documents tab on `tenant/application/show` names each document the way step 3 does

The Documents tab listed seven of its nine rows as **"Document 1" / "Document 2" / "Document 3"**, because it printed `doc_name`, which only the two ID proofs ever set (it holds the ID type the tenant picked). The credit report was worse: it is stored with a **null slot**, so it rendered as the literal **"Document "** with nothing after it. Every row now carries the same label as the upload tile the tenant filled in on step 3.

Rather than copy step 3's wording into the read-only page, the labels moved onto **`TenantDocument::labelFor($category, $slot)`** and *both* pages now render from it — this is the same drift trap the OREA/lease-form labels fell into, where two copies of the same wording were edited apart. `documents-form.blade.php` (step 3) previously held them as two inline `$paySlipLabels` / `$bankStatementLabels` arrays plus two hardcoded titles; it now calls the helper, and its rendered tile titles are **unchanged** (verified below). `labelFor()` returns **null** for a category/slot it doesn't know, which is what preserves the page's existing `doc_name` → `"Document {slot}"` fallback for any legacy or future row.

The ID proofs are the one place the two labels differ in kind: step 3 shows the tile title *and* a separate ID-type select. So the row shows **"ID Proof 1"** with the stored type ("PASSPORT") as a muted sub-line — this page is the only place that value is displayed, and dropping it to match the tile title exactly would have lost it. The sub-line is suppressed when `doc_name` already equals the label, so it can't render the same text twice.

Tested: `labelFor()` against 17 category/slot combinations — every configured pair, out-of-range slots (`PAY_SLIP` 4, `BANK_STATEMENT` 4), a null slot on a slotted category, `CREDIT_REPORT` with both a null and a `1` slot (both give "Credit Report", since older rows exist either way), an unknown category and a null category — the last four correctly return null. The `display_label` accessor checked through all three fallback levels. The **view's own branch** rendered via `Blade::render()` for six cases including an unknown category with and without a `doc_name`, and an ID proof whose `doc_name` equals its label (sub-line correctly suppressed). Rendered the real page through `TenantApplicationController@show` for a tenant with all 9 documents: all nine rows now named, **zero** `Document N` fallbacks left, and the previous output reproduced side by side for comparison (`PASSPORT`, `NATIONAL ID`, `Document 1..3`, **`Document `**, `Document 1..3`). Step 3 re-rendered and its nine tile titles compared **string for string against the pre-refactor render — identical**. Screenshotted the tab at 1440px. Measured at a true **375px** in a fixed-width iframe: no page overflow (`scrollWidth 360` vs `375`), the 650px table still scrolling inside its 300px `.table-responsive`; and the table measured **650px with both the old and the new labels — the longer wording costs zero width**, since `custom-style.css` already floors every `.table` at `min-width: 600px` under 768px. `php -l`; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [app/Models/TenantDocument.php](app/Models/TenantDocument.php) | New static `labelFor()` (the single source for the four categories' slot labels; null when unconfigured) and a `display_label` accessor with the `doc_name` → `"Document {slot}"` fallback |
| [resources/views/tenant/partials/documents-form.blade.php](resources/views/tenant/partials/documents-form.blade.php) | All four tile titles read `labelFor()`; the two inline label arrays removed |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | Documents tab's Document column uses `labelFor()`, with the ID type kept as a muted sub-line and the old fallback retained |

**Same bug, not fixed here:** `admin/tenant_applications/show.blade.php` (line ~294) renders these documents with the identical `doc_name` → `"Document {$d->slot ?? ''}"` logic, so an admin reviewing a tenant profile still sees "Document 1/2/3" and a blank-slotted "Document " for the credit report. It is now a one-line change using the same `labelFor()` helper — left out only because the ask was the tenant page.

### 2026-09-01 — Category column removed from the Documents tab on `tenant/application/show`

Follow-up to the label change above: with every row now named ("Latest Pay Stub", "Current Month's Bank Statement"), the Category column beside it ("Pay Slips (Latest 3)", "Bank Statements (Latest 3)") was restating the same thing, so it is gone. The table is now **Sl. No. | Document | Status | Last Updated | File**.

Both the `<th>` and the `<td>` are **commented out in place** rather than deleted, matching how the previous tile-grid markup was retained on this page. The `$catLabel` closure is deliberately left defined in the page-level `@php` block — the commented-out cell still references it, so removing it would make restoring the column a two-place edit. Rows are still grouped by category in the same order (the `@foreach($grouped ...)` loop is untouched); only the column that named the group is hidden. Nothing else needed changing: this table's empty state is a `<p>`, not a `colspan` row, so there was no span to adjust.

Tested: rendered the real page through `TenantApplicationController@show` for a tenant with 9 documents — **5 headers, 5 cells in every row, all 9 rows present and in the same order**, no "Category" text and no category label ("ID Proofs" / "Pay Slips") left anywhere in the tab, and no Blade comment leaked into the HTML (worth checking, since the commented-out `<td>` contains a `{{ }}` expression inside `{{-- --}}`). Screenshotted at 1440px, and measured at a true 375px in a fixed-width iframe: no page overflow, 5 header and 5 body cells, 9 rows, the table still scrolling inside its `.table-responsive`. `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | Documents tab: `<th>Category</th>` and its `<td>` commented out; `$catLabel` left defined for the commented markup |

### 2026-09-04 — Consolidated deploy SQL for the 26-08-26 → 29-08-26 migrations

Four migrations were created in that window; three already had their own `DB/deploy_*.sql`, **`chatbot_faqs` had none**. `DB/deploy_2026_08_26_to_2026_08_29.sql` now carries all four in migration order, so the window can be deployed with one file instead of three plus a gap.

| Migration | SQL |
|---|---|
| `2026_08_26_015919_create_chatbot_faqs_table` | `CREATE TABLE IF NOT EXISTS chatbot_faqs` — **was missing** |
| `2026_08_29_000000_add_agreement_files_to_tenant_applications_table` | 3 `ADD COLUMN`s (was `deploy_2026_08_29_agreement_files.sql`) |
| `2026_08_29_000001_rename_property_status_sold_out_to_rented_out` | widen enum → `UPDATE` → narrow enum (was `deploy_2026_08_29_rented_out.sql`) |
| `2026_08_29_000002_create_notification_dismissals_table` | `CREATE TABLE IF NOT EXISTS` (was `deploy_2026_08_29_notification_dismissals.sql`) |

Two things worth knowing:

- **`chatbot_faqs` ships empty and the chatbot answers nothing until it holds rows.** The content is loaded by `php artisan db:seed --class=ChatbotFaqSeeder`, or by the new `DB/seed_2026_08_26_chatbot_faqs.sql` (39 rows, exported from dev) where artisan isn't available. Both **TRUNCATE first**, so either will discard FAQs edited through the admin panel.
- **`keywords` is a Laravel `json()` column**, which on MariaDB is `LONGTEXT` + a `json_valid` CHECK — that is what the dev schema holds and what the file writes. On MySQL 5.7+/8 or MariaDB < 10.2 that line must become `` `keywords` JSON DEFAULT NULL ``; the file says so inline.

Tested by executing the file for real: created a scratch database, built a **pre-migration** copy of the two altered tables (`CREATE TABLE ... LIKE`, then dropped the three agreement columns; copied all 32 `properties` rows and rolled `rented-out` back to `sold-out` under the old enum), then ran the script statement by statement — **6 statements, 0 errors**. Compared the result against the live schema through `information_schema`: `chatbot_faqs`, `notification_dismissals`, `tenant_applications` and `properties` are **identical in columns (name, type, nullability, default, position) and in indexes**, and the three new columns land in their `AFTER` positions (39 → 40 → 41 → 42). Data outcome: 8 `sold-out` rows became `rented-out`, 0 left behind, row count preserved. Both `CREATE TABLE IF NOT EXISTS` statements re-run cleanly. The FAQ file inserted **39 rows, 0 invalid JSON, 0 rows differing from live**, with apostrophes (`driver's licence`) escaping correctly. The scratch database was dropped and the live database was never written to.

`tenant_applications` shows two `CONSTRAINT ... FOREIGN KEY` lines in live that the scratch copy lacks — that is `CREATE TABLE ... LIKE` not copying foreign keys, an artefact of building the pre-state, not a gap in the script.

| File | Change |
|---|---|
| [DB/deploy_2026_08_26_to_2026_08_29.sql](DB/deploy_2026_08_26_to_2026_08_29.sql) | New — all four migrations' SQL in order, with the run-order warning and a verification query block |
| [DB/seed_2026_08_26_chatbot_faqs.sql](DB/seed_2026_08_26_chatbot_faqs.sql) | New — the 39 FAQ rows, for SQL-only servers |

The three existing single-purpose `deploy_2026_08_29_*.sql` files are deliberately left in place: they are the record of what was deployed that day. Run the consolidated file **or** those three — not both.

### 2026-09-15 — Landlord mobile number on tenant step 1

`tenant/application/step1`'s **Landlord Information** section gained a required **Landlord Mobile No.** input, stored on a new `tenant_profiles.current_landlord_mobile` column (nullable `varchar(20)`, after `current_landlord_name`). It is **digits only, exactly 10** — deliberately *not* the `999-999-9999` hyphenated format registration uses, per the request.

- **Server:** `digits:10`, which rejects hyphens, spaces, `+1`, dots and letters as well as wrong lengths. It sits behind the same `exclude_unless:lives_in_rented_property,1` as the other landlord fields, so a "No" answer never validates it, and `storeStep1()` nulls it with the rest of `$landlordFields` so no stale number survives switching answers.
- **Client:** `type="tel" inputmode="numeric" minlength/maxlength="10" pattern="\d{10}"`. An `input` handler strips every non-digit and caps at 10, so a pasted `(416) 555-0134` becomes `4165550134`; an `invalid` handler replaces the browser's bare "match the requested format" with the same wording as the server messages. It carries `data-landlord-required`, so the existing rental-status toggle makes it required only while the section is shown.
- **Layout:** first row is Name `col-md-4` + Mobile `col-md-3` + address search `col-md-8` → `col-md-5`.
- **Display:** a "Mobile No." row under Name on `tenant/application/show` and on `admin/tenant-applications/{profile}` (a `tel:` link there).

**Not added to `TenantOnboarding`'s step-1 completeness check**, so profiles saved before this field existed stay complete. But a legacy profile with a landlord name is treated as renting by the view, so those tenants **must enter a mobile the next time they save step 1**.

Tested: migration run, column confirmed `varchar(20) NULL` directly after `current_landlord_name`. `Validator` against 12 inputs (null, empty, 9/10/11 digits, hyphenated, letters, `+`, `.`, space, and junk/null with "No") — 0 mismatches. `storeStep1()` driven end to end for tenant 1149 in a rolled-back transaction: valid number → 302 to step 2 and stored; hyphenated / 8 / 11 digits / letters / missing → rejected with the right message and no other field errors; "No" + junk mobile → saved with mobile and landlord name NULL; profile verified identical after rollback. Rendered step 1 (attributes, `required`, pre-fill of a saved number on a fresh load, `is-invalid` + `invalid-feedback` on a server error), the tenant show row and the admin show `tel:` row. The input's JS run in Node against 7 typed/pasted values plus both `invalid` messages. Measured in headless Chrome: at 1440px Name/Mobile/Search share one row; at a true 375px (iframe) they stack at 260px, `scrollWidth` 360 < 375, 0 section elements past the right edge. `php -l`, `php artisan view:cache`, nothing new in `laravel.log`.

| File | Change |
|---|---|
| [database/migrations/2026_09_15_000003_add_current_landlord_mobile_to_tenant_profiles_table.php](database/migrations/2026_09_15_000003_add_current_landlord_mobile_to_tenant_profiles_table.php) | New — nullable `current_landlord_mobile` varchar(20), `hasColumn`-guarded |
| [app/Models/TenantProfile.php](app/Models/TenantProfile.php) | Added to `$fillable` |
| [app/Http/Requests/TenantProfileRequest.php](app/Http/Requests/TenantProfileRequest.php) | `required|digits:10` behind `exclude_unless`; required + digits messages |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | Added to `$landlordFields` so a "No" answer clears it |
| [resources/views/tenant/partials/present-info-fields.blade.php](resources/views/tenant/partials/present-info-fields.blade.php) | Mobile input (search column 8 → 5); digits-only `input` handler and custom `invalid` message |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php), [admin/tenant_applications/show.blade.php](resources/views/admin/tenant_applications/show.blade.php) | "Mobile No." row |

Live deploy: `ALTER TABLE tenant_profiles ADD COLUMN current_landlord_mobile VARCHAR(20) NULL DEFAULT NULL AFTER current_landlord_name;` before uploading the PHP/Blade files.

### 2026-09-15 — Deploy SQL for the 15-09-26 migrations

`DB/deploy_2026_09_15.sql` carries all four migrations created that day, in order: permanent address (8 columns), rental status (3 columns + the three `current_landlord_*_id` columns made nullable), Screening (7 columns + the new `tenant_vehicles` table with a cascading FK to `users`), and `current_landlord_mobile`. Run it **before** uploading the PHP/Blade files, and run it **or** `php artisan migrate` — not both. It does not insert rows into `migrations`, matching the earlier deploy files.

Written for MariaDB (the server dump reports 11.8): `ADD COLUMN IF NOT EXISTS` / `CREATE TABLE IF NOT EXISTS` make it re-runnable. On MySQL 8 the `IF NOT EXISTS` on the ADD COLUMN lines must be removed.

Tested on a scratch database built from the live schema rolled back to the pre-migration state (today's 19 columns dropped, landlord location columns restored to NOT NULL, no `tenant_vehicles`, 17 profile rows copied): 6 statements, 0 errors; `tenant_profiles` (43 columns) and `tenant_vehicles` (8 columns) **identical to live** in name, type, nullability, default, position and collation, indexes identical, FK name/target/`CASCADE` rule identical; row count preserved and `permanent_address_different` = 0 on all 17 existing rows. A second run also gave 0 errors with the schema unchanged. The scratch database was dropped; live was only read. The cascade-on-delete behaviour itself was not exercised — the harness's dummy `users` insert failed on the required `password` column — so that rests on the FK definition matching live.

### 2026-09-16 — Registration address now fills the permanent address on tenant step 1

`register/details` labels its address search **"Enter Permanent Address"** (and no longer shows the "Complete Your Profile" heading). To match, `tenant/application/step1` now prefills that address into **Your Permanent Address**, not Your Current Address, and the two sections swapped roles:

- **Your Permanent Address** comes first and is **always shown and required**.
- Its last row is the checkbox **"I currently reside at a different address than the permanent address above"**. Unticked → the current-address inputs are hidden and the permanent address is **copied into the `living_*` columns** on save (a note under the checkbox says so). Ticked → **Your Current Address** shows its inputs, and they are required.
- **Living From Date** stays visible in the current-address section either way.

The column keeps its name, `permanent_address_different`: in both the old and new form it means "the two addresses differ", so existing rows keep their meaning and there is no migration. `living_*` is always populated, so `TenantOnboarding`'s completeness check and the profile views needed no change.

**Legacy-data guard.** Every profile saved before this held a real current address with the flag at 0 and no permanent address. With the new form those tenants would see the current-address inputs hidden and overwrite their real address on save. `step1()` now opens the checkbox ticked whenever a saved `living_*` address differs from the (prefilled) permanent one. This only changes what is shown; nothing is written until the tenant saves.

Tested: rendered step 1 for three real tenants. **1132** (current address = registration address) opens unticked with the permanent address prefilled and the current inputs hidden and not required. **1131** (registered Red Deer, living in Fort McMurray) opens **ticked**, with its saved current address intact and required; the database flag is unchanged. **1149** (flag already 1) keeps its saved permanent address, which is not overwritten by the registration address. The checkbox renders inside the permanent section, and the old wording is gone. Drove `storeStep1()` through `TenantProfileRequest` inside a rolled-back transaction:
- **Unticked**, with stale current-address text posted: saved, and `living_*` + `tenant_address` copied from permanent (postal code formatted `L1N 0J5`).
- **Ticked** with no current address: rejected ("The current House/Apt No. field is required.").
- **Ticked** with a valid address: the two addresses are stored separately.
- **Permanent address missing**: rejected.
- **Living From Date missing**: rejected.

The tenant was unchanged after rollback. 37/37 checks. Screenshotted at 1440px. `php -l` and `php artisan view:cache` both pass. The checkbox JS was changed but **not** exercised in a browser, because that run was stopped.

| File | Change |
|---|---|
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | "Complete Your Profile" `<h1>` removed; "Enter Permanent Address" label on the search input + `.field-label` style |
| [resources/views/tenant/partials/present-info-fields.blade.php](resources/views/tenant/partials/present-info-fields.blade.php) | Permanent section first, always required, with the checkbox + note at its bottom; current-address inputs wrapped in `#current-address-fields` (`data-current-required`); Living From Date in its own row; toggle JS now gates the current inputs |
| [app/Http/Requests/TenantProfileRequest.php](app/Http/Requests/TenantProfileRequest.php) | `permanent_*` always required; `tenant_address` / `living_*` behind `exclude_unless:permanent_address_different,1` (`living_from` still always required); "current …" attribute names |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `step1()` prefills `permanent_*` from the user record and ticks the box for differing legacy addresses (`currentAddressDiffers()`); `storeStep1()` copies permanent → current when unticked |

### 2026-09-16 — Step 1 addresses: side by side, "same as permanent" checkbox, current address always visible

Follow-up to the entry above, **replacing its checkbox and hide/show behaviour**:

- The checkbox now reads **"My current address is the same as my permanent address"** and still sits at the bottom of the Permanent Address section. It is **ticked by default**, so a new tenant only fills in one address.
- **Your Current Address is always visible.** While the box is ticked, its inputs (including the search box) are **read-only and mirror the permanent address live**. The hint under the search box changes to "Copied from your permanent address." Unticking makes them editable and required, and moves focus to the current-address search box. The copied values are left in place as a starting point. From then on, edits to the permanent address no longer overwrite them. Re-ticking copies the permanent address across again.
- The two sections sit **side by side at ≥1200px** (`col-xl-6 d-flex` + `w-100`, so both cards are the same height). Below that they stack. Field widths were changed for a half-width column: search 12 / house 4 + street 8 / country, province, city 4 each / postal 6. On the current side, Living From Date sits next to Postal Code.

The checkbox posts **`current_address_same`**, so its value is the opposite of the stored flag. `TenantProfileRequest::prepareForValidation()` derives `permanent_address_different` from it. The column, the validation rules and `storeStep1()` are unchanged. A form rendered before this change, which posts `permanent_address_different` directly, is still handled correctly. After a failed save, the view restores the tick from `old('current_address_same')`. Read-only inputs are skipped by the browser's required check, and on save the server copies the permanent address across anyway, so values in the read-only fields are never trusted.

`AddressFinder::selectSuggestion()` now fires a bubbling `address:filled` event on its input once a lookup has filled the fields. The lookup sets values in code, which fires no `input` events, so without this the mirror would not follow a Canada Post selection. Nothing else listens for this event.

Tested:

**Server-side** (rolled-back transaction, 24 checks):
- Tenant 1132 renders ticked, with its permanent address prefilled. Tenants 1131 (a legacy profile whose saved current address differs) and 1149 render unticked. The flag is not written.
- The form posts `current_address_same` twice (hidden `0` + checkbox) and never posts `permanent_address_different`. Both sections share one row in `col-xl-6` columns.
- Save cases:
  - `same=1`: stale current-address text is ignored and the permanent address is copied.
  - `same=0` with no current address: rejected.
  - `same=0` with a valid address: the two addresses are stored separately.
  - Missing permanent address or Living From Date: rejected.
  - Legacy post of `permanent_address_different=1`: still works.

**Browser** (headless Chrome, driving the page's own JS, 21 checks):
- **Ticked:** all 7 current inputs are read-only, match the permanent values, and don't block submit.
- **Mirroring:** typing in a permanent field is mirrored, and so is a simulated `address:filled`.
- **Untick / re-tick:** unticking makes the inputs editable and required, moves focus to the search box and restores the hint. Permanent edits then no longer overwrite the current address, and re-ticking copies it across again.
- **Layout:**
  - 1440px: side by side, both cards 533px tall, no overflow.
  - 1024px: stacked.
  - 375px (fixed-width iframe): stacked, `scrollWidth 360/375`, no address element past the right edge.

Screenshotted at 1440px. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/partials/present-info-fields.blade.php](resources/views/tenant/partials/present-info-fields.blade.php) | Two `col-xl-6` sections; `current_address_same` checkbox; current inputs always shown (`data-current-input`, permanent inputs carry `data-mirror`); mirror/read-only JS; `address:filled` dispatched from `AddressFinder` |
| [app/Http/Requests/TenantProfileRequest.php](app/Http/Requests/TenantProfileRequest.php) | `prepareForValidation()` maps `current_address_same` → `permanent_address_different` |

### 2026-09-16 — The "same as permanent" tick is stored in its own column

Before this change, the step 1 checkbox was only saved indirectly, as its inverse in `permanent_address_different`. For profiles that had never answered it, the page also had to *guess* the tick from comparing the two addresses. A new column, `tenant_profiles.current_address_same` (nullable `tinyint(1)`, after `permanent_address_different`), now holds the tick exactly as the tenant left it:

- `storeStep1()` writes it on every save, alongside the inverse flag. The two are always written together; `permanent_address_different` is kept for existing data.
- `step1()` shows the saved value as-is. Only when it is **NULL** (never answered) does it fall back to the old rule: unticked if the saved current address differs from the permanent one, ticked otherwise, and ticked for a new profile.
- Backfill: the one profile that had already said "different" (`permanent_address_different = 1`) is set to **0**. The 16 profiles with flag 0 stay **NULL**, because 0 was only the column default and never a tenant's choice.

Tested: migration run; column confirmed `tinyint(1) NULL` directly after `permanent_address_different`, with the backfill as above.

Save and render (rolled-back transaction, 31 real checks):
- Saving ticked stores `1` and the page re-opens ticked. Saving unticked stores `0` and the page re-opens unticked.
- A saved value wins over the address comparison in both directions: 1131, whose addresses differ, saved as `1` opens ticked; 1132, whose addresses match, saved as `0` opens unticked.
- A tenant with no profile opens ticked.
- 1132's column is back to NULL after the rollback.

`DB/deploy_2026_09_16.sql` was run twice on a scratch copy of the live table: both runs gave 0 errors, the column order is identical to live, and the backfill result matches the local database. The scratch database was then dropped. `php -l` passes and `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [database/migrations/2026_09_16_000000_add_current_address_same_to_tenant_profiles_table.php](database/migrations/2026_09_16_000000_add_current_address_same_to_tenant_profiles_table.php) | New — nullable `current_address_same` + backfill of explicit "different" answers |
| [app/Models/TenantProfile.php](app/Models/TenantProfile.php) | `current_address_same` in `$fillable`, cast `boolean` |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `storeStep1()` saves it; `step1()` uses it, falling back to the address comparison only when NULL |
| [resources/views/tenant/partials/present-info-fields.blade.php](resources/views/tenant/partials/present-info-fields.blade.php) | Tick reads `$profile->current_address_same` (after `old()`) |
| [DB/deploy_2026_09_16.sql](DB/deploy_2026_09_16.sql) | New — the ALTER + backfill for the live server; run after `deploy_2026_09_15.sql` and before uploading the PHP/Blade files |

### 2026-09-16 — Fixed: a failed `register/details` submit landed on a bare CAPTCHA image

Reported as "details entry is not saving". The save itself works; what broke was **every failed attempt**. `storeDetails()` used `$request->validate()`, and on failure that redirects with `back()`, i.e. to the URL the session remembers as the previous page. Laravel remembers **every** non-AJAX GET, and the CAPTCHA `<img src="/captcha.svg">` on this page is exactly such a GET, loading *after* the page itself. So the remembered URL was `/captcha.svg`. Any validation error — a mistyped CAPTCHA, a missing city — sent the tenant to a page showing nothing but a new CAPTCHA picture, with their typed details gone. Reproduced through the HTTP kernel: a wrong CAPTCHA → `302 /captcha.svg`.

The easiest way to trigger it was the CAPTCHA. The code is always upper case (`CaptchaController::generateCode()`, whose comment already promised "case-insensitive later"), but it was compared **case-sensitively**, so typing `abc12` for `ABC12` failed.

Fixes, all in the details step:
- **Explicit redirect.** Validation runs through `Validator::make()` and on failure redirects to `route('register.details.form')` with errors and input. The avatar-upload failure branch no longer uses `back()` either.
- **Case-insensitive CAPTCHA** (`strtoupper` on both sides, still trimmed), with a clearer message: "The CAPTCHA text does not match. Please try again with the new image."
- **The page shows flash errors.** It never rendered `session('error')` (the avatar failure message was invisible), and on a long form a field error can be off-screen, so it now shows the same `alert-danger` as `register/email`, plus a "Please correct the highlighted fields" summary whenever there are errors.

`/captcha.svg` itself is unchanged — it still becomes the remembered previous URL. Only this page uses the CAPTCHA, and this page no longer relies on `back()`. Any new form that shows this image must redirect explicitly too.

Tested through the real HTTP kernel with a real session (page load → CAPTCHA load → POST), `Mail::fake()`, each case in a rolled-back transaction:
- **CAPTCHA typed exactly, in lower case, or padded with spaces:** accepted → `302 tenant/application/step1`, user created.
- **Wrong CAPTCHA, and wrong CAPTCHA + missing city:** `302 register/details`, no user created. The re-shown form is 200 with the typed first name kept, the summary alert, and the CAPTCHA/city messages.

No probe user survived the rollback. The real page was also driven in headless Chrome: fields filled, terms accepted through the modal, browser validation passes, no script cancels the submit, every required field is in the payload, the button switches to "Processing", and there is no error alert on a clean load. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php) | `storeDetails()`: `Validator::make()` + explicit redirect to the form; case-insensitive CAPTCHA; avatar failure redirects to the form; imported `Validator` |
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | `session('error')` alert + error summary above the form |

### 2026-09-16 — Fixed: a correctly typed CAPTCHA on `register/details` was rejected at random

The real cause of "details entry is not saving", found in a live browser after the fix above. The profile-picture preview was `<img id="avatarPreview" src="#">`, and `#` resolves to the page's own URL. So **on every load the browser also requested `/register/details` as an image**, a second full Laravel request running at the same moment as `/captcha.svg`.

Both requests share one database session, and each saves the whole session when it finishes. Measured timings were `captcha.svg 0→988ms` and `/register/details 12→1056ms`. When the page request finished last, it saved the copy it had read *before* the new CAPTCHA code existed. The session then held the previous code while the screen showed the new one, so the tenant's correct answer was rejected. When the CAPTCHA request finished last, it worked, which is why the failure looked random. The JS also set `preview.src = '#'` when a chosen picture was cleared, which triggered the same request again.

Fix: the preview `<img>` has no `src` until a file is chosen. On clear, the JS calls `removeAttribute('src')` instead of setting `'#'`, and it now revokes the previous `blob:` URL. The `alt` was also made descriptive.

Tested against the **live XAMPP site** in real headless Chrome, driven over the DevTools protocol, reading the letters out of each CAPTCHA SVG the browser received and comparing them with the session row:
- **Before the fix:** every load requested the page as an image. The shown and stored codes differed (e.g. shown `28HGU`, session `4AUY7`) and the correct answer was rejected.
- **After the fix:** **9/9** submits had shown = stored codes and no CAPTCHA error — 8 typed as shown, 1 in lower case. Each submit left City blank on purpose, so validation always failed and no user was created. There were **0** requests for the page as an image.
- **Picture preview:** choosing a picture shows a `blob:` preview; clearing it hides the preview and removes `src`, still with no extra request.

Probe sessions were deleted from `sessions` afterwards, and no user was created. `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | Avatar preview `<img>` without `src="#"`; clear branch removes `src` and revokes the old blob URL |

**Same markup, not changed:** `resources/views/auth/register.blade.php:222` still has `src="#"`, but no route renders that view (`/register` redirects to `register/email`). Any `src="#"` / `src=""` on a Laravel page has the same effect: an extra request that competes for the session.

### 2026-09-16 — Landlord email on tenant step 1

**Landlord Information** on `tenant/application/step1` gained a required **Landlord Email** input, stored on a new `tenant_profiles.current_landlord_email` column (nullable `varchar(191)`, after `current_landlord_mobile`). It follows the landlord mobile field's pattern exactly:
- It sits behind `exclude_unless:lives_in_rented_property,1`, so a "No" answer never validates it.
- It is in `storeStep1()`'s `$landlordFields`, so answering "No" clears it.
- It carries `data-landlord-required`, so the existing Yes/No toggle adds and removes `required`.

**Validation**
- **Server:** `required|string|max:191|email:rfc,filter|regex:/\.[A-Za-z]{2,}$/`.
  - `rfc` alone accepts `a@b`, `jane@localhost` and `jane@example.c`. Adding `filter` rejects dotless domains and non-ASCII addresses. The regex requires a TLD of 2+ letters.
  - `prepareForValidation()` trims and lower-cases the value, so it is stored as `jane.doe@example.com` whatever the tenant typed.
  - Custom messages cover required, invalid and too long.
- **Browser:** `type="email"`, `maxlength="191"`, and `pattern="[^@\s]+@[^@\s]+\.[A-Za-z]{2,}"`, which matches the server rule. An `invalid` handler shows the same wording as the server messages, typing clears it, and blur trims spaces.

**Layout:** Name (4) + Mobile (3) + Email (5) share the first row. The landlord address search moved to its own full-width row.

**Display:** an "Email" row under "Mobile No." on `tenant/application/show`, and as a `mailto:` link on `admin/tenant-applications/{profile}`.

As with the mobile number, this is **not** part of `TenantOnboarding`'s completeness check. A renting tenant saved before this change must add the email the next time they save step 1.

**Tested**
- **Migration:** run; column confirmed `varchar(191) NULL` directly after `current_landlord_mobile`.
- **Save** (driven end to end through `TenantProfileRequest` + `storeStep1()` in a rolled-back transaction, 18 inputs):
  - Accepted: a plain address, `+` with mixed case, a padded address, and a multi-level domain.
  - Rejected: empty, null, `jane`, `jane@`, `@example.com`, `jane@example`, `jane@localhost`, `jane@example.c`, an address containing a space, a double `@`, a trailing dot, non-ASCII, a numeric TLD, and 192+ characters. Each got the right message and no other field error.
  - `  Jane.Doe@Example.COM ` was stored as `jane.doe@example.com`.
  - "No" + junk email: saved, with the email NULL.
- **Form render:**
  - The input renders with the right attributes: required while renting, and pre-filled with a saved value.
  - It sits in the row after Name and Mobile, with the search at `col-12`.
  - A server error shows `is-invalid` and the message.
- **Detail pages:** the tenant page shows the Email row. The admin page returns 200 through the HTTP kernel, with the `mailto:` link.
- **Browser** (headless Chrome, the page's own JS, 23 checks):
  - The field is required on Yes and not required on No, where junk doesn't block the submit.
  - The browser accepts and rejects the same values as the server, with the custom messages; typing clears them and blur trims.
  - 1440px: Name, Mobile and Email share one row and the search sits full width below.
  - 375px: no overflow (`scrollWidth 360/375`).
- **Deploy SQL:** `DB/deploy_2026_09_16.sql` (now both 16-09 columns) was run twice on a scratch copy of the table: 0 errors, and the columns are identical to live in name, type, nullability and order. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_09_16_000001_add_current_landlord_email_to_tenant_profiles_table.php](database/migrations/2026_09_16_000001_add_current_landlord_email_to_tenant_profiles_table.php) | New — nullable `current_landlord_email` varchar(191), `hasColumn`-guarded |
| [app/Models/TenantProfile.php](app/Models/TenantProfile.php) | Added to `$fillable` |
| [app/Http/Requests/TenantProfileRequest.php](app/Http/Requests/TenantProfileRequest.php) | Rule + messages; trim/lower-case in `prepareForValidation()` |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | Added to `$landlordFields` so "No" clears it |
| [resources/views/tenant/partials/present-info-fields.blade.php](resources/views/tenant/partials/present-info-fields.blade.php) | Email input (search column → `col-12`); invalid-message / trim JS |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php), [admin/tenant_applications/show.blade.php](resources/views/admin/tenant_applications/show.blade.php) | "Email" row (`mailto:` on admin) |
| [DB/deploy_2026_09_16.sql](DB/deploy_2026_09_16.sql) | Step 2: `ADD COLUMN IF NOT EXISTS current_landlord_email` |

### 2026-09-16 — Step 3 submit emails the current landlord for a tenant reference

When a tenant submits `tenant/application/step3`, `storeStep3()` now emails the **landlord email from step 1** (Landlord Information) with a request for a tenant reference. The email has **BCC to the AssuredRent sender address** (`config('mail.from.address')`, currently `contactus@assuredrent.com`), and its **Reply-To is that same address**, so the landlord's reply comes straight to AssuredRent.

**Email** (`LandlordTenantFeedbackRequestMail`, HTML + plain text, on `emails.layouts.base`):
- **Greeting and subject:** addressed to the landlord by name. The subject is "Tenant reference request for {tenant}".
- **Tenant details:** name, tenant ID, **contact number** (a `tel:` link), email, rental address (the step 1 current address) and "living there since".
- **Questions**, based on the reference checklist the user supplied: rent to them again (Yes/No), pays rent on time (Yes/No), cleanliness (Excellent/Good/Fair/Poor), didn't damage the property (Yes/No), plus optional comments. They live in `LandlordTenantFeedbackRequestMail::QUESTIONS`.
- **Closing:** asks the landlord to just hit Reply, with a line for landlords who don't recognise the tenant.

**When it is sent** (`sendLandlordFeedbackRequest()`):
- **Only when needed:** only if `lives_in_rented_property` is set and a landlord email exists. A "No" answer or a legacy profile without an email sends nothing.
- **Once per landlord address.** Two new columns, `tenant_profiles.landlord_feedback_requested_at` / `landlord_feedback_requested_to`, record when the request went out and to which address. Re-submitting step 3 doesn't email the same landlord again; the comparison ignores case. Changing the landlord email in step 1 triggers a new request. Step 3 can be submitted more than once, and without this the landlord's inbox would get a copy each time.
- **Never to the tenant's own address:** if the landlord email is the tenant's own address, the email is skipped and a warning is logged.
- **Failures never block submission.** The email goes to an outside address, so a send failure is caught and logged (profile id + error only, no email addresses), and the tenant's submission still succeeds. The "requested" columns are written only after a successful send, so the next submit retries. The existing tenant/admin emails in `storeStep3()` are still unguarded, as before.
- **Recipient name:** the landlord is addressed through the array form, `Mail::to([['email' => …, 'name' => …]])`. In this Laravel version `Mail::to($address, $name)` silently **drops the name**, which the tests caught.

**Tested** with `storeStep3()` driven end to end for tenant 1136, inside a rolled-back transaction, with `Mail::fake()` (`.env` points at the real Hostinger SMTP, so nothing real was sent). 35 checks:
- **First submit:**
  - Redirects to `tenant/application/show`.
  - Exactly one landlord email, To `landlord.one@example.com` with the name "Jhon Doe", BCC and Reply-To `contactus@assuredrent.com`, and AssuredRent not in To.
  - The HTML has every tenant detail, the `tel:` link, the rental address, the since-date and all four questions, with no unrendered Blade. The plain-text version has the details and the numbered questions.
  - The existing tenant and admin emails are still sent, and the requested-at/to columns are stored.
- **Re-submit:** no second landlord email (and the same address in different case counts as the same landlord). A changed landlord email gets a new one.
- **Skipped:** not renting, renting with no email, and landlord email = tenant's email.
- **Failure:** the real mailer, pointed at an unreachable `127.0.0.1:1`, doesn't throw, doesn't mark the request as sent, and logs the error without any email address (confirmed in `laravel.log`).
- **Rendering and deploy:** the rendered email was screenshotted. `DB/deploy_2026_09_16.sql` (now three steps) was run twice on a scratch copy of the table: 0 errors, and the columns are identical to live, including defaults. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_09_16_000002_add_landlord_feedback_request_to_tenant_profiles_table.php](database/migrations/2026_09_16_000002_add_landlord_feedback_request_to_tenant_profiles_table.php) | New — `landlord_feedback_requested_at` (timestamp) + `landlord_feedback_requested_to` (varchar 191), both nullable |
| [app/Mail/LandlordTenantFeedbackRequestMail.php](app/Mail/LandlordTenantFeedbackRequestMail.php) | New mailable — tenant details, `QUESTIONS`, Reply-To AssuredRent |
| [resources/views/emails/landlords/tenant_feedback_request.blade.php](resources/views/emails/landlords/tenant_feedback_request.blade.php), [tenant_feedback_request_plain.blade.php](resources/views/emails/landlords/tenant_feedback_request_plain.blade.php) | New — HTML and plain-text bodies |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `storeStep3()` calls the new private `sendLandlordFeedbackRequest()` (BCC, once-per-address, failure-safe); imported the mailable, `User`, `Log` |
| [app/Models/TenantProfile.php](app/Models/TenantProfile.php) | `landlord_feedback_requested_at` cast to `datetime` |
| [DB/deploy_2026_09_16.sql](DB/deploy_2026_09_16.sql) | Step 3: the two new columns |

**Not built:** landlords answer by replying to the email, so the replies land in the `contactus@` inbox and are not recorded in the app. Capturing them in the app (a signed link to a short form) would be a separate feature.

### 2026-09-16 — Tenant profile page shows everything collected at registration and in step 1

`tenant/application/show` only showed the current address, the landlord and the references/documents. Everything added since — the registration details and the new step 1 fields — was collected but never shown back to the tenant. The page now has five tabs: **Basic Details** (new, opens first) · Present Info · **Screening** (new) · Reference Check · Documents.

- **Basic Details** — what the tenant entered at `register/details`:
  - The profile picture, or a placeholder. `show()` passes an `$avatarUrl` only when the file is still on disk, so there is never a broken image.
  - Tenant ID, first/middle/last name, email, mobile, and "Registered On" in local time via `User::created_at_display`.
  - The registration address (address, house, street, postal code, country, province, city).
  - Its Edit button goes to `profile.edit`, since the wizard doesn't edit these fields.
- **Present Info**, rebuilt:
  - **Your Permanent Address** beside **Your Current Address**. The current-address block has a "Same as Permanent Address" row, plus a badge when that is true.
  - **Rental Status**: "Currently Living in a Rented Property" uses `rentedPropertyAnswer()`, so a legacy profile holding landlord details reads Yes. On "No" it also shows "Living in Canada For" (the `CANADA_RESIDENCY_DURATIONS` label) and the remark.
  - **Landlord Information** is shown only when renting, and gained a **Reference Request** row: "Sent {date} to {address}", or "Not sent yet" (the step 3 landlord email).
- **Screening**: every `SCREENING_QUESTIONS` answer, read through `screeningAnswer()` and the question's own option labels (— when unanswered), plus the disclosure text. The vehicles table (Sl. No. / Make / Model / Year / License Plate) is shown when the tenant has vehicles; otherwise it reads "No vehicle." or "No vehicles listed.".

Controller: `show()` now also passes `$user`, `$vehicles` (`tenantVehicles`) and `$avatarUrl`.

**Tested** through the real HTTP kernel as tenants, with test data set inside a rolled-back transaction (61 checks):
- **Fully filled, renting profile:**
  - 200; 5 tabs and 5 uniquely-id'd panes, with Basic Details active; every tab link resolves; balanced `<div>`s and no PHP error text.
  - Every Basic Details value matches the user row (including a blank middle name shown as —).
  - Present Info: permanent/current addresses, "Same as Permanent Address: No", "Rented: Yes", landlord name/mobile/email, and "Reference Request: Sent 16 Sep 2026 to jane@example.com".
  - Screening: every answer, including "Not Applicable" and "Yes", the disclosure text, and a 2-row vehicles table.
- **Not renting, same address, no vehicle, avatar file missing:** the "same" badge shows, Rented: No, "Less than 3 years" + remark are shown, Landlord Information and Reference Request are hidden, "No vehicle." is shown, and Basic Details shows the placeholder with no `<img>`.
- **Legacy profile (1136):** the rental answer reads Yes from the landlord details, "Not sent yet", unanswered Screening shows —, and the avatar renders only when the file exists.
- **Tenant with no profile (1148):** 200, Basic Details filled, and the other tabs show their empty messages.
- **Landlord:** gets 403.

**Browser** (headless Chrome, the page's own jQuery/Bootstrap, 13 checks):
- Each of the five tabs shows only its own pane (the checks wait for the fade transition).
- 1440px: the address blocks and the Screening questions/vehicles sit side by side, with no page overflow.
- 375px (fixed-width iframe): no page overflow on the three new or rebuilt tabs, no element past the edge outside a `.table-responsive`, and the tab strip scrolls.

Screenshotted both new/rebuilt tabs. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `show()` passes `$user`, `$vehicles`, `$avatarUrl` |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | New Basic Details and Screening tabs; Present Info adds permanent address, same-as, rental status/residency, landlord email and reference-request status; landlord block only when renting |

**Pre-existing, not changed:** the navbar avatar (`layouts/partials/navbar`) still renders `<img>` for a user whose avatar file is missing, which shows a broken image there. The same `is_file()` guard would fix it.

### 2026-09-16 — Edit buttons sit at the right end of the profile card headers

On `tenant/application/show` the card-header Edit buttons were pulled towards the middle. The headers are `d-flex justify-content-between`, but AdminLTE's `.card-header::after` clearfix (`content: ""; display: block`) becomes a **third flex item**, so the space was split three ways. Measured at 1440px: the Basic Details button ended **464px** short of the header's right edge. The other four headers share the markup; their Edit buttons only render while the profile isn't Approved, so they were off-centre in exactly the same way.

Two global phone rules in `public/admin/css/custom-style.css` also broke these headers below 768px:
- `.card-header.d-flex` is set to a centred column (added for the banners/settings pages).
- `.d-flex.align-items-center` is set to a column with `align-items: flex-start !important` (the file-upload section).

Together they put the button under the title and top-aligned it against a taller button.

The fix is in the view's own `@push('styles')`, so no other page changes:
- `.card-header.d-flex::after { display: none }`. A clearfix does nothing in a flex container.
- `.tab-pane > .card > .card-header.d-flex { flex-direction: row; align-items: center !important; … }`. It is more specific than both global rules, so the title and button stay on one row, vertically centred, at every width. They fit even at 375px.

Tested on a Pending tenant, so all 5 Edit buttons render, by measuring every header in headless Chrome at 375 / 768 / 1024 / 1440px. Each button ends exactly at the header's padding (8 / 12 / 16 / 16px), shares the title's row and vertical centre, and there is no page overflow at any width. Before the fix it ended 464px short at 1440px, and at 375px it sat under the title on the left. Screenshotted at 1440px; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | Two scoped CSS rules in the page's `<style>` block |

**Worth knowing:** any other page whose card header is `d-flex justify-content-between` with a trailing button is affected by the same `::after` item. The same one-line rule in `custom-style.css` (`.card-header.d-flex::after { display: none }`) would fix it everywhere, but that changes pages that haven't been checked.

### 2026-09-16 — One tenant profile, shown the same way to tenant, admin and landlord

**Supersedes the "Basic Details" tab from earlier the same day.** The tenant, admin and landlord views of a tenant profile now render the same details from two shared partials:

- **`partials/tenant-profile/personal-info`**
  - Personal Details: photo, Tenant ID, first/middle/last name, email (`mailto:`), mobile (`tel:`), registered on.
  - Permanent Address.
  - Current Address, with "Same as Permanent Address" and a badge when it is.
  - Rental Status, with "Living in Canada For" and the remark when not renting.
  - Current Landlord, when renting: name, mobile, email and address, plus the step 3 **Reference Request** row when `$showReferenceRequest` is set.
  - The **registration address is no longer shown**: it only seeds the permanent address, which is shown.
  - An optional `$personalEditUrl` puts an Edit link beside "Personal Details".
- **`partials/tenant-profile/screening`**: every `SCREENING_QUESTIONS` answer, the disclosure text, and the vehicles table.

Where they are used:

| Page | Tabs now | Notes |
|---|---|---|
| `tenant/application/show` | **Personal Info** (first, active) · Screening · Reference Check · Documents | The Basic Details tab is gone. Its details, minus the registration address, are in Personal Info. The header Edit still goes to step 1; the "Personal Details" Edit link goes to `profile.edit`. Reference Request shown. |
| `admin/tenant-applications/{profile}` | **Personal Info** · **Screening** (new) · References · Documents | Replaces the old "Applicant & Present Info" markup, which had no permanent address, rental status or screening. Reference Request shown. Approve/Reject unchanged. |
| `landlord/applications/{application}` | Application Info · **Tenant Profile** (new) · Communication · (Agreement) · Prerequisites | Personal Info + Screening for the applicant, reachable as `?tab=tenant-profile`. **Reference Request is hidden** from landlords: it's AssuredRent's own verification step. Access is `show()`'s existing owner check, so only the landlord of that property can open it. |

**`User::avatar_url` now returns null when the file is missing** (it already returned null when there was no avatar), so no page that uses it renders a broken image. It is in `$appends`, so this adds one `is_file()` per serialised user. `TenantApplicationController::show()` no longer needs its own file check. `TenantProfileApprovalController::show()` now passes `$vehicles`.

On phones, `custom-style.css` turns every `.d-flex.align-items-center` into a column; the partial keeps the photo and name side by side with a scoped `.tenant-profile-identity` rule, pushed once.

**Tested** through the real HTTP kernel with `Mail::fake()`, inside a rolled-back transaction, with tenant 1137's profile fully filled (67 checks):
- **The same facts in all three views:** Tenant ID, names, email, mobile, registered on, same-as-permanent "No", rented "Yes", the permanent/current/landlord blocks, a Screening answer, the disclosure and the vehicle. None of them shows the registration address, and none has PHP error output.
- **Tenant:** tabs are exactly Personal Info / Screening / Reference Check / Documents; Basic Details is gone; Personal Info is active; the Reference Request is shown; the personal Edit link goes to `/profile`.
- **Admin:** 200; tabs are Personal Info / Screening / References / Documents; the Reference Request is shown; no Edit link; Approve/Reject are intact.
- **Landlord:** the owning landlord (1139) gets 200, with the Tenant Profile tab and pane active through `?tab=`, exactly one active pane, and **no** Reference Request row. The default tab is still Application Info. **Another landlord gets 403**, with no tenant email in the response.
- **`avatar_url`:** a missing file gives null, an existing file gives the URL, and no avatar gives null. The tenant page shows the placeholder with no `<img>`.
- **Tenant without a profile:** 200; personal details are shown with the empty-state messages.
- **Mail:** nothing was sent (the landlord view's "application viewed" email only fires after commit, and the test rolled back).

**Browser** (headless Chrome, 21 checks):
- **1440px:** Personal Details | Permanent and Current | Rental sit side by side on all three pages, with no overflow.
- **375px (fixed-width iframe):** photo and name share a row, nothing sits past the edge outside a scroller, and there is no page overflow on all three pages.

Screenshotted the landlord tab. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/partials/tenant-profile/personal-info.blade.php](resources/views/partials/tenant-profile/personal-info.blade.php) | New shared partial |
| [resources/views/partials/tenant-profile/screening.blade.php](resources/views/partials/tenant-profile/screening.blade.php) | New shared partial |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | Basic Details tab removed; Personal Info and Screening tabs use the partials |
| [resources/views/admin/tenant_applications/show.blade.php](resources/views/admin/tenant_applications/show.blade.php) | Profile tab → Personal Info (partial); new Screening tab |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | New Tenant Profile tab |
| [app/Models/User.php](app/Models/User.php) | `avatar_url` null when the file is missing |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `show()` drops its avatar check |
| [app/Http/Controllers/Admin/TenantProfileApprovalController.php](app/Http/Controllers/Admin/TenantProfileApprovalController.php) | `show()` passes `$vehicles` |

**Deliberately not changed — `landlord/tenants`, `/tenants/{tenant}` and `/tenants/{tenant}/application`.** These routes let **any** landlord list **every** active tenant and open their profile, with no link to any application. They are not in the sidebar, and `/application` is already broken (`RelationNotFoundException`, see 2026-08-17). Putting the full profile there would expose every tenant's addresses, screening answers and landlord contacts to every landlord. They should be removed, or restricted to tenants who applied to the landlord's properties, before they show more than they do now.

### 2026-09-22 — "Helpful → Sample Forms" page (landlord + admin)

Page available in **both the landlord and admin panels** — `landlord/sample-forms` and `admin/sample-forms`. Each is reached from a **Helpful** treeview in that role's sidebar: after Billing & Payments for landlords, before Acknowledgement Details for admins. Both routes use the same `Landlord\SampleFormController` and view. The controller passes a `$routePrefix` (`admin`/`landlord`, from the current route name), so the View/Download links and the Back button stay inside the panel the page was opened from. It lists ten sample forms in a table (Sl. No. | Form | Action), each row with a **View** (eye, opens inline in a new tab) and a **Download** button.

The PDFs live in `storage/app/public/SAMPLE_FORMS` and are **served through the controller** (`landlord.sample-forms.view` / `.download`, `/{form}` = a whitelisted key), not by a hard-coded URL. So the links follow whatever host and sub-folder the app runs on, and they don't depend on `storage:link`. `SampleFormController::FORMS` maps key → [display name, file name]. A missing file shows "Not available yet", and its routes return 404. An unknown key also returns 404 and never reaches the filesystem. `NOTICE_OF_VACATE.pdf` is in the folder but not in the list.

Tested through the HTTP kernel:
- Run as a landlord **and as an admin**: each index returns 200 with 10 View and 10 Download links, all pointing at that role's own routes, with Back going to that role's dashboard.
- All 10 View links return 200 `application/pdf` `inline`, with byte sizes matching the files on disk. Download returns an `attachment`.
- An unknown key and a `../` path both return 404.
- Cross-role access returns 403: a tenant opening either page or any file, a landlord opening the admin page, and an admin opening the landlord page. Each dashboard's sidebar carries its own Helpful entry.
- The sidebar `<ul>`/`<li>` are balanced.

`php -l`; `php artisan view:cache`.

**Deploy:** upload `storage/app/public/SAMPLE_FORMS/*.pdf` to the same path on the server.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/SampleFormController.php](app/Http/Controllers/Landlord/SampleFormController.php) | New — form list, `index()`, `view()`, `download()` |
| [resources/views/landlord/sample_forms/index.blade.php](resources/views/landlord/sample_forms/index.blade.php) | New — the table |
| [routes/web.php](routes/web.php) | Three `landlord.sample-forms.*` GET routes in the `role:landlord` group, and the same three as `admin.sample-forms.*` in the `role:admin` group |
| [resources/views/layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | "Helpful → Sample Forms" treeview in both the landlord and the admin sidebar |

### 2026-09-25 — Credit Score on tenant step 3 (score / admin-set maximum, company, report)

`tenant/application/step3`'s **Latest Credit Report** card is now a **Credit Score** card. It has three parts:

- **My Credit Score:** a number input with the admin-set maximum beside it, e.g. `[ 712 ] / 900`. The maximum is also posted in a hidden `credit_score_max` input.
- **Credit Score Checked With:** a dropdown of the companies the admin has set up.
- **Credit Report:** the existing upload. It was merged into this card rather than duplicated, and is still stored as the `CREDIT_REPORT` document.

The score and company are required on every step 3 submit. They are saved against the tenant profile on three new `tenant_profiles` columns: `credit_score` and `credit_score_max` (unsigned smallint) and `credit_score_provider` (varchar 191).

**Admin:** a new **admin/settings → Credit Score** tab.
- **Maximum Credit Score** (`CREDIT_SCORE_MAX`, default 900).
- **Credit Score Companies** (`CREDIT_SCORE_PROVIDERS`, one per line; default Equifax / TransUnion).
- Saving trims each line and drops blank lines and duplicates (case-insensitive).
- Both helpers live on `App\Support\Settings` (`creditScoreMax()`, `creditScoreProviders()`), so the form, the validation and the display all read the same values.

Things worth knowing:
- **The stored maximum comes from the setting, not the hidden input.** The hidden field is display-only; a tampered value is ignored. Each profile keeps the maximum it was saved with, so if the admin later changes 900 → 850, old scores still read "/ 900".
- **A company the admin later removes stays valid for tenants who already chose it.** `TenantProfile::creditScoreProviderOptions()` adds the saved value back to that tenant's options, so re-saving step 3 doesn't force a new answer. New tenants can't pick it.
- **Not added to `TenantOnboarding`'s step 3 completeness check.** Existing complete/approved profiles stay complete. They must enter a score the next time they submit step 3.
- The settings page never displayed validation errors, so a rejected save looked like nothing happened (the failing field is often on another tab). It now shows an error list above the tabs. The two new fields have readable attribute names; the other fields' messages still read like "The c r e d i t … field".
- **Display:** a "Credit Score" block (`712 / 900`, Checked With) under Personal Details in the shared `partials/tenant-profile/personal-info`. It appears on the tenant, admin and landlord views of the profile.

**Tested** through the real HTTP kernel, with every write inside a rolled-back transaction and `Mail::fake()` (34 checks):
- **Step 3 render:** the card, label, "/ 900", the hidden max and the providers all render, inside `#step3Form`, with exactly one `credit_report` input (not `required` when a report is on file).
- **Admin changes:** changing the settings to 850 / "Equifax, Borrowell" changes the page to match.
- **Validation:** empty, 851 (over 850), −1, 720.5, a removed company and an unknown company are each rejected with the right message.
- **Save:** 850 and 0 are accepted. A tampered hidden max (99999) was ignored and 850 was stored.
- **Re-save after the company is removed:** after removing the tenant's saved company, the page pre-fills the score and keeps that company selected, and re-saving accepts it.
- **Display:** tenant show, admin tenant-application show and the landlord's Tenant Profile tab all show `712 / 850` + the company. A tenant with no profile renders step 3 with an empty score.

The settings save was driven through `SettingsController@update`:
- Missing fields are rejected with readable names.
- Max 0 is rejected.
- A messy list (`"  Equifax \r\n\r\ntransunion\r\nTransUnion\r\n Borrowell"`) is stored as `Equifax\ntransunion\nBorrowell`.

**Screenshots/layout:** at 1440px, score and company sit on the left with the report upload on the right. At 375px (measured in a fixed-width iframe): no overflow (`scrollWidth 360/375`), 0 elements past the edge, inputs full width, upload stacked below.

**Deploy SQL:** `DB/deploy_2026_09_25.sql` was run twice on a scratch copy of the table. Both runs gave 0 errors, and the resulting columns are identical to live. The scratch database was dropped.

`php -l` passes on all changed PHP; `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [database/migrations/2026_09_25_000000_add_credit_score_to_tenant_profiles_table.php](database/migrations/2026_09_25_000000_add_credit_score_to_tenant_profiles_table.php) | New — the three nullable columns after `screening_disclosure`, `hasColumn`-guarded |
| [app/Support/Settings.php](app/Support/Settings.php) | `creditScoreMax()`, `creditScoreProviders()` |
| [app/Models/TenantProfile.php](app/Models/TenantProfile.php) | Columns in `$fillable` + integer casts; `creditScoreProviderOptions()` |
| [app/Http/Requests/TenantDocumentsRequest.php](app/Http/Requests/TenantDocumentsRequest.php) | `credit_score` (`required\|integer\|min:0\|max:<setting>`), `credit_score_provider` (`Rule::in`), messages |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `step3()` passes `$profile`, `$creditScoreMax`, `$creditProviders`; `storeStep3()` saves the three columns (max from the setting) |
| [resources/views/tenant/partials/documents-form.blade.php](resources/views/tenant/partials/documents-form.blade.php) | Credit Report card → Credit Score card (score input-group, hidden max, company select, existing upload) |
| [app/Http/Controllers/Admin/SettingsController.php](app/Http/Controllers/Admin/SettingsController.php) | Two settings in `edit()` / `update()` (validation, attribute names, line normalisation) |
| [resources/views/admin/settings/edit.blade.php](resources/views/admin/settings/edit.blade.php) | "Credit Score" tab; validation-error list above the tabs |
| [resources/views/partials/tenant-profile/personal-info.blade.php](resources/views/partials/tenant-profile/personal-info.blade.php) | Credit Score block under Personal Details |
| [DB/deploy_2026_09_25.sql](DB/deploy_2026_09_25.sql) | New — the ALTER for the live server; run before uploading the PHP/Blade files |

### 2026-09-25 — Credit Score is its own wizard step 4, with a gauge

**Supersedes the placement in the entry above.** The Credit Score card now has its own step instead of sitting inside step 3. The progress bar reads Present Info → References → Documents → **Credit Score** ("Step N of 4").
- **Step 3** saves the documents and goes to step 4. The button is now "Save & Next", and step 3 no longer changes the profile status or sends mail.
- **Step 4** (`tenant.app.step4` / `.store`, `TenantCreditScoreRequest`) holds the score, the company and the **credit report upload** (moved here from step 3). Its "Create Profile" button does what step 3's used to do: confirmation dialog → status Pending → tenant/admin emails → landlord reference request.
- The report is required on step 4 **only until one is on file**, checked server-side as well (before, step 3 relied on HTML `required` alone).
- `storeStep3()`'s upload closure became the private `saveTenantDocument()`, so both steps store uploads the same way.

**Gauge** (`partials/credit-score-gauge`): an inline-SVG semicircle with five coloured bands, a needle, and the band name + range under the score ("Very Good · 725–759"). No library.
- **Bands:** Equifax Canada's ranges on 300–900 (Poor < 560, Fair < 660, Good < 725, Very Good < 760, Excellent). `TenantProfile::creditScoreBands($max)` scales them to the admin maximum and starts the gauge at a third of it.
- **Arc layout:** each band takes an equal fifth of the arc, like a printed credit gauge, with the needle placed proportionally inside its band. The true-scale version made "Poor" 43% of the arc. PHP (`$fraction`) and JS (`gaugeFraction`) use the same mapping, so a server render and a live update agree.
- **Where it shows:**
  - Step 4, where it follows the score input live (typing a value outside 0–max hides the needle).
  - The new **Credit Score tab** after Documents on `tenant/application/show` (Edit → step 4) and on `admin/tenant-applications/{profile}`.
  - A Credit Score card under Screening in the landlord's Tenant Profile tab.
  - All three use `partials/tenant-profile/credit-score` (gauge + score, company, report link). The block that was briefly in Personal Info has been removed.
- **Accessibility:** it has `role="img"` with an `aria-label` ("Credit score 742 out of 900, Very Good"), updated live.

Other changes that came with it:
- **Onboarding:** `TenantOnboarding` counts 4 steps. Step 3 is ID proofs + pay stubs + bank statements; step 4 is credit report + score + company. The (currently unused) onboarding banner reads the total from it.
- **Middleware:** `EnsureTenantOnboardingComplete` allows the step 4 routes.
- **Script versioning:** `tenant-wizard.js` is now loaded with `?v=<filemtime>`. Its step 3 guard used to require `credit_report`, and a cached old copy would keep step 3's button disabled forever now that the input is gone.

**Tested** through the HTTP kernel, with everything in a rolled-back transaction, `Mail::fake()`, and the probe's uploaded file deleted (31 checks):
- **Step 3:** has no credit fields, shows "Save & Next" and "Step 3 of 4", and has the versioned script. Its POST redirects to step 4 and changes no status and sends no mail.
- **Step 4 render:** shows "/ 900", the hidden max and the providers. The report input isn't required when a report is on file, and is required when there isn't one.
- **Step 4 validation:** empty, 901, an unknown company and a PNG report are rejected; a missing report is rejected when none is on file.
- **Step 4 submit** (742 / TransUnion + a real PDF, hidden max tampered to 5000):
  - Stored `742 / 900`, status Pending, and one CREDIT_REPORT row pointing at the new file.
  - Both submission mails sent once.
  - Onboarding reports 4/4.
- **Display:**
  - The tenant show has the tab, the values and an Edit link to step 4.
  - The admin show has the tab.
  - The landlord card renders.
  - An admin opening step 4 is blocked.

**Gauge in the browser:**
- Rendered at 10 scores (null, 300, 520, 640, 700, 742, 800, 900, 120, and 742 on an 850 scale) and screenshotted.
- Step 4's live update checked in headless Chrome for 742 / 300 / 900 / 950 / empty / 640. Needle, band, label and aria all update, 950 and empty hide the needle, and 742 lands at the same angle as the server render.
- At a true 375px the gauge is 240px wide with no page overflow.

**Open, not fixed:** step 4 measured `scrollWidth 1278` in a 1024px-wide frame, i.e. horizontal overflow at tablet-landscape width. The cause wasn't confirmed; the 4-step progress bar (fixed `min-width:140px` labels + 60px connectors, beside the 250px sidebar) is the likely suspect. 1440px and 375px are fine.

| File | Change |
|---|---|
| [app/Http/Requests/TenantCreditScoreRequest.php](app/Http/Requests/TenantCreditScoreRequest.php) | New — score / company / report rules and messages |
| [app/Http/Requests/TenantDocumentsRequest.php](app/Http/Requests/TenantDocumentsRequest.php) | Credit score and credit report rules removed |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `step4()`, `storeStep4()` (submits the profile), `saveTenantDocument()`; `storeStep3()` saves documents and redirects to step 4 |
| [routes/web.php](routes/web.php) | `tenant.app.step4` GET/POST |
| [resources/views/tenant/application/step4.blade.php](resources/views/tenant/application/step4.blade.php) | New — gauge + score/company + report upload, confirm-then-submit |
| [resources/views/tenant/application/step3.blade.php](resources/views/tenant/application/step3.blade.php), [tenant/partials/documents-form.blade.php](resources/views/tenant/partials/documents-form.blade.php) | Credit card removed; "Save & Next"; confirmation dialog moved to step 4 |
| [resources/views/tenant/partials/wizard-progress.blade.php](resources/views/tenant/partials/wizard-progress.blade.php) | Fourth step; step count derived from the list |
| [resources/views/partials/credit-score-gauge.blade.php](resources/views/partials/credit-score-gauge.blade.php) | New — the SVG gauge + live-update script |
| [resources/views/partials/tenant-profile/credit-score.blade.php](resources/views/partials/tenant-profile/credit-score.blade.php) | New — gauge + score / company / report |
| [resources/views/partials/tenant-profile/personal-info.blade.php](resources/views/partials/tenant-profile/personal-info.blade.php) | Credit score block removed |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php), [admin/tenant_applications/show.blade.php](resources/views/admin/tenant_applications/show.blade.php), [landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Credit Score tab (tenant, admin) / card (landlord) |
| [app/Models/TenantProfile.php](app/Models/TenantProfile.php) | `creditScoreBands()` |
| [app/Services/TenantOnboarding.php](app/Services/TenantOnboarding.php), [tenant/partials/onboarding-banner.blade.php](resources/views/tenant/partials/onboarding-banner.blade.php) | 4 steps |
| [app/Http/Middleware/EnsureTenantOnboardingComplete.php](app/Http/Middleware/EnsureTenantOnboardingComplete.php) | Step 4 routes allowed |
| [public/js/tenant-wizard.js](public/js/tenant-wizard.js), [layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Step 3 guard no longer requires `credit_report`; script loaded with `?v=<filemtime>` |

### 2026-09-25 — "Submit application?" dialog moved from step 3 to step 4

After step 4 was added, step 3's "Save & Next" still opened a **"Submit application? / You won't be able to edit these documents after submission."** dialog. It came from an old script block in `step3.blade.php` that had been "disabled" with an **HTML** comment (`<!-- @push('scripts') … @endpush -->`). Blade ignores HTML comments, so the `@push` always ran and the script was live the whole time. It was hidden only because step 3's own "Create Profile?" handler (capture phase + `stopImmediatePropagation`) intercepted the submit first. Removing that handler for step 4 exposed it. The block is now a Blade comment `{{-- … --}}`, so it no longer reaches the page.

The dialog now appears on **step 4's** submit, in the same style: "Submit application?" / "You won't be able to edit your documents or credit score after submission." / Review again · Yes, submit.

Tested in headless Chrome against the rendered pages:
- **Step 3:** a submit event is not prevented and no SweetAlert opens. "Submit application" no longer appears anywhere in the step 3 HTML.
- **Step 4:** Submit opens the dialog with that title, text and buttons. "Yes, submit" submits the form and the button changes to "Submitting...".

`php artisan view:cache` compiles.

**Trap to know:** `<!-- @push … -->` / `<!-- @php … -->` etc. in any Blade view is still executed. Use `{{-- --}}` to disable Blade code.

| File | Change |
|---|---|
| [resources/views/tenant/application/step3.blade.php](resources/views/tenant/application/step3.blade.php) | Legacy `<!-- @push … @endpush -->` → `{{-- … --}}` |
| [resources/views/tenant/application/step4.blade.php](resources/views/tenant/application/step4.blade.php) | Confirmation dialog wording/buttons as above |

### 2026-09-26 — Landlord dashboard: Applications Received split into Pending / Approved tabs, with a per-property applicants page

The dashboard's **Applications Received** card now has two tabs, **Pending** and **Approved**, each paginated separately (`pending_page` / `approved_page`, 10 per page) and showing its own count. The columns are now **Property | Application No. | Application Status | Applicants**:
- The application number links to the application.
- **Applicants** is the number of tenants who applied for that property, across all statuses. Clicking its arrow opens the new **`landlord/properties/{property}/applicants`** page (`landlord.properties.applicants`).
- The search box keeps its tab via a hidden `app_tab` input, updated when the landlord switches tabs.

**The applicants page** (`PropertyApplicationReviewController@applicants`, 15 per page) lists every applicant for the property, with these columns:
- **Tenant:** name, tenant ID and a KYC badge — *KYC Verified*, *KYC Under Review* or *KYC Not Verified*, taken from the tenant's latest `tenant_kyc_verifications` row.
- **Background Check:** status plus action.
- **Income Verification:** status plus action.
- **Credit Score:** `score / max` with its band from `TenantProfile::creditScoreBands()`, or — when there is no score.
- **View Tenant Profile:** opens `landlord/applications/{id}?tab=tenant-profile`.

The page is owner-only: another landlord or a tenant gets 403.

**Why the actions moved rather than disappeared:** the dashboard rows used to hold the only **Request Tenant Income Verification** button in the app. Dropping those buttons would have made income verification unreachable. The screening and income buttons now sit in their status cells on the applicants page. Their acknowledgement logic and the two `required-documents-modal` instances moved there unchanged, and so did the modal JS, now folded into one `wireAckModal()` helper. The actions redirect with `back()`, so they return to the applicants page. The old `landlord/properties/{property}/applications` page (ratings/complaints) is untouched.

Tested through the HTTP kernel:
- **Landlord 1139:** the tab counts match the DB (7 pending, 1 approved), the Applicants count matches the DB on all 8 rows, search by application number returns 1 row, and `?app_tab=approved` opens the Approved tab and sets the hidden input.
- **Landlord 1142:** all 17 properties' applicant pages return 200 with the right number of rows, showing every background and income state.
- **Rolled-back transaction:** extra applicants, credit scores and KYC states were inserted, and the page showed *742/900 Very Good*, *540/900 Poor*, a missing score and all three KYC badges.
- **Access and build:** another landlord and a tenant each get 403, `php artisan view:cache` compiles, and both pages were screenshotted at 1440px.
- **Not verified:** the 375px layout. The iframe measurement couldn't read the `file://` frame. Both tables sit in `.table-responsive`.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/LandlordDashboardController.php](app/Http/Controllers/Landlord/LandlordDashboardController.php) | Single `$applications` query → `$pendingApplications` / `$approvedApplications` with per-property counts; acknowledgement logic removed (moved) |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | New `applicants()` + `acknowledgedAppIds()` helper |
| [resources/views/landlord/dashboard.blade.php](resources/views/landlord/dashboard.blade.php) | Tabbed Applications Received; modals and their JS removed |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | New page |
| [routes/web.php](routes/web.php) | `landlord.properties.applicants` |

### 2026-09-26 — Tooltip hover flicker fixed (site-wide)

Hovering the eye button on `landlord/properties/{id}/applicants` made its tooltip flicker. Measured in headless Chrome, there were two causes:

1. **The first frame is unpositioned.** Bootstrap 4.3's tooltip is appended to `<body>`, where it sits at its static position (the bottom of the page) for one frame before Popper moves it. On a page no taller than the viewport, that frame adds a scrollbar (document 804 → 867) and the layout narrows by 15px. The trigger slides out from under the mouse, the tooltip hides, the scrollbar goes away, and the loop repeats.
2. **The positioned tooltip can cover its trigger.** A long title wraps to 3 lines (63px). The positioned tooltip then covers the button, so the mouse is over the tooltip rather than the button, which fires mouseleave.

**Fix:**
- A global `.tooltip { top: 0; left: 0; pointer-events: none; }` in `custom-style.css`. Bootstrap 5 ships the same defaults.
- The eye button's title was shortened to "View Tenant Profile".

The CSS applies to every `layouts.admin` page. Any tooltip there could flicker the same way on a short page.

**Tested:** every tooltip trigger on the applicants page, at 1440px and 1024px:
- Document height and width are unchanged at the first frame and after positioning.
- The eye tooltip no longer overlaps its button.
- A long tooltip that still overlaps no longer takes the mouse: the element under the trigger's centre is the trigger itself.

Separately, the applicants table dropped `table-hover`, and a scoped style cancels the global row lift/highlight. Only the buttons react to hover.

### 2026-09-26 — Admin notification when a tenant's KYC is ready for review

When Didit approves a tenant's identity check, the Didit webhook sets the tenant's `tenant_kyc_verifications` row to `pending_review`. The admin must then approve or reject it on `admin/kyc-reviews`. Until now nothing told the admin: the admin notification feed only covered pending properties, pending background checks and open landlord tickets.

`NotificationFeed::admin()` now has a fourth source, **"KYC ready for review"**. It reads "<tenant> (<tenant ID>) passed identity verification — approve or reject" and links to `admin.kyc_reviews.show`.
- **Open-queue source:** like the other admin sources, the notification disappears by itself once the admin approves or rejects the KYC. There is no 30-day window.
- **One row per tenant:** only the tenant's latest KYC attempt is used, so a tenant who re-verifies never appears twice.
- **Deleted tenants:** soft-deleted tenants are excluded.
- **Key:** the notification key is `kyc:<id>`. The Notifications page (`admin/notifications`) has a new **KYC Reviews** tab (`?type=kyc`).

**Tested** inside a rolled-back transaction:
- KYC #18 (status `pending`) was not in the feed. Posting `{"status":"Approved"}` to the real `api/kyc/webhook` returned 200 and set it to `pending_review`.
- It then appeared in the admin feed with the right text and link, in the navbar bell on `admin/dashboard`, and on `admin/notifications?type=kyc`. That tab showed no other types, and the link returned 200.
- It did not appear in the tenant's own feed.
- After `POST admin/kyc-reviews/18/approve` (302, status `approved`), it was gone from the admin feed.
- After rollback, #18 was back to `pending`.

`php -l` passes and `php artisan view:cache` compiles.

| File | Change |
|---|---|
| [app/Services/NotificationFeed.php](app/Services/NotificationFeed.php) | `$pendingKyc` source in `admin()` |
| [app/Http/Controllers/Admin/NotificationController.php](app/Http/Controllers/Admin/NotificationController.php) | `kyc` count bucket |
| [resources/views/admin/notifications/index.blade.php](resources/views/admin/notifications/index.blade.php) | "KYC Reviews" tab |

### 2026-09-26 — Dashboard Applications Received grouped by property; Application No. moved to the applicants page

This follows the tabbed dashboard entry above. A property with several applications in the same status used to take one dashboard row per application. It is now **one row per property per tab**:
- Columns: **Property | Application Status | Applicants**. The status cell has the badge plus "N application(s)" in that tab; the arrow shows every applicant for the property, any status.
- The **Application No.** column moved to `landlord/properties/{property}/applicants`. There it links to the application, with the application's status badge underneath, because that page lists every status.
- Tab badges and the header Total still count **applications** (`$pendingCount` / `$approvedCount`), because the paginators now count properties.
- Search by application number now shows the property row that contains the matching application.

**Implementation note:** the grouped query is wrapped in `DB::query()->fromSub(...)` before `paginate()`. Paginating a `GROUP BY` on an aliased table directly makes Laravel build a broken count query (`select \`tenant_applications\` as \`ta.*\``, error `SQLSTATE 42S22`). The dashboard returned 500 until this was changed.

**Tested** as landlord 1142:
- Tab badges show 15 / 4 applications, matching the DB. There are 14 / 4 distinct properties.
- Property 2055 shows once, as "2 applications" with the arrow at 2.
- No property appears twice in a tab, and every status count and arrow count matches the DB.
- The Pending tab paginates 10 + 4 = 14 unique properties.
- Searching `ASR-PA-260926-000034` gives 1 row, and a search with no match shows the empty state.
- On the applicants page for 2055, both application numbers are shown with their Pending badges.
- Both pages were screenshotted at 1440px, and `php artisan view:cache` compiles.

### 2026-09-26 — Dashboard: "Application Status" → "Property Rental Status"

The grouped Applications Received rows now show the property's rental status instead of the tab's application status. A property shows **Rented Out** (`badge-dark`) once **any** of its applications is `Approved` **and** has an `agreement_id`; otherwise it shows **Available** (`badge-success`). This is checked across every application on the property, so it reads the same in both tabs. The count line under the badge now reads e.g. "2 pending applications".

The status is derived by a `leftJoinSub` of rented properties in the grouped query, not read from `properties.property_status`. The two agree today: 8 properties by the rule and 8 with `rented-out`, the same ids. They agree because `generateAgreement()` sets the approval, the agreement number and `rented-out` together.

**Tested** as landlord 1142, both tabs and both pages, in rolled-back transactions. Every row's badge matched the rule, and property 2055 was followed through each state:

| State of property 2055 | Badge shown |
|---|---|
| No approved application | Available |
| Approved, no agreement number | Available |
| Approved + agreement number | Rented Out, in both tabs |

The real `POST landlord/applications/{id}/generate-agreement` was also run: the application became `Approved`, it got `AGR-GDE1-260926-64`, `property_status` became `rented-out`, and the dashboard showed Rented Out. After rollback, 2055 was back to `approved` with both applications `Pending`. Mail was faked.

### 2026-09-26 — Dashboard Applications Received tabs: Pending / Approved → Available / Rented Out

The rows are grouped by property and already show the rental status, so the Pending / Approved split no longer did anything useful. The tabs are now **Available** and **Rented Out**, and they use the rental-status rule from the previous entry (Rented Out = an `Approved` application with an `agreement_id`).
- **One row per property**, covering all of its applications in any status. Each property appears in exactly one tab.
- **Counts:** a tab badge counts the properties in that tab. The header **Total** still counts applications (`$applicationsTotal`). The line under the status badge is "N application(s)".
- **Query params:** `app_tab=available|rented` (default `available`) and `available_page` / `rented_page`.
- **Search** by application number still shows the property whose application matches. With a search active, "N applications" counts only the matching applications.

**Tested:**
- **Landlord 1142:** total 19 = 19 applications in the DB. Badges are Available 14 / Rented Out 4, matching the rule. All 18 properties appear exactly once, each in its correct tab, with correct badges and counts.
- **Landlord 1139:** Available 2 / Rented Out 1, matching the DB. The probe's "duplicate" was an artefact: an empty pane renders no `<table>`, so the probe read into the next tab's table.
- **Other checks:** search returns 1 row, the no-match empty state renders, and `?app_tab=rented` opens that tab and sets the hidden input.
- **Visual:** screenshotted at 1440px, and `php artisan view:cache` compiles.

### 2026-09-26 — `landlord/applications/{id}`: topbar (and buttons) back to the theme colours

This page's navbar rendered Bootstrap blue instead of the theme navy. `landlord/applications/show.blade.php` injected a second full **Bootstrap 4.6.2 CSS** from the CDN through `@section('style')`. The layout yields that section *after* `custom-style.css`, so Bootstrap's `:root { --primary: #007bff }` replaced the theme's `--primary: #1C2E4A`. The navbar paints `background: var(--primary)`, and `.btn-primary`, badges and links on this page also fell back to Bootstrap's defaults. It was the only view using `@section('style')`. The link was removed; AdminLTE already bundles Bootstrap 4.

Measured in headless Chrome after the fix: this page's navbar computes to `rgb(28, 46, 74)`, `--primary` is `#1C2E4A` and `.btn-primary` is teal. All three are identical to the landlord dashboard. Screenshotted.

**Left alone deliberately — the page's JS setup.** Near the bottom (~line 972), this page also loads its own **jQuery slim 3.5.1**, **Popper 1.16.1** and **Bootstrap 4.6.2 JS** from CDNs. This replaces the layout's jQuery (and every plugin attached to it) with a separate copy. The page's modals (agreement, reject) and tabs run on that copy: with those three scripts stripped out, `$.fn.modal` / `$.fn.tab` are undefined. The page shows "Script error." in the console either way, because of the cross-origin CDN scripts. Untangling this, and dropping the duplicate jQuery so the layout's plugins apply here, needs its own tested change to the agreement flow.

### 2026-09-29 — Tenant photo column on the landlord applicants page

`landlord/properties/{property}/applicants` has a new **Photo** column between Sl. No. and Tenant. It shows the tenant's profile picture as a 44px circle.

- The URL comes from the existing `User::avatar_url` accessor, which returns null when there is no avatar or the file is gone from disk. The controller builds it with `(new User)->forceFill(['avatar' => …])->avatar_url`, so the rule isn't copied.
- **No photo → a dummy avatar**, `public/images/default-avatar.svg` (new, a neutral grey silhouette). The AdminLTE `avatar*.png` files were not used because they are photos of real people.
- The `<img>` also has an `onerror` that swaps to the dummy avatar, so an image that fails to load at runtime never shows as broken. `alt` reads "Profile picture of {name}" or "No profile picture for {name}".

Tested through the HTTP kernel as the owner of property 2055: 200, 9 headers and 9 cells per row, both real photos render (both 200 `image/jpeg` over XAMPP), and the dummy SVG is 200 `image/svg+xml`. In a rolled-back transaction, an avatar set to NULL and one pointing at a missing file both rendered the dummy avatar, with no empty `src`. The user row was restored afterwards. `php -l`; `php artisan view:cache`. Not screenshotted in a browser.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `applicants()` selects `u.avatar` and sets `tenant_avatar_url`; imported `User` |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Photo column, dummy-avatar fallback + `onerror`, `.tenant-avatar` style |
| [public/images/default-avatar.svg](public/images/default-avatar.svg) | New dummy avatar |

### 2026-09-29 — Landlord applicants page: tenants shown as cards instead of table rows

`landlord/properties/{property}/applicants` now lists each applicant as a card in a responsive grid (`col-12 col-md-6 col-xl-4`: 3 per row on desktop, 2 on tablet, 1 on phones) instead of a table row.
- **Card header:** 56px photo (same dummy-avatar + `onerror` fallback), name, tenant ID and KYC badge, with the Sl. No. as `#N` on the right.
- **Card body:** one label/value line each for Application No. (+ status badge), Applied On, Background Check, Income Verification and Credit Score. Every status badge and action button is unchanged, including the `js-bg-check-ack-trigger` / `js-iv-ack-trigger` modal triggers, so the acknowledgement modals and their JS work as before.
- **Card footer:** a full-width **View Tenant Profile** button (was an icon-only eye button).

The card uses its own `.applicant-*` classes rather than `d-flex align-items-center` / `list-group-item`, because `custom-style.css` turns those into centred columns on phones. The old table-row hover overrides were dropped with the table.

Tested: rendered through the HTTP kernel as the owner of property 2055 — 200, 2 cards for 2 applications in the DB, no `<table>` left, no PHP errors. Screenshotted against the vendored AdminLTE CSS at 1440px (cards side by side, buttons aligned) and measured at a true 375px in a fixed-width iframe (`scrollWidth 375` = viewport, 0 card elements past the edge, cards stacked). `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Table → card grid; table styles replaced with scoped `.applicant-card` styles |

### 2026-09-29 — "Request for Contact info" on the applicants page (admin-managed consent + two emails)

Each tenant card on `landlord/properties/{property}/applicants` has a second button under **View Tenant Profile**: **Request for Contact info**. It opens an "Accept Terms & Conditions"-style consent popup (the same `partials.required-documents-modal` the Create Property checklist uses). The Accept button stays disabled until every point is ticked.

- **Admin-managed points.** New context `landlord_contact_request` (`RequiredDocument::CONTEXT_LANDLORD_CONTACT_REQUEST`), managed at **admin/acknowledgement-details → Landlord → Contact Info Request Consent**: add / edit / activate / drag-reorder, like the other checklists. **No points are seeded.** Until admin adds at least one active point, the button submits straight away with no popup, the same as the other contexts behave when empty.
- **On accept** (`POST landlord/applications/{application}/contact-request` → `PropertyApplicationReviewController@requestContactInfo`, owner-only):
  - The consent is re-validated server-side (`ensureAcknowledged`).
  - The points are snapshotted onto the application (`persistAcknowledgments`), and `tenant_applications.contact_info_requested_at` is set, in one transaction.
  - Two emails are sent:
    - **Landlord** (`LandlordContactRequestConfirmationMail`): application no., property, tenant name, the time of the request, and **every point they agreed to**.
    - **Tenant** (`TenantContactInfoRequestedMail`): application no., property name and **landlord name only**. It deliberately carries **no landlord contact details** (email / mobile / address). Reply-To is AssuredRent, and the landlord is not in To/CC/BCC/Reply-To. It links to the tenant's application page.
- **Once per application.** The button then becomes a disabled "Contact Info Requested", with the date in its tooltip. A repeat POST is refused with an error flash and sends no email.
- **Failure handling.** A mail failure is caught and logged (application id and error only), because the request has already been recorded.
- **Why a timestamp column.** `contact_info_requested_at` tracks the request instead of the consent snapshot, because no snapshot is written when admin has no active points configured.

Tested through the HTTP kernel with `Mail::fake()`, inside a rolled-back transaction (36 checks):
- **Page states:** with no points configured, both cards render a direct-submit form and no modal. With two points, the modal, both triggers and the JS wiring render.
- **Rejected requests:** ticking only one point → redirected back, nothing recorded, no mail. Another landlord → **403**.
- **Accepted request:** full consent → redirected back to the applicants page, timestamp set, 2 acknowledgement snapshots, exactly 1 email each to the landlord and the tenant.
  - The landlord email contains both points (with description), the application no. and the property.
  - The tenant email contains the application no., the property and the landlord name, and contains **neither the landlord's email nor mobile**. Its Reply-To is AssuredRent.
- **Repeat and after:** a repeat POST sends no mail, and the page then shows "Contact Info Requested" on that card only.
- **Admin:** `admin/acknowledgement-details` shows the new tab with its items, and `create?context=landlord_contact_request` preselects it.
- **Rollback:** after rollback the application is back to NULL.

In headless Chrome, the page's own JS was driven:
- The modal opens with Accept disabled; it stays disabled with 1 of 2 points ticked and enables with both.
- Accept submits to the clicked card's own `/landlord/applications/65/contact-request` with `["20","21"]`.

Screenshotted the cards, the modal and both rendered emails. The migration was run; `php -l`; `php artisan view:cache`.

**Trap hit while building this:** an unescaped `'` inside a single-quoted string in an `@include([...])` array (`tenant's`) makes the whole view fail with "unexpected end of file, expecting endif". The first probe "passed" some checks against the Ignition error page's source dump. Probes now assert status 200 and no error page on every GET.

| File | Change |
|---|---|
| [database/migrations/2026_09_29_000000_add_contact_info_requested_at_to_tenant_applications_table.php](database/migrations/2026_09_29_000000_add_contact_info_requested_at_to_tenant_applications_table.php) | New — nullable `contact_info_requested_at`, `hasColumn`-guarded |
| [app/Models/RequiredDocument.php](app/Models/RequiredDocument.php) | `CONTEXT_LANDLORD_CONTACT_REQUEST` |
| [app/Http/Controllers/Admin/RequiredDocumentController.php](app/Http/Controllers/Admin/RequiredDocumentController.php) | Context allowed; `$contactRequestDocs` passed to the index |
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php), [create.blade.php](resources/views/admin/required_documents/create.blade.php), [edit.blade.php](resources/views/admin/required_documents/edit.blade.php) | "Contact Info Request Consent" sub-tab, context option, context label |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `applicants()` selects the timestamp and passes `$contactAckItems`; new `requestContactInfo()` |
| [routes/web.php](routes/web.php) | `landlord.applications.contact-request` (POST) |
| [app/Mail/LandlordContactRequestConfirmationMail.php](app/Mail/LandlordContactRequestConfirmationMail.php), [resources/views/emails/landlords/contact_request_confirmation.blade.php](resources/views/emails/landlords/contact_request_confirmation.blade.php) | New — landlord confirmation with the agreed points |
| [app/Mail/TenantContactInfoRequestedMail.php](app/Mail/TenantContactInfoRequestedMail.php), [resources/views/emails/tenants/contact_info_requested.blade.php](resources/views/emails/tenants/contact_info_requested.blade.php) | New — tenant notice, landlord name only |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Button / requested state on each card; consent modal + `wireAckModal` wiring |
| [DB/deploy_2026_09_29.sql](DB/deploy_2026_09_29.sql) | New — the ALTER for the live server; run before uploading the PHP/Blade files |

### 2026-09-29 — Tenant's own Email / Mobile No. hidden from the landlord's Tenant Profile tab

`landlord/applications/{id}?tab=tenant-profile` no longer shows the tenant's **Email** and **Mobile No.** under Personal Details. The landlord now asks for them through **Request for Contact info**.

The rows live in the shared `partials/tenant-profile/personal-info`, which the tenant and admin pages also use. So the rows are not simply commented out: they are wrapped in a new `$showContact` flag (default `true`), and only the landlord view passes `false`. The tenant's *current landlord's* email/mobile (Current Landlord block) and the References table are unchanged.

Tested through the HTTP kernel for application 65:
- **Landlord view:** 200, and the tenant's email appears nowhere on the page. The only match for their mobile is a reference whose phone number happens to be the same in the test data.
- **Admin view (`admin/tenant-applications/{profile}`) and tenant view (`tenant/application/show`):** both 200, and both still show the tenant's email link.

`php artisan view:cache` compiles.

| File | Change |
|---|---|
| [resources/views/partials/tenant-profile/personal-info.blade.php](resources/views/partials/tenant-profile/personal-info.blade.php) | `$showContact` flag around the Email / Mobile No. rows |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Passes `'showContact' => false` |

### 2026-09-29 — Contact request: popup always shown, tenant contact revealed after the request

Follow-up to the two entries above:
- **Default consent points seeded.** No points existed, so the button submitted straight away with no popup. A data migration (`2026_09_29_000001_seed_landlord_contact_request_consent_items`) and step 2 of `DB/deploy_2026_09_29.sql` add three default points, **only if the context is still empty**, so admin edits are never overwritten. The request, and both emails, now go out only after every box is ticked. The no-items direct-submit fallback is kept for when an admin deactivates every point.
- **Contact revealed after the request.** Once requested, the button is replaced by a green block on the card: the tenant's mobile (`tel:`), their email (`mailto:`) and "Requested {date}". This replaces the old disabled "Contact Info Requested" button. `applicants()` now selects `u.email` / `u.mobile`.
- **Tenant Profile tab follows the same rule.** On `landlord/applications/{id}`, the tab passes `showContact = (bool) contact_info_requested_at`, so the Email / Mobile No. rows are hidden before the request and shown after it.
- **Flash message wording.** The success message avoids an apostrophe, because the layout's toast double-escapes it (`tenant&#039;s`).

Application 65 already has a real request (`2026-09-29 09:20:58`), sent before the defaults existed, so it went through with no consent snapshot. It was left as-is.

Tested (rolled-back transaction, `Mail::fake()`, 18 checks):
- **Seed:** 3 active items.
- **Before the request:** the modal renders with 3 checkboxes, and the tenant's email appears nowhere on the applicants page or the Tenant Profile tab.
- **2 of 3 boxes ticked:** rejected, and no mail sent.
- **All 3 ticked:**
  - The request is recorded, and 1 email goes to each of the landlord and the tenant.
  - That card then shows the `mailto:` and `tel:` links, and its button is gone while the other card keeps its own.
  - The Tenant Profile tab shows the email.
- **Layout:**
  - Screenshotted the popup and the revealed card at 1440px.
  - At a true 375px: no overflow (`scrollWidth 360/375`), with 0 card elements past the edge.

| File | Change |
|---|---|
| [database/migrations/2026_09_29_000001_seed_landlord_contact_request_consent_items.php](database/migrations/2026_09_29_000001_seed_landlord_contact_request_consent_items.php) | New — 3 default consent points, inserted only when the context is empty |
| [DB/deploy_2026_09_29.sql](DB/deploy_2026_09_29.sql) | Step 2: the same defaults, `WHERE NOT EXISTS` |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | Selects tenant email/mobile; flash wording |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Contact block replaces the requested-state button; `.applicant-contact` styles |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | `showContact` tied to `contact_info_requested_at` |

### 2026-09-29 — `tenant/properties`: latest 10 as cards, "View More Properties" opens the table

`tenant/properties` now opens as a **card grid of the latest 10 approved properties**: 3 per row at ≥1200px, 2 on tablet, 1 on phones.

**Each card**
- **Cover image:** the property's first image; a home-icon placeholder is shown if there is none or it fails to load.
- **Chips on the image:** "Available {date}", plus the tenant's own application status (Pending / Approved / Rejected) when they have applied.
- **"View Property" bar:** slides up on hover or keyboard focus. It is always visible on touch devices (`hover: none`).
- **Card text:** the title (clamped to 2 lines) and rent, the address (one-line ellipsis) and property ID, the house type, and bd / ba / Pets Ok / Parking.

**"View More Properties ({total})"** shows only when there are more than 10. It opens the existing paginated table at `?view=table`, which is unchanged apart from a **Card View** link back.

**Filters (postal code / BHK / price)** apply to both views:
- The table view keeps `view=table` in a hidden input and in its Reset link.
- The View More link carries the active filters.

The controller branches on `view`: cards use `take(10)` with `images` eager-loaded, plus a filtered `count()` for the link; the table is the existing `paginate(10)`.

**Tested** through the HTTP kernel as tenant 1137 (14 checks):
- **Card view:** 200, no error page, 10 cards, and the card order matches `latest()->take(10)` exactly. There is no table, and "View More Properties (21)" links to `view=table`.
- **Table view:** 200 with 10 rows and no cards, plus the Card View link and the hidden `view` input.
- **Filters:** `bhk=4` renders the matching card count, and `bhk=99` shows "No properties found.".

**Layout:** screenshotted at 1440px. At a true 375px (iframe) the page has no overflow (`scrollWidth 360/375`), and 0 card elements sit past the edge.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/PropertyController.php](app/Http/Controllers/Tenant/PropertyController.php) | `index()`: `cards` (latest 10 + total count) vs `table` (existing pagination) |
| [resources/views/tenant/properties/index.blade.php](resources/views/tenant/properties/index.blade.php) | Card grid + View More link; table wrapped in the `table` branch with a Card View link; `view` kept through filters/reset; `.property-card` styles |

### 2026-10-01 — Property names rendered in font-weight 900 everywhere

Every displayed property name across the admin, landlord and tenant panels is now wrapped in `<span class="property-name">`. That covers table cells, dashboard lists, property cards, page headings and "Property" detail rows: 53 places in 41 views. A single rule in `custom-style.css` sets that class to `font-weight: 900 !important`. The `!important` is needed because some spots sit inside headings or `.card-title` elements that set their own weight. `layouts/admin.blade.php` now also loads Source Sans Pro at **900**. It was only loading 300/400/700, and without the 900 face the browser would have fallen back to 700.

Not changed: emails, the `<title>` / `@section('title')` strings, attribute values (`title=`, `alt=`, `aria-label=`) and the property form input. The wrap was applied only where the name appears as visible text, never inside an attribute.

Tested by rendering through the HTTP kernel for each role: landlord dashboard, properties, applicants; tenant dashboard, property cards, table view; admin properties, background-check queue, payments. All returned 200 with no error page. The spans rendered (e.g. 20 on the landlord dashboard), and none of them sat inside an attribute value. Confirmed Google Fonts serves a `font-weight: 900` face for the new URL. `php artisan view:cache` compiles. Not screenshotted in a browser.

| File | Change |
|---|---|
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.property-name { font-weight: 900 !important }` |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Source Sans Pro font URL adds weight 900 |
| 41 admin / landlord / tenant views | Property name output wrapped in `<span class="property-name">` |

### 2026-10-01 — Landlord dashboard: application count removed from the Property Rental Status column

The "N application(s)" line under the Available / Rented Out badge on `landlord/dashboard` was taken out. The Applicants column next to it already shows that number. The line is commented out in place, not deleted. The Applicants count and the header Total are unchanged.

Tested: rendered the dashboard through the HTTP kernel as landlord 1142, once for each tab. Both returned 200 with no "N application(s)" text left on the page, and all badges still rendered (10 Available, 4 Rented Out). `php artisan view:cache` compiles.

| File | Change |
|---|---|
| [resources/views/landlord/dashboard.blade.php](resources/views/landlord/dashboard.blade.php) | Count `<small>` commented out |

### 2026-10-01 — Light grey (muted) text is semi-bold (600) across the app

Grey helper text (Bootstrap's `.text-muted`, about 660 uses across the admin, landlord and tenant panels) now renders at `font-weight: 600`, as do three page-scoped grey label classes that don't use `.text-muted`:
- `.applicant-fact-label` ("Application No.", "Applied On", …)
- `.applicant-contact-note`
- `.property-card-address`

It's one rule at the end of `custom-style.css`. Because that file loads after AdminLTE, the rule needs no `!important`. That means Bootstrap's `.font-weight-*` utilities, which *do* use `!important`, still win: `text-muted font-weight-bold` stays 700. `layouts/admin.blade.php` now also loads Source Sans Pro at **600**. Without that face the browser would have fallen back to 400 or 700.

Scope is every page on `layouts.admin`, which covers all three authenticated panels. Not affected:
- The guest/auth screens (`layouts.custom-guest` doesn't load `custom-style.css` and uses Inter).
- The public homepage.
- Emails.
- The dev Inverite simulator page.

Tested: rendered `landlord/properties/2055/applicants` through the HTTP kernel and loaded it in headless Chrome against the live XAMPP CSS. The measured weights were `.applicant-fact-label` 600, `.text-muted` 600, `.font-weight-bold` 700 (unchanged) and `.property-name` 900, with the 600 face confirmed loaded (`document.fonts.check`). Screenshotted at 1440px. `php artisan view:cache` compiles.

| File | Change |
|---|---|
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `font-weight: 600` on `.text-muted` + the three grey label classes |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Font URL adds weight 600 |

### 2026-10-01 — Muted text colour changed from grey to black

Follow-up to the entry above: the same rule now also sets `color: #000 !important`. That applies to `.text-muted` and to the three grey label classes (`.applicant-fact-label`, `.applicant-contact-note`, `.property-card-address`). `!important` is required because Bootstrap's own `.text-muted { color: #6c757d !important }` would otherwise win. Before this change I checked that no `.text-muted` sits on a dark background, where black would be unreadable: the only layout uses are inside the white navbar dropdowns.

Tested: in headless Chrome on `landlord/properties/2055/applicants`, `.applicant-fact-label` and `.text-muted` both compute to `rgb(0, 0, 0)` at weight 600. `.font-weight-bold` (700) and `.property-name` (900, theme teal) are unaffected. Screenshotted at 1440px.

Still grey, because they use their own colours rather than these classes: the value side of the applicant cards (e.g. the Applied On date, `/ 900`) and the notification panel's description/time text.

### 2026-10-01 — Applicants cards: "Applied On" moved below Credit Score

On `landlord/properties/{property}/applicants` the row order in each card is now Application No. → Background Check → Income Verification → Credit Score → **Applied On**. The row's markup is unchanged; only its position moved. The dashed divider still drops off the last row, via the existing `:last-child` rule.

Tested: rendered the page through the HTTP kernel as the owner of property 2055. Both cards list the labels in the new order, with no error page. Screenshotted at 1440px. `php artisan view:cache` compiles.

**Incident while making this change:** a `perl -i -ne '... END { print ... }'` one-liner **emptied `applicants.blade.php`**. Under `-i`, output printed from an `END` block goes to STDOUT, not into the file. The file is **untracked in git**, so git could not restore it. It was rebuilt from Claude's file-history backup (session `c93dd980`, 29-09-26 v3) plus today's `property-name` span. The result was compiled and confirmed **identical** to the pre-deletion compiled view in `storage/framework/views`. Blade comments are stripped on compile, so a comment-only edit made after 29-09 could not be checked this way; all code matches. Two lessons:
- Never use `perl -i` with an `END` block to rewrite a file.
- Much of `resources/views` is untracked here, so there is no git safety net — commit before bulk edits.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | "Applied On" fact row moved after "Credit Score" |

### 2026-10-01 — Application numbers (ASR-PA-…) semi-bold everywhere

Every application number shown as plain text or a link is now wrapped in `<span class="application-no">`, which `custom-style.css` sets to `font-weight: 600`. That matches the muted-label weight from earlier the same day. It covers 22 places in 21 views:
- the landlord applicants cards and applications list;
- the admin background-check queue and income-verification list/detail;
- the admin payment details;
- the landlord/tenant rating and complaint detail tables;
- the tenant applications list;
- the background-check result pages.

The colour is untouched, so linked numbers stay theme teal. Not wrapped: occurrences that are already bold (inside `badge`s, `<h4>` headings, `<strong>`), route parameters, and emails.

The edit was a per-line `perl -pi` substitution that skips attribute values. Each target file was backed up to the scratchpad first, and each line was checked to have exactly one replacement and a grown file size.

Tested by rendering each page through the HTTP kernel. All returned 200 with the spans present:
- `admin/income-verifications` (20 spans) and `/41` (1)
- `tenant/applications` (12)
- `admin/background-check/pending` (21)
- `landlord/properties/2055/applicants` (2)

In headless Chrome, `.application-no` measured 600 / `rgb(0, 184, 148)`. `tenant/applications/{app}/rate-landlord` returned 403 for the probe tenant; that's the page's own eligibility rule, not this change. `php artisan view:cache` compiles every Blade.

| File | Change |
|---|---|
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.application-no { font-weight: 600 }` |
| 21 admin / landlord / tenant views | Application number output wrapped in `<span class="application-no">` |

### 2026-10-01 — Applicants cards show the contact consent saved against each application

Saving was already in place: accepting the "Request for Contact info" popup runs `RequiredDocument::persistAcknowledgments()` (added 29-09). That writes one `required_document_acknowledgments` row per ticked point onto the `TenantApplication`, with `context = landlord_contact_request` and a **snapshot** of the label and description, so later admin edits to the checklist never rewrite what was agreed. What was missing was any way to see it. Each card on `landlord/properties/{property}/applicants` now has a **Contact Consent** row, after Applied On:

| State | Shown |
|---|---|
| Consent rows saved | Green **Saved · N points** badge (a `<button>`). Opens a read-only modal: application no., tenant, "Accepted {date}", and the numbered list of saved points with their descriptions |
| Requested, but nothing saved | Yellow **Not recorded**, with a tooltip explaining it. This is application 65 (ASR-PA-260926-000035): it was requested before any consent points were configured, so no snapshot exists |
| Not requested yet | Grey **Not given yet** |

`applicants()` loads the page's consent rows in one query, grouped by application id (`$contactConsents`). The modals are rendered after the card grid rather than inside a card, so card styling can't affect their positioning. They're standard Bootstrap 4 modals: Esc and the × / Close buttons dismiss them, and focus moves into the dialog.

Tested in a rolled-back transaction with `Mail::fake()`, 15/15 checks:
- **Before:** one Contact Consent row per card. The unrequested application shows "Not given yet", application 65 shows "Not recorded", and no modal renders without consent.
- **Request:** sent through the real `requestContactInfo()` with all three points ticked. It returned 302 and stored 3 rows whose labels match the popup's points.
- **After:** the card shows "Saved · 3 points" targeting that application's own modal, the modal lists all three points, and 65 is unchanged.
- **Rollback:** after rollback the data is untouched. Application 64 really does have 3 saved points, application 65 has 0.

In headless Chrome, clicking the badge opened `#contactConsentModal64` with focus inside it; screenshotted. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `applicants()` passes `$contactConsents` (saved rows grouped by application id) |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | "Contact Consent" fact row with the three states; one read-only modal per application with consent; `.consent-*` styles |

### 2026-10-01 — "Applied On" pinned as the last row of the applicants cards

Each card on `landlord/properties/{property}/applicants` now reads Application No. → Background Check → Income Verification → Credit Score → Contact Consent → **Applied On**. Per the user, Applied On must **always stay last**: any row added later goes above it. That rule is now in the UI/UX Standards → Interaction list above, and in a comment on the row itself.

Tested: rendered the page through the HTTP kernel as the owner of property 2055. Both cards list their labels in that order with no error page. `php artisan view:cache` compiles.

### 2026-10-01 — Applicants cards: "KYC Verified" badge → green tick after the tenant ID

On `landlord/properties/{property}/applicants`, a tenant whose latest KYC is `approved` no longer gets the green "KYC Verified" text badge. Instead, a small round **green tick** sits right after their tenant ID badge, and **"KYC Verified"** shows as its tooltip. The tick is a focusable `<span tabindex="0">`, so keyboard users get the tooltip too, and it carries `sr-only` "KYC Verified" text for screen readers. The old badge is commented out in place. "KYC Under Review" and "KYC Not Verified" keep their text badges: a lone icon can't tell those two states apart.

Tested: rendered through the HTTP kernel as the owner of property 2055. Both tenants (both approved) render the tick, and no "KYC Verified" text badge remains. In headless Chrome, served from XAMPP so Font Awesome loads (the temp file was deleted afterwards), hovering or focusing the tick showed a tooltip reading "KYC Verified". The tick measured 18px with background `rgb(27, 138, 76)`, 6px after the ID badge on the same row. Screenshotted. `php artisan view:cache` compiles.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Approved-KYC badge → `.kyc-tick` with tooltip + sr-only text; `.kyc-tick` style |

### 2026-10-01 — Contact Consent row: plain "Saved" badge + eye button

The "Saved · N points" badge-button on the applicants cards is now split into a plain **Saved** badge (`badge-success`, no count) followed by a compact **eye button** (`btn btn-sm btn-success btn-compact`). The eye button opens the read-only consent modal. This is the same badge + compact-button pattern the Background Check and Income Verification rows use. The eye button carries `title` and `aria-label` text. The now-unused `.consent-badge` rules were removed. "Not recorded" and "Not given yet" are unchanged.

Tested: rendered through the HTTP kernel; no "Saved ·" or "N points" text remains. In headless Chrome, served from XAMPP (temp file deleted afterwards), the badge reads exactly "Saved", the button holds the eye icon, and clicking it opened `#contactConsentModal64` listing all 3 saved points. Screenshotted at 1440px. `php artisan view:cache` compiles.

### 2026-10-06 — "Finalize Tenant" radio on the applicants cards (one per property) + agreement-number audit columns

Each card on `landlord/properties/{property}/applicants` has a **Finalize Tenant** control at the top of its footer. It is styled and announced as a radio (`role="radiogroup"` on the grid, `role="radio"` + `aria-checked` on each control): **only one tenant per property can be finalized**, and finalizing another tenant moves the selection. The finalized card gets a green outline and a filled "Finalized Tenant" radio. A SweetAlert confirms first and names the tenant who will be un-finalized.

**Saved on the application** (`POST landlord/applications/{application}/finalize` → `PropertyApplicationReviewController@finalizeTenant`, owner-only):
- `tenant_applications.finalized_at` is set on the chosen application and cleared on every other application for that property, inside one transaction that locks the property row.
- `agreement_id` **already existed**, so it was not added (the migration only adds it `if (!hasColumn)`). The agreement number is generated **only if the application has none**; an existing one is kept as-is.
- New `agreement_generated_at` / `agreement_generated_by` (landlord `users.id`) are recorded whenever a number is generated. That happens through the new private `issueAgreementNumber()`, which `generateAgreement()` and `generateAgreementId()` now use too, so every path records who and when.
- A new **Agreement No.** fact row (number + "Generated …") sits above **Applied On**, which stays last.

**Rules:**
- **Rejected:** a Rejected application can't be finalized.
- **Lock:** the choice is **locked** once any application on the property is `Approved` or the property is `rented-out`. The buttons are disabled with the reason in a tooltip, and the server refuses as well.
- **Approval counts as finalizing:** `generateAgreement()` also marks the approved application finalized and clears any other.
- **Moving the selection:** a tenant who loses the selection **keeps** their agreement number (it is reused if they are finalized again). Finalizing sends no email.

**Backfill:** all 8 existing agreement numbers sit on Approved applications (one per property). `landlord_verified_at` / `landlord_verified_by` were written in the same save as the number, so they were copied into `agreement_generated_at` / `_by` and `finalized_at`.

**Tested:**
- **HTTP kernel** (rolled-back transaction, `Mail::fake()`), 27/27 checks on property 2055:
  - Finalizing generates `AGR-…-65` with by = 1142.
  - Finalizing 64 moves the selection, and exactly one application stays finalized.
  - 65 keeps its number, and re-finalizing reuses the number and its time.
  - Another landlord and the tenant both get 403.
  - Rejected and locked both block the change and render their reasons.
  - `generateAgreement` finalizes too.
  - Both applications are untouched after the rollback.
- **Headless Chrome:** screenshotted at 1440px; at 375px (iframe) `scrollWidth 360/375` with 0 elements past the edge. Clicking Finalize opens the confirm with the right text and does not submit.
- **Lint and build:** `php -l` and `php artisan view:cache` pass.

| File | Change |
|---|---|
| [database/migrations/2026_10_06_000000_add_finalize_and_agreement_generation_to_tenant_applications_table.php](database/migrations/2026_10_06_000000_add_finalize_and_agreement_generation_to_tenant_applications_table.php) | New — `finalized_at`, `agreement_generated_at`, `agreement_generated_by` (+ `agreement_id` only if missing), backfill |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | Two datetime casts |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `finalizeTenant()`, `finalizeLocked()`, `markFinalized()`, `issueAgreementNumber()`; `applicants()` selects the new columns and passes `$finalizedApp` / `$finalizeLocked`; `generateAgreement()` / `generateAgreementId()` use the helper |
| [routes/web.php](routes/web.php) | `landlord.applications.finalize` (POST) |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Radio control, Agreement No. row, finalized-card outline, confirm JS |
| [DB/deploy_2026_10_06.sql](DB/deploy_2026_10_06.sql) | New — the ALTER + backfill for the live server; run before uploading the PHP/Blade files |

### 2026-10-06 — Finalize Tenant opens a modal and emails the tenant the agreement + move-in inspection form

**Supersedes the confirm dialog in the entry above.** Clicking **Finalize Tenant** on a card now opens a modal (`#finalizeTenantModal`, one shared instance; the clicked card's `data-app-id` sets the form action) with four required fields:

| Field | Stored in | Rule |
|---|---|---|
| Date of your in-person meeting with the tenant | new `in_person_meeting_date` | date |
| Final move-in date agreed with the tenant | existing `final_move_on_date` | date, today or later |
| Agreement / lease copy to send to the tenant | existing `agreement_file` / `agreement_original_name` | PDF, max 5 MB. Required only when no agreement is on file; an existing one is reused (same "uploaded once" rule as `generateAgreement()`) |
| Date by which the tenant must sign and upload the agreement | new `agreement_sign_by` | date, today or later, on or before the move-in date |

On a valid submit (`finalizeTenant()`):
- The radio / agreement-number logic from the entry above runs unchanged.
- The four values are saved.
- The tenant is emailed `TenantAgreementSentMail` with **both files attached**: the landlord's agreement (`Rental_Agreement_<AGR>.pdf`) and the admin's move-in inspection form (`Move_In_Inspection_Form.<ext>`). Either one is skipped if its file is missing.
- `agreement_sent_at` records a successful send.

**Status is untouched, as decided by the user:** the application stays Pending, the property stays Available, and other applicants are not emailed.

Validation errors use a named `finalize` error bag. The page reopens the modal for the same application and shows the errors there, so the other forms on the page aren't affected. A mail failure is logged and reported in the flash message, and doesn't undo the finalize.

**Email wording is written for the tenant.** It covers:
- that the landlord chose them;
- application and agreement number;
- "Your meeting with the landlord", "Your move-in date", and "Sign & upload the agreement by" (in red);
- what is attached;
- a 3–4 step "What to do next" list, and a button to the Agreement tab.

As with the other tenant emails, it shows the **landlord's name only** and Reply-To is AssuredRent.

**Admin — the move-in inspection form** is one generic file, not per province. It is managed at the top of **admin/acknowledgement-details → Leasing Forms** (upload / replace / remove; PDF or Word; max 10 MB):
- It reuses `ProvinceLeaseFormController`'s safe-filename and sandboxed-delete code; `filenameFor()` now takes a fallback name instead of a province.
- The path is stored in `settings` as `MOVE_IN_INSPECTION_FILE`, under `public/leasing_forms/`.
- `Settings::moveInInspectionPath()` returns the absolute path only when the file really exists inside that folder.
- Until a file is uploaded, the modal says the form won't be attached and the email carries the agreement only.

**Display:**
- The tenant's Agreement tab on `tenant/applications/{id}` shows "Sign & Upload By" (with an **Overdue** badge once it has passed and no signed copy exists) and "Meeting with Landlord".
- The landlord card's Agreement No. row adds "Tenant to sign by …".

Tested:
- **HTTP kernel**, 34/34 checks. Everything ran in a rolled-back transaction with `Mail::fake()`. A safety gate aborts if an inspection form is already set, and every file written was deleted afterwards (both applications, the setting and `public/leasing_forms` verified unchanged).
- **Admin upload:** `.txt` rejected; landlord → 403; the PDF is saved as `Move_In_Inspection_2026.pdf` and shown on the tab.
- **Modal validation:** empty submit → 4 errors; sign-by after move-in, past move-in and non-PDF each rejected; the failed submit reopens the modal with the error.
- **Valid submit:** dates and file saved, `agreement_sent_at` set, status and property unchanged. The mail has 2 attachments, all dates and the agreement number, no landlord email or mobile, Reply-To AssuredRent, and no unrendered Blade.
- **Switching and re-finalizing:** switching to a tenant without an agreement requires the upload. Re-finalizing a tenant with one on file needs no upload and keeps the same file.
- **No inspection form:** the mail has 1 attachment and the flash says so.
- **Other landlord:** 403.
- **Browser** (headless Chrome, the page's own JS): the modal opens for the clicked card with the right action, name and file-required flag, and the sign-by `max` follows the move-in date. At 375px there is no overflow and the modal fits. The email and the modal were screenshotted.
- **Build:** `php -l` and `php artisan view:cache` pass.

**Trap hit:** in Blade, `word@if(...)` is not compiled (it looks like an email address) while its `@endif` is, which leaves an unmatched `endif` and a fatal error at render time. Use `{{ }}` / `{!! !!}` ternaries for inline conditionals that follow a word character.

| File | Change |
|---|---|
| [database/migrations/2026_10_06_000001_add_finalize_details_to_tenant_applications_table.php](database/migrations/2026_10_06_000001_add_finalize_details_to_tenant_applications_table.php) | New — `in_person_meeting_date`, `agreement_sign_by`, `agreement_sent_at` |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | Casts for the three columns |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `finalizeTenant()` validates and saves the modal fields, stores the agreement, and sends the mail; `applicants()` selects the new columns and passes `$inspectionReady` |
| [app/Mail/TenantAgreementSentMail.php](app/Mail/TenantAgreementSentMail.php), [resources/views/emails/tenants/agreement_sent.blade.php](resources/views/emails/tenants/agreement_sent.blade.php) | New — tenant email with both attachments |
| [app/Support/Settings.php](app/Support/Settings.php) | `moveInInspectionPath()` |
| [app/Http/Controllers/Admin/ProvinceLeaseFormController.php](app/Http/Controllers/Admin/ProvinceLeaseFormController.php) | `updateInspection()` / `destroyInspection()`; `filenameFor()` takes a fallback name |
| [routes/web.php](routes/web.php) | `admin.lease-forms.inspection.update` (POST) / `.destroy` (DELETE) |
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php) | Move-in Inspection Form block above the province table |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Finalize button opens the modal; modal + JS (replaces the confirm dialog); "Tenant to sign by" line |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Sign & Upload By / Meeting with Landlord rows |
| [DB/deploy_2026_10_06.sql](DB/deploy_2026_10_06.sql) | Step 2: the three columns. **After deploying, upload the inspection form again on the live server** — it's a settings row + file, not a migration. |

### 2026-10-06 — Move-in Inspection Form moved to its own tab

Follow-up to the entry above. The move-in inspection form upload moved off **Leasing Forms** and onto its own outer tab, **Move-in Inspection Form** (`#role-inspection-form`), on `admin/acknowledgement-details`. Its uploads now redirect back to that tab (`backToTab()` takes the hash as a parameter, default `#role-lease-forms`). Its validation errors go to a named `inspection` bag and are shown inside the tab, and the page reopens that tab on such an error. Province lease-form uploads still return to Leasing Forms.

Tested through the HTTP kernel (11/11): the tab and pane render and Leasing Forms no longer carries the block; `.txt` is rejected with the error shown in the new tab; a PDF upload and the delete both work and return to the new tab; a lease-form upload still returns to `#role-lease-forms`. The admin had already uploaded a real form (`leasing_forms/test_doc_2.pdf`), so the probe first backed it up and verified the md5, then restored it afterwards. The file is byte-identical and the setting is unchanged. In headless Chrome, opening the page with `#role-inspection-form` activates the tab; screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php) | New nav item + `#role-inspection-form` pane (block moved out of Leasing Forms); hash/error reopen logic |
| [app/Http/Controllers/Admin/ProvinceLeaseFormController.php](app/Http/Controllers/Admin/ProvinceLeaseFormController.php) | Inspection upload redirects to its own tab with an `inspection` error bag; `backToTab($hash)` |

### 2026-10-06 — Finalize modal: landlord can view the move-in inspection form

The Finalize Tenant modal shows a **View Move-in Inspection Form** button (opens in a new tab) under its email note whenever admin has uploaded the form. That way the landlord can see exactly what is attached to the tenant's email alongside the agreement and dates. `applicants()` passes `$inspectionUrl` (`Province::leaseFormUrl()` of `MOVE_IN_INSPECTION_FILE`, only when the file exists on disk). It is a solid `btn-info` on its own line, because an outline button was unreadable on the `alert-info` background.

Tested: page 200 through the HTTP kernel with the link present; the target URL returns 200 `application/pdf` over XAMPP. In headless Chrome the modal opened via the page's own JS shows white-on-teal text and the correct `/assuredrent/public/leasing_forms/...` href; screenshotted. `php -l` and `php artisan view:cache` pass.

### 2026-10-06 — Record of what was sent to the tenant, shown on the applicants card

Every "Finalize Tenant" email is now saved as a row in a new **`tenant_agreement_sends`** table, against the tenant application (FK, cascade on delete). Each row holds:
- the landlord who sent it (`sent_by`) and the tenant email it went to (`sent_to`);
- the agreement number, meeting date, move-in date and sign-by date;
- the agreement copy and the move-in inspection form, as file paths with their original names;
- `status` (`pending` → `sent` / `failed`) and `sent_at`.

The values are **snapshots taken at send time**. The admin's inspection form is **copied** into the tenant's `tenants/{id}/AGREEMENT/` folder before sending, and the email attaches those exact recorded files. So a record keeps showing what the tenant actually received, even after the admin replaces the form or the landlord switches tenants and finalizes again. Each finalize adds a new row; nothing is overwritten.

On the card, a **Sent to Tenant** row (above Applied On) shows Sent / Failed / Pending + time, or "Not sent yet". Its eye button opens a read-only modal listing every send for that application, newest first and marked **Latest**. Both files open inline through `landlord/agreement-sends/{send}/{agreement|inspection}` (`viewSentFile()`, owner-only). The tenant's email is stored but not shown, consistent with contact details being hidden until the contact request.

Tested end to end through the HTTP kernel, 22/22. Rolled-back transaction, `Mail::fake()`; every file the probe wrote was deleted. The admin's real form (`test_doc_2.pdf`) was only read, and its md5 was verified unchanged.
- **Record contents:** status, sent_at, sent_to, sent_by, agreement number and all three dates are correct. The agreement path matches the application's. The inspection file is a byte-identical copy in the tenant folder.
- **Email:** its attachments are exactly the recorded files.
- **Card and modal:** the card shows Sent + eye → modal. The modal has the dates, the sender and both file links. Both links open inline with 200.
- **Access:** a bad file type gives 404; another landlord and the tenant get 403.
- **Switching and re-finalizing:** switching tenant then re-finalizing gives 2 records, the first untouched with its files still on disk; the modal lists both, newest marked Latest.
- **SMTP failure:** with SMTP pointed at an unreachable host, the record is marked `failed`, the error is flashed and the card shows Failed.

Card and modal were screenshotted; at a true 375px the modal fits and the page doesn't overflow. `php -l` and `view:cache` pass.

| File | Change |
|---|---|
| [database/migrations/2026_10_06_000002_create_tenant_agreement_sends_table.php](database/migrations/2026_10_06_000002_create_tenant_agreement_sends_table.php) | New table |
| [app/Models/TenantAgreementSend.php](app/Models/TenantAgreementSend.php) | New model |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `agreementSends()` relation |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `recordAgreementSend()` (snapshot + inspection copy) before mailing; status updated after; `viewSentFile()`; `applicants()` passes `$agreementSends` |
| [routes/web.php](routes/web.php) | `landlord.agreement-sends.file` (GET) |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | "Sent to Tenant" row + per-application record modal |
| [DB/deploy_2026_10_06.sql](DB/deploy_2026_10_06.sql) | Step 3: `CREATE TABLE IF NOT EXISTS tenant_agreement_sends` |

### 2026-10-06 — Finalize modal: the property's own agreement is the default, with View and Change

The Agreement field in the Finalize Tenant modal is now a radio choice (`agreement_source`) instead of a bare file input:

| Option | When shown | What happens |
|---|---|---|
| **Agreement uploaded on this property** (default) + **View** | the property has `agreement_file_path` and the file exists under `public/upload/properties/agreements/` | the property file is **copied** into `tenants/{id}/AGREEMENT/` and set on the application, keeping its original name |
| **Agreement already sent to this tenant** + **View** | the application already has an `agreement_file` (re-finalizing after a switch); it is then the default | kept as-is |
| **Change: upload a different agreement** (label "Upload the agreement" when the property has none) | always | shows the file input, required only for this option; PDF or Word, max 5 MB |

The server re-checks the choice: `property` with no property file and `current` with no application file are each rejected with a clear message. **Earlier agreement files are never deleted**, so every `tenant_agreement_sends` record keeps the exact file it was emailed with. This replaces the earlier "uploaded once / reuse only" rule for this modal; `generateAgreement()` on the application page keeps that rule.

Two other changes:
- Uploads now accept Word as well as PDF, matching what the property form allows.
- The landlord's `download-agreement` keeps the file's real extension and original name, and `?inline=1` opens it in the browser (used by the modal's View link). It used to always name the file `.pdf`.

The group heading is a `<legend>`, styled to match the theme's labels (weight 700, brand navy).

Tested through the HTTP kernel, 19/19. Everything ran in a rolled-back transaction with `Mail::fake()`, and the probe's files were deleted. Property 2055's own agreement was verified byte-identical afterwards, at the same path.
- **Modal:** shows the property option with `test_doc.pdf` and its View URL; the file input is not required by default.
- **Validation:** no choice, upload without a file, and `current` with nothing on file are each rejected.
- **`property`:**
  - Copies a byte-identical file with the original name.
  - The send record and the email attachment are that copy.
  - The property's file is untouched.
- **After switching to the other tenant:** the first tenant's button carries an inline View URL. That view returns 200 inline with the original name, and the plain download is still an attachment.
- **`upload`:** stores the new file; the earlier file and its record are intact.
- **`current`:** reuses the file.
- **Property without an agreement:** the option is hidden, the label reads "Upload the agreement", and `property` is rejected.

Headless Chrome, using the page's own JS:
- **Selection:** "property" is the default, the upload box is hidden and not required; choosing "Change" shows it and makes it required, and switching back reverses both.
- **Layout:** at a true 375px nothing passes the edge and the page doesn't overflow. Screenshotted.

`php -l` and `view:cache` pass.

### 2026-10-06 — Agreement number issued after the signed copy; tenant can change move-in date and upload the inspection report

The agreement flow after "Finalize Tenant" is now:
1. **Finalize** (landlord): saves the dates, sends the agreement + inspection form, and **no longer generates an agreement number**. `issueAgreementNumber()` was removed from `finalizeTenant()`, and the flash no longer quotes a number.
2. **Tenant, Agreement tab** (`tenant/applications/{id}#agreement`):
   - **Agreement Number** reads "Your landlord will issue it after reviewing your signed copy."
   - **Final Move-in** has a **Change** button (`POST tenant/applications/{id}/move-in-date` → `PropertyApplyController::changeMoveInDate()`). It needs a date from today on, and is allowed only while the agreement is out and before the number is issued or the tenant accepted. Each change is logged in the communication thread.
   - New **Move-in Inspection Report** row: upload / re-upload (`POST …/inspection-report` → `uploadInspectionReport()`; PDF, Word, JPG or PNG, max 10 MB) and view. The file is stored in `tenants/{id}/AGREEMENT/` on the new columns `inspection_report_file` / `_original_name` / `_uploaded_at`. Each upload is logged.
   - The signed-copy upload is unchanged.
3. **Landlord, applicants card** (shown once the agreement has been sent), in this order: Sent to Tenant → **Move-in Date** (the current date, with "Changed by tenant / was …" when it differs from the sent date) → **Signed Agreement** ("Awaiting tenant · due …", or Uploaded + 👁) → **Inspection Report** (Uploaded + 👁, or "Not uploaded yet") → **Agreement No.** → Applied On.
4. Once the signed copy is in, **Agreement No.** shows **Generate**. That opens `#generateAgrModal`: a View Signed Agreement link, a required "I have checked and accept the signed agreement copy" checkbox, and a warning about what follows. It posts to the existing `generate-agreement-id` route.

`generateAgreementId()` changes:
- It now **refuses without a signed copy**.
- It **approves the tenant**: `status = Approved`, landlord_verified_by/at, and `markFinalized()`. That locks Finalize and matches the dashboard's Rented Out rule.
- Its emails are wrapped in try/catch, because the number is already saved when they send.

The landlord `download-agreement` now serves `?type=inspection`, and `?inline=1` works for every type. The tenant download serves `?type=inspection` and supports `inline` too.

**Email:**
- The sentence "If anything doesn't match what you agreed with your landlord, let us know before you sign." was removed; step 1 now reads "Read the attached agreement carefully."
- The inspection step now asks the tenant to upload the completed form on the Agreement tab.
- A new line says the landlord will issue the agreement number after reviewing the signed copy.

Tested through the HTTP kernel, 31/31. Rolled-back transaction, `Mail::fake()`, probe files deleted. Applications 64/65 were reset inside the transaction and verified restored byte-for-byte afterwards, and the property status was restored.
- **Finalize and email:** finalize gives no number. The email has no removed sentence, no Agreement No. row, and contains the new line.
- **Card:** row order and states are as above. After a tenant date change the card shows "Changed by tenant / was …".
- **Move-in date:** a past date is rejected; another tenant gets 403; the date is locked once the number is issued.
- **Inspection report:** `.txt` rejected; PNG stored and viewable inline by the landlord and the tenant; another landlord gets 403.
- **Generate:** refused before the signed copy and without the checkbox. Once allowed, it generates the number with by = landlord, sets Approved and rented-out, and switching to the other tenant is then refused.
- **Tenant tab:** shows the number afterwards, with no Change button.

Both screens were screenshotted. `php -l` and `view:cache` pass.

**Existing data:** application 65 (property 2055) already carries `AGR-T408-261006-65`, generated by the old finalize-time rule, with no signed copy. It was left untouched.

| File | Change |
|---|---|
| [database/migrations/2026_10_06_000003_add_inspection_report_to_tenant_applications_table.php](database/migrations/2026_10_06_000003_add_inspection_report_to_tenant_applications_table.php) | New — three inspection-report columns |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | Finalize without number; `generateAgreementId()` needs signed copy + approves; download types/inline; `applicants()` selects new columns |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `changeMoveInDate()`, `uploadInspectionReport()`; download `type=inspection` + inline |
| [routes/web.php](routes/web.php) | `tenant.applications.move-in-date`, `tenant.applications.inspection-report` |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Move-in / Signed / Inspection rows, Generate button + modal |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Agreement tab: number text, inspection row, Change button, two modals |
| [resources/views/emails/tenants/agreement_sent.blade.php](resources/views/emails/tenants/agreement_sent.blade.php) | Sentence removed; inspection step + agreement-number line |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `inspection_report_uploaded_at` cast |
| [DB/deploy_2026_10_06.sql](DB/deploy_2026_10_06.sql) | Step 4: the three columns |

### 2026-10-06 — Tenant Agreement tab: Save button with confirmation, and Delete for own uploads

**Save.** The Agreement tab on `tenant/applications/{id}` now ends with a footer:
- A checklist: signed agreement (required), move-in inspection report (optional until move-in day), move-in date.
- Under it, a **Save** button (`POST tenant/applications/{id}/submit-agreement` → `PropertyApplyController::submitAgreement()`). It is disabled until the signed copy is uploaded, and the server refuses it too.
- Saving sets the new `tenant_applications.agreement_submitted_at`, logs "Tenant saved the agreement: …" in the communication thread, and shows a SweetAlert **"Saved!"** popup listing what was saved (flash key `agreement_saved`, shown once).
- The footer then shows "Saved {date}".
- Any later change resets it to "Not saved yet": re-uploading the signed copy, uploading the inspection report, changing the move-in date, or deleting an upload.
- Save sits on the left under the checklist on purpose: the floating notifications panel covers the bottom-right corner of the page.

**Delete.** The signed agreement and the inspection report each have a **Delete** button (`DELETE tenant/applications/{id}/uploads/{signed|inspection}` → `deleteUpload()`), with a SweetAlert confirmation.
- The file is removed from disk only if its path is inside this tenant's `tenants/{id}/AGREEMENT/` folder, and the column(s) are nulled.
- The agreement goes back to "not saved" and the deletion is logged.
- Allowed only until the agreement number is issued or the tenant accepted; after that the buttons are hidden and the server refuses.
- The landlord's own agreement file has no delete option.

Tested through the HTTP kernel. Rolled-back transactions; every probe file deleted; row 65 and the tenant's folder verified identical afterwards.
- **Save (14/14):** the bar and checklist render; Save is disabled and refused without the signed copy. Once the signed copy is in, Save works: `submitted_at` is set, the popup data is flashed and shown once, and the save is logged. A new upload or a move-in date change resets it, and a second Save lists the report.
- **Delete (15/15):**
  - Both Delete buttons render, and the bar is stacked. A bad type gives 404; another tenant is blocked and the file is kept.
  - Deleting the signed copy nulls the column, removes the file, unsaves the agreement, shows the toast and logs it. The report and the landlord's agreement are untouched (md5 checked), and the landlord card goes back to "Awaiting tenant".
  - Deleting the report clears all three columns. Deleting again gives a clear error.
  - Once an agreement number exists, delete is refused, the file is kept and no buttons are shown.

In headless Chrome, clicking Delete opens "Delete the signed agreement?" and does not submit; screenshotted. `php -l` and `view:cache` pass.

| File | Change |
|---|---|
| [database/migrations/2026_10_06_000004_add_agreement_submitted_at_to_tenant_applications_table.php](database/migrations/2026_10_06_000004_add_agreement_submitted_at_to_tenant_applications_table.php) | New — `agreement_submitted_at` |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `submitAgreement()`, `deleteUpload()`; move-in change and inspection upload clear `agreement_submitted_at` |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `uploadSignedAgreement()` clears `agreement_submitted_at` |
| [routes/web.php](routes/web.php) | `tenant.applications.submit-agreement`, `tenant.applications.delete-upload` |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Save footer + checklist + styles, Delete buttons, Saved popup and delete-confirm JS |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `agreement_submitted_at` cast |
| [DB/deploy_2026_10_06.sql](DB/deploy_2026_10_06.sql) | Step 5: `agreement_submitted_at` |

### 2026-10-06 — Landlord is emailed when the tenant uploads the signed agreement

`uploadSignedAgreement()` only saved the file and logged a Communication row, so landlords never got an email. It now sends **`LandlordSignedAgreementReceivedMail`** to the property owner after the upload is saved.
- **Email content:** the tenant name, application no., property, move-in date and upload time, plus a **Review & generate agreement number** button linking to `landlord.properties.applicants`.
- **Attachment:** the signed copy, as `Signed_Agreement_<application>.pdf`.
- **No tenant contact details** are included.
- **Mail failure:** caught and logged (application id + error only). The upload stays saved and the tenant still sees success. The success message now says the landlord was notified.

Tested (9/9; rolled back, probe files deleted, row 65 restored):
- **Fake mailer:** exactly one mail, to the landlord. The subject names the application; the attachment is the stored file; the body has the tenant, application, property and review link, with no unrendered Blade and no tenant email.
- **Real mailer pointed at an unreachable SMTP:** the upload is saved, the success flash is shown, and the failure is logged without email addresses.

Screenshotted the email.

Noticed, not fixed: the signed-copy filename is `signed_agreement_<YmdHis>.pdf`, so two uploads in the same second overwrite each other's path.

| File | Change |
|---|---|
| [app/Mail/LandlordSignedAgreementReceivedMail.php](app/Mail/LandlordSignedAgreementReceivedMail.php), [resources/views/emails/landlords/signed_agreement_received.blade.php](resources/views/emails/landlords/signed_agreement_received.blade.php) | New mailable + view |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `uploadSignedAgreement()` sends it (try/catch) |

### 2026-10-06 — Sidebar highlights the menu each application page belongs to

Single-application pages highlighted no sidebar item, or the wrong one, so users couldn't tell which menu leads back to them. Fixed in `layouts/partials/sidebar.blade.php`:
- **Tenant:** **My Applications** is now active on `tenant.applications.*` (one application, e.g. `tenant/applications/65?tab=agreement`) as well as on the list (`tenant.property_applications.*`).
- **Landlord:** **Dashboard** is now active on `landlord.applications.*`, `landlord.properties.applicants`, `landlord.background.*` and `landlord.financial.*`. These are the application, agreement, background-check and income-verification pages, all reached from the dashboard's "Applications Received".
  - The **Properties** tree no longer opens for `landlord.properties.applicants`. It used to, because of the `landlord.properties.*` route-name prefix, even though that page isn't reached from Properties.

Verified by rendering 11 pages through the HTTP kernel and reading the active sidebar items back (all 200):
- **Tenant:** single application and the applications list → My Applications; My Profile unchanged.
- **Landlord:** application agreement tab, applicants, background check, financial check and dashboard → Dashboard, with no tree open.
- **Properties pages:** My Properties and a property show page → Properties (unchanged).

Screenshotted both sidebars.

### 2026-10-06 — View documents on the page without downloading (tenant + landlord application pages)

New shared partial **`partials/document-preview`** (`@once`, included by `tenant/property_applications/show` and `landlord/applications/show`). Any element with `data-doc-preview="<inline url>"` opens a large modal:
- **PDFs** show in an embedded viewer; **images** are shown directly.
- **Word files**, which browsers can't render, get a "can't be shown, please download" message instead.
- **Footer:** Open in new tab, Download (shown when `data-doc-download` is set) and Close.
- **Optional attributes:** `data-doc-title`, and `data-doc-ext` for route URLs that don't end in an extension.
- **Fallbacks:** the link's own `href` stays, so Ctrl/middle-click and no-JS still work. The frame is cleared when the modal closes.

Wired on:
- **Tenant page:**
  - Agreement tab: **View** beside Download Agreement and Download Signed Agreement.
  - View Inspection Report now opens the modal.
  - The Communication tab's Download Agreement gets a View button.
  - Documents tab "View file" opens the modal.
- **Landlord page:**
  - Agreement tab: **View** beside Download Agreement and Download Signed Agreement, plus a new **Move-in Inspection Report** row (View + Download) so both pages show the same documents.
  - The Application Info documents table opens the modal, as do the Legal Agreement and Tenant Insurance links.

The inline URLs reuse `download-agreement?type=…&inline=1` on both sides, which already serve `inline`.

**Site-wide fix found while testing:** `.notif-chatbox` has `z-index: 1090`, above Bootstrap modals (1050), so the floating notifications panel covered the bottom-right buttons of **every** modal, including the Finalize modal's submit. Added `body.modal-open .notif-chatbox { z-index: 1030; }` to `custom-style.css`; it now goes under the backdrop while any modal is open.

Tested:
- **HTTP kernel** (6/6; rolled back, probe files deleted):
  - **Tenant page:** 200, the modal included once, and 14 preview links whose 13 unique URLs all return 200 `inline` (public asset files checked on disk).
  - **Landlord page:** 200 with 11 links, all inline. The landlord Inspection Report row renders.
- **Headless Chrome:**
  - **PDF:** the modal opens with the right title, the frame loaded with the file, and Download shown.
  - **Image:** shown in the image element, loaded, with the frame hidden.
  - **Word:** the fallback message is shown, with Download visible.
  - **Notifications panel:** `elementFromPoint` confirms Download, Open in new tab and Close are clickable and not covered; the panel computes to z-index 1030.

Headless Chrome doesn't paint its built-in PDF viewer in screenshots (the viewer area shows dark); the frame source and load were verified instead.

### 2026-10-06 — Applicants cards redesigned: compact layout, 14px text, readable colours

The cards on `landlord/properties/{property}/applicants` had grown to 11 equal-weight fact rows plus three stacked footer blocks. They were re-laid out with **every action, modal trigger and status kept** (JS hooks and `data-*` attributes unchanged):
- **Header:** photo, name, tenant ID + KYC tick, and the **application no. + status** (moved up from the first fact row).
- **Screening:** Background Check, Income Verification, Credit Score and Contact Consent as a **2×2 tile grid**.
- **Agreement:** shown only once the agreement has been sent or numbered.
  - A **4-step tracker**: Sent (date + 👁 opens the send record) → Signed (View) → Inspection (View) → Agreement (Issued / **Generate**). Each step is done / waiting / failed / ready / not started. The signed copy and inspection report open in the in-page `partials.document-preview`.
  - One meta line under it: agreement no., move-in date (+ "Changed by tenant", with the old date in its tooltip), and sign-by while unsigned.
- **Applied On** is still the last row of the body (standing rule).
- **Footer:** **Finalize** radio and **Profile** side by side. After a contact request, the tenant's mobile and email sit on one compact line, with the request date in its tooltip.

**Typography and colour:**
- Every text element on the card is **14px**; only the tenant name stays at the 16px heading size.
- Text uses brand navy `#1C2E4A`, with secondary text `#475569`.
- Links and the application no. use dark teal `#00695a`.
- Badges inside the card have their own tinted palette with dark text.
- Generate and Profile buttons get dark fills: the theme's `.btn-primary` / `.btn-info` are light teal with white text, which only reaches 2–3:1.

Tested:
- **HTTP kernel** (16/16, rolled back), in the live state and a full state (sent + signed + inspection + Generate ready):
  - Header app no., 4 tiles per card, and the step states. The two preview links and the send-record modal trigger are present.
  - Meta line with "Changed by tenant"; no agreement section on an unsent card; Applied On last.
  - Finalized and Finalize-trigger footers, with the trigger keeping all its data attributes; the contact line; every referenced modal still present.
- **Headless Chrome:** walked every visible text node on the cards. 54 compute to 14px plus the 2 names, and **0 fall below WCAG AA 4.5:1** against their real background (the first pass caught Generate at 2.0 and Profile at 3.0, both fixed). No element overflows its card at 1440px, and at a true 375px there is no page overflow.
- **Card height:** 667px in the full state, versus ~930px for the old layout in the same state.

Screenshotted.

### 2026-10-06 — Landlord "Prerequisites" tab → "Move-in Checklist"; landlord uploads only the tenant insurance

On `landlord/applications/{id}?tab=prerequisites` the landlord used to upload a "Legal Agreement" and "Tenant Insurance" (PDF, 2 MB) through one Save button. The Legal Agreement duplicated the agreement flow, which now covers it: agreement sent → tenant's signed copy → agreement number.

The tab is now **Move-in Checklist**: a table of **Item | Provided by | Status | Action**, with an "N of 4 complete" progress bar.
- **Signed Agreement** (Tenant): Uploaded + View, Awaiting tenant (due date), or Agreement not sent yet.
- **Agreement Number** (You): Issued + the number, or Ready to generate (link to the Agreement tab), or After the signed copy.
- **Move-in Inspection Report** (Tenant): Uploaded + View, or Not uploaded yet.
- **Tenant Insurance** (You): View + Remove, and an Upload / Replace form below the table. PDF or photo, 5 MB, file name shown on pick.
- **Legal Agreement**: the upload is **retired**. A file already uploaded there (applications 31 and 58) is still listed as "uploaded earlier", with View. The column and `Tenant\LandlordComplaintController`'s use of it as evidence are untouched.

All Views use the in-page document preview.

**Server side:**
- `uploadPrereqs()` now takes only `tenant_insurance_file` (`required|mimes:pdf,jpg,jpeg,png|max:5120`, readable messages) and redirects back to the tab.
- New `removeInsurance()` (`DELETE landlord/applications/{id}/insurance`, owner-only) nulls the column and deletes the file only inside that application's own `prereqs` folder.
- Both upload and removal are logged in the communication thread.

**Tenant side:** the tenant's Agreement tab shows a **Tenant Insurance → View Insurance** row ("Provided by your landlord") once uploaded.

Tested through the HTTP kernel, 15/15. Rolled back; probe files and the empty folder the probe created were removed; application 58's legacy files verified unchanged by md5.
- **Tab content:** the tab label is renamed; 65 shows 4 items, the progress text and no Legal Agreement input; 58 shows the legacy row, the uploaded insurance and the issued number.
- **Upload:** `.txt` rejected; an empty submit gives the "required" message; a PNG is saved, redirects back to the tab and is logged. The tab then shows View + Remove + Replace, and the tenant sees View Insurance.
- **Access:** another landlord gets 403 on both upload and remove, and the file is kept.
- **Remove:** nulls the column, deletes the file and logs it.

In headless Chrome the Replace button matches the input height (38px); screenshotted.

### 2026-10-06 — Tenant must accept an admin-managed consent before uploading the move-in inspection report

New `RequiredDocument::CONTEXT_TENANT_INSPECTION_REPORT` (`tenant_inspection_report`), managed like the other checklists at **admin/acknowledgement-details → Tenant → Inspection Report Consent** (add, edit, drag-reorder, activate/deactivate).
- **Default point (seeded only if the context is empty):** "I confirm that I have reviewed this Move-In Inspection Report and acknowledge the conditions, deficiencies, and existing damage documented above, including photographs and/or videos provided where applicable."
- **Tenant's "Upload Inspection Report" popup:** shows every active point as a required checkbox, and **Upload stays disabled until all are ticked**.
- **Server side:** `uploadInspectionReport()` runs `RequiredDocument::ensureAcknowledged()` first; a missing tick returns "Please tick the confirmation…" and saves nothing.
- **On a successful upload:** `persistAcknowledgments()` snapshots the exact wording onto the application (`required_document_acknowledgments`, morph to `TenantApplication`), once per upload.
  - `TenantApplication::latestInspectionConsent()` returns the latest batch.
  - The tenant's Agreement tab shows "You accepted the inspection confirmation on …".
  - The landlord's Move-in Checklist shows "Tenant accepted the inspection confirmation on …", with the accepted wording in the tooltip.
- **No active points:** the popup has no checkbox and the upload works as before.

**Also fixed — long consent text failed:** `required_documents.label` and the snapshot column `required_document_acknowledgments.label` were `varchar(191)`, while the admin form validated `max:255`. Any point of 192–255 characters gave a SQL error, and the new default (210 characters) couldn't even be seeded.
- Both columns are now `VARCHAR(500) NOT NULL`, via raw `MODIFY`, so collation and nullability are unchanged.
- The admin validator and the `maxlength` on the create/edit forms are now 500.
- The seed migration was renumbered to run after the widen.

Tested through the HTTP kernel, 13/13. Rolled back; probe files deleted; row 65 and the seeded item verified intact.
- **Admin:** the sub-tab lists the seeded point; create preselects the context; a 300+ character point now saves.
- **Tenant popup:** shows the checkbox with the admin text and Upload disabled.
- **Upload without a tick:** refused, with no file and no snapshot. **With a tick:** saved, with a snapshot equal to the admin wording and its id.
- **Display:** both pages show the accepted line.
- **Snapshot protection:** editing the admin wording afterwards does not change the saved snapshot. A re-upload adds a new snapshot and the latest batch is one row.
- **Deactivated point:** no checkbox, and the upload is accepted without ticking.

In headless Chrome, using the page's own JS: Upload disabled → tick → enabled → untick → disabled, and the checkbox is `required`. Screenshotted.

| File | Change |
|---|---|
| [database/migrations/2026_10_06_000005_widen_required_document_labels.php](database/migrations/2026_10_06_000005_widen_required_document_labels.php) | New — both `label` columns → 500 |
| [database/migrations/2026_10_06_000006_seed_tenant_inspection_report_consent.php](database/migrations/2026_10_06_000006_seed_tenant_inspection_report_consent.php) | New — default consent point, only if none exists |
| [app/Models/RequiredDocument.php](app/Models/RequiredDocument.php) | `CONTEXT_TENANT_INSPECTION_REPORT` |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `latestInspectionConsent()` |
| [app/Http/Controllers/Admin/RequiredDocumentController.php](app/Http/Controllers/Admin/RequiredDocumentController.php) | Context allowed; `$inspectionConsentDocs`; label `max:500` |
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php), [create.blade.php](resources/views/admin/required_documents/create.blade.php), [edit.blade.php](resources/views/admin/required_documents/edit.blade.php) | Sub-tab + pane, context option, label; `maxlength` 500 |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `show()` passes the items + latest consent; `uploadInspectionReport()` enforces and snapshots |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Checkboxes in the upload popup, Upload gating JS, accepted line |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Accepted line in the Move-in Checklist |
| [DB/deploy_2026_10_06.sql](DB/deploy_2026_10_06.sql) | Step 6: widen + default point (`WHERE NOT EXISTS`) |

### 2026-10-06 — Landlord is emailed when the tenant uploads the move-in inspection report

`uploadInspectionReport()` now sends **`LandlordInspectionReportReceivedMail`** to the property owner once the report is saved.
- **Email content:** the tenant name, application no., property, move-in date and upload time.
- **"The tenant confirmed:"** quotes the consent wording the tenant ticked with this upload (the snapshot from `ensureAcknowledged()`). The block is omitted when no consent points are active.
- **Button:** "Open Move-in Checklist" (`landlord/applications/{id}?tab=prerequisites`).
- **Attachment:** the report, as `Move_In_Inspection_Report_<application>.<ext>`.
- **No tenant contact details** are included.
- **Mail failure:** caught and logged (application id + error only). The upload stays saved, and the tenant's success message only says "notified by email" when the email actually went out.

Tested (10/10; rolled back, probe files deleted, row 65 and the consent item verified intact):
- **No tick:** the upload is refused and no email is sent.
- **With the tick:** exactly one email, to the landlord.
  - The subject names the application, and the attachment is the stored file with its extension.
  - The body has the tenant, application, property, the accepted confirmation and the checklist link, with no tenant email and no unrendered Blade.
  - The tenant flash says the landlord was notified.
- **Consent deactivated:** the email is still sent, without the confirmation block.
- **SMTP pointed at an unreachable host:** the upload is saved, success is shown, and the failure is logged without email addresses.

Screenshotted the email.

| File | Change |
|---|---|
| [app/Mail/LandlordInspectionReportReceivedMail.php](app/Mail/LandlordInspectionReportReceivedMail.php), [resources/views/emails/landlords/inspection_report_received.blade.php](resources/views/emails/landlords/inspection_report_received.blade.php) | New mailable + view |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `uploadInspectionReport()` sends it (try/catch) |

### 2026-10-06 — Communication tab commented out on the tenant application page

`tenant/applications/{id}` no longer shows the **Communication** tab, matching the landlord application page (commented out on 28-09). The page now has **Documents** and, once an agreement exists, **Agreement**. Done the same way as the landlord page:
- **Tab link:** inside a Blade comment.
- **Tab content:** wrapped in `@if (false) … @endif`, because the block already contains Blade comments, which don't nest. Flip it to `true` and restore the link to bring the tab back.
- **Old links:** `?tab=communication` (e.g. from older emails or notifications) falls back to Documents.

Nothing outside the block used the variables it defines (`$communications`, `$communicationClosed`, `$agreementGenerated`, …), which was checked before disabling it.

**Consequence:** the tenant can no longer reply to, accept or propose a move-in date from a communication thread. The current flow replaces that with **Change** on the Agreement tab's Final Move-in row, and the landlord-side propose/accept section was already disabled. The communication log still records events (uploads, date changes, saves), which landlord and admin can see.

Tested: rendered for applications 64 and 65 as their tenants with `tab=agreement`, `tab=communication` and no tab. All return 200 with tabs [documents, agreement], no Communication link or pane, and the right active pane (Agreement for `tab=agreement`, Documents otherwise). `view:cache` passes.

### 2026-10-07 — `tenant/properties`: every property as cards, rented ones hidden, new "My Rented Properties" tab

**Supersedes the 29-09 "latest 10 cards + View More table" layout.** The page is now cards only, in two tabs:

- **Available Properties** (default): every `approved` property, **newest first** (`created_at` DESC, then `id` DESC), 12 per page with Bootstrap 4 pagination. A property is left out once it is rented: `property_status = 'rented-out'` is already excluded by the `approved` filter, and the query also excludes any property with an application that is `Approved` **and** has an `agreement_id`. That is the same rule the landlord dashboard uses, so a property drops out even if its `property_status` was never moved (the 06-10 flow only sets `rented-out` when a move-in date exists).
- **My Rented Properties** (`?tab=rented`): properties this tenant rented (their own application `Approved` + `agreement_id`), any property status. Each card shows a "Rented · Move-in {date}" chip, the agreement number and a **View Agreement** button (`tenant.applications.show?tab=agreement`).

Both tabs show a count badge; the filters (postal code / BHK / price) keep the current tab. On phones the tab labels shorten to "Available" / "My Rented". The paginated table view (with its ratings column) was removed; `?view=table` is now ignored.

Tested through the HTTP kernel as tenant 1137: Available returns 200 with no table, the badge equals the 20 approved non-rented properties, page 1 lists them in exact newest-first order, all pages together equal the full list, and **none** of the 9 rented properties appears. Rented tab shows exactly the tenant's 4 rented properties, each with View Agreement; the renter can still open a rented property's detail page (200). Approved tenants with nothing rented see "You have not rented any property yet." (unapproved tenants are redirected by `tenant.approved`, as before). Screenshotted at 1440px; at a true 375px (iframe) no page overflow and 0 tab/card elements past the edge. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/PropertyController.php](app/Http/Controllers/Tenant/PropertyController.php) | `index()`: `available` / `rented` tabs, rented-exclusion rule, `paginate(12)` newest first, tab counts |
| [resources/views/tenant/properties/index.blade.php](resources/views/tenant/properties/index.blade.php) | Tabs, cards for all properties with pagination, rented chip + View Agreement; table view removed |

### 2026-10-07 — `landlord/properties`: rented-out properties in their own tab

`landlord/properties` now has two tabs over the same table: **My Properties** (default, everything not rented, any status) and **Rented Out** (`?tab=rented`). A property counts as rented when `property_status = 'rented-out'` **or** one of its applications is `Approved` with an `agreement_id` — the same rule as the tenant property list and the landlord dashboard. Both tabs are newest first (`created_at`, then `id`), 10 per page, with count badges.

The Rented Out tab adds a **Rented To** column: tenant name, agreement number and move-in date, from the renting application (eager-loaded only on that tab). Also fixed while there: the `rented-out` status badge now uses `badge-dark` (it fell through to grey), the **Edit** button is hidden for `rented-out` properties as it already was for `approved`, and the empty row's `colspan="6"` (table has 9 columns) now spans the full width with a tab-specific message.

Tested through the HTTP kernel for landlords 1142 (14 active / 5 rented), 1139 (2 / 1) and 1130 (7 / 0): every badge matches the DB, the active tab across all pages equals the non-rented properties in exact newest-first order, the rented tab lists exactly the rented ones with their agreement numbers, 1130's rented tab shows the empty message, no Edit button on rented rows, and a tenant gets 403. Screenshotted at 1440px; at a true 375px (iframe) no page overflow and the tabs fit. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyController.php](app/Http/Controllers/Landlord/PropertyController.php) | `index()`: `active` / `rented` tabs, rented rule, counts, renting application + tenant eager-loaded on the rented tab |
| [resources/views/landlord/properties/index.blade.php](resources/views/landlord/properties/index.blade.php) | Tabs; Rented To column; `rented-out` badge colour; Edit hidden for rented-out; colspan/empty message |

### 2026-10-07 — Landlord picks the cover image of a property

Every image preview on `landlord/properties/create` and every image (existing and newly added) on `landlord/properties/{id}/edit` has a **Set as Cover** button. The chosen image gets a green border, a "Cover Image" flag and a filled "Cover Image" button (`aria-pressed`). The first image is the cover by default. On edit the choice is saved with **Update**.

- **Storage:** new `property_images.is_cover` boolean. Backfill made each property's lowest-id image its cover (what `images->first()` already showed). Verified: 33 properties, exactly one cover each.
- **Everywhere else for free:** `Property::images()` now orders `is_cover DESC, id ASC`, so `images->first()` — tenant property cards, show pages, admin pages, the new-property email — is the cover with no view changes.
- **Form value:** one hidden `cover_image` input, `new:<upload index>` or `existing:<image id>`. `PropertyController::applyCoverChoice()` (used by `store()` and `update()`) applies it through `Property::setCoverImage()`, which ignores an id that isn't one of this property's images, then `ensureCoverImage()` guarantees exactly one cover. So a missing, tampered or stale value falls back to the first image instead of leaving zero or two covers.
- **Deleting the cover** (AJAX delete on the edit page) promotes the next image, server-side in `PropertyImageController::destroy()` and in the page's JS.
- **JS keeps the choice on the same picture** when an earlier preview is removed; removing the cover itself falls back to the first image (create) or the first existing image (edit). On edit, picking a fresh set of files resets a `new:` choice, since those previews are replaced.

Tested: `store()` end to end through the HTTP kernel with 5 real JPEGs + an agreement PDF (rolled-back transaction, `Mail::fake()`, all 30 files the probe wrote removed afterwards): `new:2` made the 3rd image (description "C") the only cover and `images->first()`; `new:99`, `existing:1` (another property's image), `garbage` and no value each fell back to the first image; a foreign image id is ignored by `setCoverImage()`; `existing:<id>` and `new:0` switch the cover on update; deleting the cover via the AJAX route returned 200 and left exactly one cover; the edit page renders the hidden input with the current cover and exactly one pressed button. In headless Chrome, driving the pages' own JS with real `File` objects: create 10/10 (default `new:0`, clicking the 3rd → `new:2` with one pressed button, removing an earlier image keeps `c.jpg` as cover at `new:1`, removing the cover → `new:0`, file input stays in sync, nothing overflows the container) and edit 9/9 (existing → existing, adding files keeps the existing choice, choosing a new image, removing before/at the cover). Screenshotted. `DB/deploy_2026_10_07.sql` run twice on a scratch copy of `property_images` with the column dropped: 0 errors, column and every row's `is_cover` identical to local. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_10_07_000000_add_is_cover_to_property_images_table.php](database/migrations/2026_10_07_000000_add_is_cover_to_property_images_table.php) | New — `is_cover` + backfill |
| [app/Models/PropertyImage.php](app/Models/PropertyImage.php) | `is_cover` fillable + boolean cast |
| [app/Models/Property.php](app/Models/Property.php) | `images()` ordered cover-first; `setCoverImage()`, `ensureCoverImage()` |
| [app/Http/Controllers/Landlord/PropertyController.php](app/Http/Controllers/Landlord/PropertyController.php) | `cover_image` rule in `store()`/`update()`; `applyCoverChoice()` |
| [app/Http/Controllers/Landlord/PropertyImageController.php](app/Http/Controllers/Landlord/PropertyImageController.php) | `destroy()` re-ensures a cover |
| [resources/views/landlord/properties/create.blade.php](resources/views/landlord/properties/create.blade.php) | Hint line, hidden input, Set as Cover button + flag in previews, cover-aware remove |
| [resources/views/landlord/properties/edit.blade.php](resources/views/landlord/properties/edit.blade.php) | Same for existing tiles and new previews (`window.propCover`); existing images get real `alt` |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.cover-flag`, `.cover-pick-btn`, `.is-cover` border |
| [DB/deploy_2026_10_07.sql](DB/deploy_2026_10_07.sql) | New — ALTER + backfill for the live server; run before uploading the PHP/Blade files |

### 2026-10-07 — Cover Image thumbnail column on the landlord and admin property lists

`landlord/properties` and `admin/properties` have a **Cover Image** column right after **Name (ID)**, showing the property's cover as a 60×60 thumbnail (`object-fit: cover`, rounded). Both pages already eager-load `images`, and `images()` is ordered cover-first, so the thumbnail is the landlord's chosen cover with no extra queries.

The markup is one shared partial, `partials/property-cover-thumb` (expects `$property`), styled by `.property-thumb` in `custom-style.css`. A grey box with a home icon sits underneath the image: it shows when a property has no images (`sr-only` "No cover image"), and when the image file is missing on disk, because the `<img>`'s `onerror` removes itself instead of leaving a broken-image icon. `alt` is "Cover image of {title}". The empty-state `colspan`s were bumped (landlord 10/11, admin 13).

Tested through the HTTP kernel: admin `?status=all` pages 1 and 2 and `?status=rented-out`, and landlord 1142 (both tabs), 1130 and 1139 (rented) — 22/22. On every row the column sits right after Name, the cell count equals the header count, and the thumbnail `src` is that property's `is_cover` image with `width="60"` and the right `alt`. The no-image branch was rendered via `Blade::render()` (no `<img>`, sr-only text). In headless Chrome every thumbnail measured exactly 60×60; covers whose file is missing on disk (properties 2034, 2037, 2047 — pre-existing missing uploads) render the home icon, not a broken image. Screenshotted both pages. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/partials/property-cover-thumb.blade.php](resources/views/partials/property-cover-thumb.blade.php) | New — 60×60 cover thumbnail with icon fallback |
| [resources/views/landlord/properties/index.blade.php](resources/views/landlord/properties/index.blade.php), [admin/properties/index.blade.php](resources/views/admin/properties/index.blade.php) | Cover Image `<th>`/`<td>` after Name (ID); colspan +1 |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.property-thumb` |

### 2026-10-07 — Admin and landlord property pages show the cover photo, like the tenant profile

`admin/properties/{property}` and `landlord/properties/{property}` now open their Property Information card with the same identity header the tenant profile uses: a 60×60 square **cover photo** (rounded corners, same size and shape as the list thumbnails — it was a 72px circle at first and was changed the same day), the property name and a caption ("Cover photo chosen by the landlord" for admin, "Your cover photo" for the landlord). It is one shared partial, `partials/property-identity` (expects `$property`, optional `$coverCaption`). The photo opens full size in the page's existing lightbox. With no images, or a cover whose file is missing on disk (checked server-side with `is_file`), it shows a grey home icon and "No cover photo uploaded" instead of a broken image. In the **Images** tab the cover image carries a green "Cover" flag (the shared `.cover-flag`). The header uses its own `.property-identity` class in `custom-style.css`, because the global phone rule turns `.d-flex.align-items-center` into a column.

Tested through the HTTP kernel as admin **and** as the owning landlord (18/18): property 2061 renders its `is_cover` image with the right `alt` and one Cover flag; 2047 (cover file missing on disk) shows the icon and still flags the cover in the Images tab; with all of 2061's images deleted inside a rolled-back transaction it shows the icon and no flag (images restored afterwards); another landlord gets 403 on both properties. Screenshotted both pages at 1440px; measured in headless Chrome after the change to square: the photo is 60×60 with a 6.4px radius on both `admin/properties/2061` and `landlord/properties/2054`.

**Pre-existing, not changed:** this page overflows horizontally on phones (`scrollWidth 679` at 375px, identical with the new header hidden). The Overview key/value `<table>`s aren't inside `.table-responsive`, and `custom-style.css` floors every `.table` at `min-width: 600px` under 768px. Wrapping them in `.table-responsive` is the fix.

| File | Change |
|---|---|
| [resources/views/partials/property-identity.blade.php](resources/views/partials/property-identity.blade.php) | New — cover photo + name header, icon fallback |
| [resources/views/admin/properties/show.blade.php](resources/views/admin/properties/show.blade.php), [landlord/properties/show.blade.php](resources/views/landlord/properties/show.blade.php) | Include the header in Property Information; "Cover" flag in the Images tab |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.property-identity`, `.property-identity-photo` (60×60, `border-radius: .4rem`) |

### 2026-10-07 — Cover thumbnails on the landlord dashboard

`landlord/dashboard` shows each property's 60×60 cover thumbnail in both places it lists properties: a new **Cover Image** column after **Property** in the Applications Received table (both the Available and Rented Out tabs), and beside the title in the **My Properties** card (`.dash-property-row`, thumbnail and title side by side).

The dashboard's queries are query-builder rows, not Eloquent models, so both selects gained a correlated subquery returning `cover_image_path` (`ORDER BY is_cover DESC, id ASC LIMIT 1` — the same order as `Property::images()`). `partials/property-cover-thumb` now accepts either `$property` (Eloquent) or `$coverPath` + `$coverTitle`.

Tested through the HTTP kernel for landlords 1142 (both tabs, `properties_page=2`, `available_page=2`), 1130 and 1139: every applications row and every My Properties row carries the right cover (compared against the DB), cell count equals header count. The earlier landlord/admin property-list probe re-ran 22/22 after the partial change. In headless Chrome every thumbnail is 60×60, properties whose cover file is missing on disk show the icon, and at 375px no My Properties element passes the edge. Screenshotted.

**Pre-existing, not changed:** the landlord dashboard overflows by 6px at 375px (`scrollWidth 381`, identical with thumbnails hidden). The cause is the navbar's user dropdown with a long name ("Suman Majumder (Landlord)").

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/LandlordDashboardController.php](app/Http/Controllers/Landlord/LandlordDashboardController.php) | `cover_image_path` subquery on `$myProperties` and the grouped applications query |
| [resources/views/landlord/dashboard.blade.php](resources/views/landlord/dashboard.blade.php) | Cover Image column; thumbnail in the My Properties rows |
| [resources/views/partials/property-cover-thumb.blade.php](resources/views/partials/property-cover-thumb.blade.php) | Accepts `$coverPath` + `$coverTitle` as well as `$property` |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.dash-property-row` |

### 2026-10-07 — Tenant's landlord moved to its own "Previous Landlord" tab

The **Current Landlord** block (name, mobile, email, address, and — for tenant/admin — the step 3 Reference Request status) moved out of Personal Info into its own **Previous Landlord** tab, right after Personal Info, on all three tenant-profile pages: `tenant/application/show`, `admin/tenant-applications/{profile}`, and the landlord's `landlord/applications/{id}?tab=tenant-profile` (a sub-tab there; `&sub=previous-landlord` opens it). From the new landlord's point of view the tenant's current landlord is their previous one, hence the name. No data or form changed — it is the same step 1 data.

The tab renders only when `$profile->rentedPropertyAnswer() === '1'`. A tenant who answered **No** to "Do you currently live in a rented property?" gets no tab. Their **Rental Status** (the answer, "Living in Canada For" and the remark) stays in Personal Info, as before; per the user, that block belongs only there. On the landlord page a `sub=previous-landlord` for a non-renter falls back to Personal. The block now lives in `partials/tenant-profile/previous-landlord`. The old markup in `personal-info` is commented out in place.

A first attempt misread the request as collecting a *new* previous-landlord record on step 1 (13 new columns, rules, form section). It was fully reverted before anything shipped: the migration was rolled back and its file deleted, the model/request/controller edits were undone, and the step 1 form file was never written.

Tested through the HTTP kernel for tenant 1169 (rents) and 1168 (answered No) on all three pages — 35/35: every page 200; the tab and pane render for 1169 and are absent for 1168; no "Current Landlord" block is left in Personal Info; Rental Status is still there on every page (with "Living in Canada For" for 1168); the landlord's name and `mailto:` are in the tab; Reference Request shows to tenant and admin but not the landlord; the `sub=` deep link opens or falls back correctly. Screenshotted the tenant page with the tab open. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/partials/tenant-profile/previous-landlord.blade.php](resources/views/partials/tenant-profile/previous-landlord.blade.php) | New — the landlord table, optional Reference Request row |
| [resources/views/partials/tenant-profile/personal-info.blade.php](resources/views/partials/tenant-profile/personal-info.blade.php) | Current Landlord block commented out (moved) |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php), [admin/tenant_applications/show.blade.php](resources/views/admin/tenant_applications/show.blade.php) | Previous Landlord tab + pane, only when renting |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Previous Landlord sub-tab (`$tpHasLandlord`), `previous-landlord` accepted by `?sub=` |

### 2026-10-07 — Tab strips stay on one row, with left/right arrows when they overflow

Adding the Previous Landlord sub-tab made the landlord application page's Tenant Profile strip (8 tabs) wrap onto a second line. Every `.nav-tabs` inside `.content-wrapper` on a `layouts.admin` page now stays on **one row at every width**. When the tabs don't fit, the strip scrolls sideways and **◀ / ▶ arrow buttons** appear at its ends. Each arrow is disabled at its own end. The active tab is scrolled into view on load and whenever a tab is shown. On touch screens the strip can also be swiped.

This is one global script, `public/admin/js/tab-scroller.js`, loaded in `layouts/admin.blade.php` (cache-busted with `filemtime`), plus `.tab-scroller` styles in `custom-style.css`. It applies to all 27 views with tab strips. Before this, strips only scrolled on phones (<768px) and wrapped above that.

Implementation notes:

- Each strip is wrapped in `<div class="tab-scroller">`. No stylesheet selector depends on a strip's direct parent or siblings, and Bootstrap's tab plugin finds panes by `href`, so the wrapper changes nothing else.
- The strip's own margins move onto the wrapper so the page doesn't shift. They're cleared on the strip with `setProperty(..., 'important')`, because Bootstrap spacing utilities (`mb-3`) are `!important`. A plain `style.marginBottom = 0` lost to `mb-3`, which doubled the margin and made the arrows 16px taller than the strip — caught by measuring.
- A strip inside a pane that is hidden at load (e.g. the landlord's sub-tabs) has zero width. A `ResizeObserver` re-measures it, and reveals its active tab, the first time it becomes visible.
- Arrows are `type="button"`, have `aria-label`s and `tabindex="-1"`: keyboard users already move between tabs, and the arrows only scroll.
- The scrollbar is hidden, since the arrows replace it.

Tested in headless Chrome against the real rendered pages at 1440 / 1024 / 768 / 375px — the landlord application page (both its outer strip and the 8-tab Tenant Profile strip), `tenant/application/show`, `admin/settings` (11 tabs) and `admin/acknowledgement-details` — 20/20. Every visible strip is on a single row; arrows show exactly when the strip overflows; ◀ is disabled at the start; ▶ actually scrolls the strip and enables ◀; ▶ is disabled at the end; no page overflows horizontally at any width. Arrow height equals strip height (measured). Screenshotted the start and end positions. `node --check`; `php artisan view:cache`.

| File | Change |
|---|---|
| [public/admin/js/tab-scroller.js](public/admin/js/tab-scroller.js) | New — wraps each tab strip, arrow buttons, overflow/end-state tracking, reveal-active |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.tab-scroller`, `.tab-scroller-arrow` (single-row, hidden scrollbar, arrows only while overflowing) |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Loads `tab-scroller.js` before the page scripts |

### 2026-10-07 — Landlord reference: 0–10 questions, no-login Reply page, OTP-confirmed, answered once

The reference email to a tenant's current landlord (sent when the tenant submits the profile, `sendLandlordFeedbackRequest()`) now follows the **"Old Landlord Email format with Questions"** PDF. The 4 Yes/No questions were replaced with the PDF's 8 questions, each with a `|0|1|…|10|` scale, plus "Is there anything else you feel we should know? (100 Char Text Box)". The email now has a **Reply** button, with the raw link under it as a fallback. Question wording is copied **verbatim from the PDF**, punctuation included; per the user, no extra scale captions. It lives in `LandlordReference::QUESTIONS`.

**Flow**

1. When the email is sent, a `landlord_references` row is created. The Reply link is `/landlord-reference/{token}`. The token is the request id plus the tenant id, encrypted with the app key (`Crypt::encryptString`) and made URL-safe (227 chars). It can't be forged or edited, and a token whose tenant id doesn't match its request is a 404. If the mail fails, the row is deleted.
2. The page needs no login. It shows the tenant's **name and Tenant ID**, then each question as eleven 0–10 radio chips, plus the 100-character comment.
3. **Submit** validates every answer (required, integer 0–10, comment ≤100) and keeps the answers in the session. A 6-digit code is then emailed (`LandlordReferenceOtpMail`) to **the address the request went to**, so only that inbox can complete it. Only a hash of the code is stored.
4. Entering the code saves the answers, `submitted_at` and the IP. The answers are never written before the code checks out. "Change my answers" goes back to the form with the answers still ticked.
5. Any later visit shows **"You have already replied"** with the submission date. A POST after submission is ignored.

**Limits**

- The code expires after 10 minutes.
- 5 wrong tries per code, after which even the right code is refused until a new one is sent.
- One resend per 60 s, and at most 5 codes per request.
- The page's POSTs use a named `landlord-reference` rate limiter (`AppServiceProvider`, 10/min per IP **per route**). A plain `throttle:N,1` was tried first and caught in testing: Laravel keys it per IP only, so every throttled route shares one counter, and a landlord reloading the page a few times got a 429 before entering the code.

**Who sees the answers:**
- **Admin:** the Previous Landlord tab on `admin/tenant-applications/{profile}` shows every score, the comment, the average and who submitted it (`showReferenceAnswers`).
- **Tenant:** sees only "Responded {date}" / "Awaiting the landlord's reply" under Reference Request.
- **Landlords on the platform:** see neither (unchanged).

Requests emailed before this change have no row, so no link.

**Tested** through the real HTTP kernel with a cookie-carrying client, in a rolled-back transaction with `Mail::fake()` — 28/28 + 5/5:
- **Sending and links:**
  - The sender creates the row and the mail. The mail has the Reply button whose token resolves to that row, all 8 PDF questions with the scale and the 100-char box, and no raw ids in the URL.
  - Garbage, tampered and tenant-mismatched tokens are each a 404.
- **Form and validation:**
  - The form is 200 without login, with the tenant's name and ID and 88 radios.
  - Missing answers, a rating of 11 and a 101-char comment are rejected with no code sent.
- **Code:**
  - A valid submit sends exactly one code, to the landlord's address. The code is stored hashed and the answers are not saved yet. A resend within 60 s is ignored.
  - A wrong code counts an attempt and shows "N attempts left". The right code saves the answers and comment and clears the code.
  - After 5 wrong codes the right one is refused. An expired code is refused. A fresh code after resubmitting is accepted.
- **After submitting:**
  - A second visit shows "already replied" with no form, and a later POST changes nothing.
  - "Change my answers" returns to the form with all 8 answers ticked.
- **Rate limit:** the 10/min limit is counted per route (`edit` capped while `submit` stays open).
- **Who sees what:** admin sees the answers and average (5.5/10); the tenant sees only "Responded"; the landlord view shows neither.
- **Visual:** the form, code and "already replied" states and the email were screenshotted. At a true 375px the page doesn't overflow and the chips are 40×40.
- **Deploy SQL:** `DB/deploy_2026_10_07.sql` step 2 was run twice on a scratch database; the columns are identical to local.

| File | Change |
|---|---|
| [database/migrations/2026_10_07_000002_create_landlord_references_table.php](database/migrations/2026_10_07_000002_create_landlord_references_table.php) | New table |
| [app/Models/LandlordReference.php](app/Models/LandlordReference.php) | New — `QUESTIONS` (PDF wording), encrypted `token()` / `fromToken()`, `replyUrl()`, `averageScore()`, OTP limits |
| [app/Http/Controllers/Frontend/LandlordReferenceController.php](app/Http/Controllers/Frontend/LandlordReferenceController.php) | New — `show` / `submit` / `resend` / `verify` / `edit` |
| [resources/views/frontend/landlord-reference.blade.php](resources/views/frontend/landlord-reference.blade.php) | New — public page (form / code / already replied), Bootstrap 5 like the other public pages |
| [app/Mail/LandlordReferenceOtpMail.php](app/Mail/LandlordReferenceOtpMail.php), [emails/landlords/reference_otp(_plain).blade.php](resources/views/emails/landlords/reference_otp.blade.php) | New — the code email |
| [app/Mail/LandlordTenantFeedbackRequestMail.php](app/Mail/LandlordTenantFeedbackRequestMail.php), [emails/landlords/tenant_feedback_request(_plain).blade.php](resources/views/emails/landlords/tenant_feedback_request.blade.php) | PDF questions + scale + Reply button; takes the `LandlordReference` |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `sendLandlordFeedbackRequest()` creates the row first, deletes it if the mail fails |
| [routes/web.php](routes/web.php) | `landlord-reference.*` (public; POSTs under `throttle:landlord-reference`) |
| [app/Providers/AppServiceProvider.php](app/Providers/AppServiceProvider.php) | `landlord-reference` rate limiter |
| [resources/views/partials/tenant-profile/previous-landlord.blade.php](resources/views/partials/tenant-profile/previous-landlord.blade.php), [admin/tenant_applications/show.blade.php](resources/views/admin/tenant_applications/show.blade.php) | Responded / awaiting status; admin-only answers block |
| [DB/deploy_2026_10_07.sql](DB/deploy_2026_10_07.sql) | Step 2: `CREATE TABLE IF NOT EXISTS landlord_references` |

### 2026-10-07 — Tenant profile picture on admin/tenant-applications

`admin/tenant-applications` has a **Photo** column between `#` and **Name(ID)**: the tenant's profile picture as a 48px circle (`.tenant-list-avatar` in `custom-style.css`). It uses `User::avatar_url`, which is already null when there is no avatar or the file is gone from disk. In that case, or if the image fails to load (`onerror`), it shows the existing `public/images/default-avatar.svg`. The `alt` says which one it is. No controller change was needed: `index()` already eager-loads `user`.

Also fixed: the empty-state row was `colspan="6"` on a table that had 7 columns; it now spans all 8.

Tested through the HTTP kernel as admin on page 1, page 2, the Approved and Pending filters and an empty filter — 10/10. Every row has the Photo column second, its `src` equals that tenant's `avatar_url` or the dummy (33 real photos, 4 dummies seen), and the cell count equals the header count. The empty row spans all 8 columns. In headless Chrome all 15 images on page 1 load (none broken) at 48×48. At a true 375px the page doesn't overflow. Screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/tenant_applications/index.blade.php](resources/views/admin/tenant_applications/index.blade.php) | Photo `<th>`/`<td>` with dummy-avatar fallback; empty-row `colspan` 6 → 8 |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.tenant-list-avatar` |

### 2026-10-07 — KYC status in the tenant's My Profile header

`tenant/application/show`'s header card (My Profile + Tenant ID) now shows the tenant's **KYC status** next to "Status: {profile}". When there is something to do, it also shows an action button. Until now the only signal was the small ⚠️ icon beside the navbar avatar. The KYC status comes from the same source as that icon: `$user->kycVerification`, the latest `tenant_kyc_verifications` row, passed from `TenantApplicationController@show` as `$kyc`.

| KYC | Badge | Button (→ `tenant.kyc.start`) |
|---|---|---|
| `approved` | green **KYC: Verified** | — |
| `pending_review` | blue **KYC: Under Review** | View Status |
| `pending` | yellow **KYC: In Progress** | Continue KYC |
| `rejected` | red **KYC: Rejected** | Try Again |
| `expired` / none, profile Approved | yellow **KYC: Not Verified** | Verify Now |
| none, profile not yet Approved | grey **KYC: After Profile Approval** (tooltip explains) | — |

Every button goes to `tenant.kyc.start`, because `KycController@start` already routes each unfinished state to its own page. The badges sit in a `.profile-status-group` flex row that wraps right-aligned on phones.

Tested through the HTTP kernel for all seven states above, each set up inside a rolled-back transaction on tenant 1169 (whose real KYC is `approved`; verified unchanged afterwards) — 7/7. Each state shows the right badge text, shows or omits the button as in the table, and links to `tenant.kyc.start`. Screenshotted for the real tenant ASR-TN-20261007-000024 (no KYC, profile Approved → "KYC: Not Verified" + Verify Now) at 1440px. At a true 375px the badges wrap with nothing past the edge and the page doesn't overflow.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `show()` passes `$kyc` |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | KYC badge + action button in the header |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.profile-status-group` |

### 2026-10-07 — Landlords reviewing an application also see the previous landlord's reference reply

Per the user, the reply from the tenant's previous landlord (the 8 answers out of 10, the comment, the average, and when and from which address it was submitted) now also shows in the **Previous Landlord** sub-tab of `landlord/applications/{id}?tab=tenant-profile`. Before this it was admin-only. This supersedes the "Landlords on the platform: see neither" line in the reference entry above. The tenant still sees only "Responded". The Reference Request row (when the email was sent) stays hidden from landlords, as before. Access is unchanged: `show()`'s owner check, so only the landlord of that property can open it.

The only change is `'showReferenceAnswers' => true` on the landlord view's `@include` of `partials/tenant-profile/previous-landlord`.

Tested on application 66 (tenant 1170, landlord 1142) — 6/6. With no reply the answers block is absent. With a reply (inside a rolled-back transaction) all 8 questions show with their scores, plus the comment and the average (8.8/10). The Reference Request row stays hidden. Another landlord gets 403, and the tenant still sees only "Responded". Screenshotted with tenant 1170's real submitted reply (average 4.8/10).

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | `showReferenceAnswers` on the Previous Landlord include |
| [resources/views/partials/tenant-profile/previous-landlord.blade.php](resources/views/partials/tenant-profile/previous-landlord.blade.php) | Doc comment: admin **and** landlord |

### 2026-10-07 — "Request Background Check" from the Tenant Profile → Background Check sub-tab

On `landlord/applications/{id}?tab=tenant-profile&sub=background`, a tenant with no background check used to show only **Open Background Check**, which didn't make clear that the check could be requested from there. When the check has **not been requested** (status is neither `pending` nor `checked`), the header now shows a primary **Request Background Check** button, and the empty-state text says what happens next. What the button does:

- If the landlord still has to accept the background-check terms (`RequiredDocument::needsAcknowledgment(..., CONTEXT_LANDLORD_BACKGROUND_CHECK)`), it opens the same terms popup the applicants page uses, built from `partials.required-documents-modal`. Accept stays disabled until every item is ticked. It posts to the existing `landlord.applications.background.acknowledge`, which re-validates the ticks, saves them and redirects to the background-check payment page.
- Otherwise it links straight to that payment page (`landlord.background.index`).

In progress (`pending`) still shows **Open Background Check**; completed still shows **View Payment Invoice**. `show()` now also passes `$bgAckItems` and `$bgNeedsAck`. No route or acknowledge logic changed.

Tested on application 66 (landlord 1142), inside rolled-back transactions — 11/11:
- **Not requested + terms pending:** the button opens the popup, and the popup's form targets this application's acknowledge route.
- **No ticks:** refused, nothing saved.
- **All ticked:** the terms are saved and the response redirects to the payment page, which shows "Pay … to Proceed". After that the button is a direct link to payment with no popup.
- **Other states:** in progress and completed show no Request button; another landlord can't acknowledge.
- **Browser** (the page's own Bootstrap copy): the popup opens, Accept is disabled until all are ticked, and Accept submits the ticked ids to `/landlord/applications/66/background-check/acknowledge`.

Screenshotted. Probe note: the acknowledge step was first tested by calling `auth()->login()` before each kernel request. That regenerates the session, so every POST got 419 — use `auth()->setUser()` with a cookie jar instead.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `show()` passes `$bgAckItems`, `$bgNeedsAck` |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Request Background Check button (popup or direct link); empty-state text; terms popup + form + Accept wiring at the end of the page scripts |

### 2026-10-07 — Finalize modal shows the tenant's requested move-in date

The **Finalize** modal on `landlord/properties/{property}/applicants` shows the move-in date the tenant asked for when applying under **Final move-in date agreed with the tenant**: "Tenant requested move-in: Mon, 12 Oct 2026". This is `tenant_applications.requested_move_in`, the same value as "Requested Move-in" in the application's Application Details. A **Use this date** link copies it into the field, and that also updates the sign-by `max`. If the requested date has already passed, it shows "(already passed)" and no link, because the field's `min` is today. With no requested date the box is hidden.

The modal is shared by every card, so each Finalize trigger carries `data-requested-move-in` (Y-m-d) and `data-requested-move-in-label`, and `useTrigger()` fills the box. `applicants()` now selects `ta.requested_move_in`.

Tested on property 2061 / application 66 (requested 2026-10-12):
- **Data:** the trigger's attribute matches the database.
- **Browser (the page's own JS):** the box reads "Tenant requested move-in: Mon, 12 Oct 2026". Use this date fills the field with 2026-10-12 and the sign-by max follows it.
- **Edge cases:** a past date shows "(already passed)" and hides the link; no date hides the box.
- **Visual:** screenshotted the modal.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `applicants()` selects `ta.requested_move_in` |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Trigger data attributes; requested-date box + Use this date under the move-in field; fill/copy JS |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.requested-move-in` |

### 2026-10-07 — Tenant's "Change" move-in date button commented out

Per the user, the **Change** button beside **Final Move-in** on the tenant's Agreement tab (`tenant/applications/{id}#agreement`) is commented out in place with a Blade comment, so it renders nothing. The row and the date itself still show. The `#changeMoveInModal` markup, `PropertyApplyController::changeMoveInDate()` and the `tenant.applications.move-in-date` route were left untouched, so restoring it is just removing the comment. With no button the modal can't be opened. The route still accepts a direct POST, under its existing rules.

Tested: rendered `tenant/applications/66?tab=agreement` as its tenant — 200, zero `#changeMoveInModal` triggers, the Final Move-in row and its date still shown, and no comment text leaked into the HTML. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Change button `@if` block wrapped in `{{-- --}}` |

### 2026-10-07 — Finalize choice locks once the finalized tenant uploads the signed agreement

On `landlord/properties/{property}/applicants`, **Finalize** is now also locked once the **finalized tenant has uploaded the signed agreement**. "Upload Signed Copy" on their Agreement tab sets `tenant_applications.signed_agreement_file`. From then on the landlord can't move the choice to another applicant. Every other card's Finalize button is disabled, with the reason as its tooltip. A direct POST to `landlord/applications/{id}/finalize` is refused, and the flash names the lock.

`finalizeLocked()` now delegates to a new `finalizeLockReason()`, which returns the message or null:
- **Approved / rented out** (unchanged): "A tenant has already been approved for this property."
- **New:** a finalized application on the property has `signed_agreement_file` → "The finalized tenant has uploaded the signed agreement, so the finalized tenant can no longer be changed."

The lock follows the file. If the tenant deletes the signed copy (allowed until the agreement number is issued), Finalize opens up again. The check runs inside the same `lockForUpdate` transaction as before, so two clicks still can't both win.

Tested on property 2061, with a second applicant created inside a rolled-back transaction (application 66 verified unchanged afterwards) — 7/7:
- Before the signed copy, the other tenant's Finalize is active.
- After it, that button is disabled with the signed-agreement tooltip, and 66 still shows "Finalized".
- A direct POST to finalize the other tenant is refused and 66 stays finalized; the flash names the signed-agreement lock.
- Removing the signed copy re-enables Finalize.
- An Approved application still locks with the approved message.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `finalizeLockReason()`; `finalizeLocked()` uses it; `applicants()` passes `$finalizeLockReason`; refusal flash uses the reason |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Disabled-Finalize tooltip shows `$finalizeLockReason` |

### 2026-10-07 — Tenant's Delete for the signed agreement commented out

Per the user, the **Delete** button on the **Signed Agreement File Sent** row of the tenant's Agreement tab (`tenant/applications/{id}#agreement`) is commented out in place with a Blade comment. View, Download Signed Agreement and **Re-upload Signed Copy** are unchanged, and re-uploading still replaces the copy. The move-in inspection report keeps its own Delete. The `tenant.applications.delete-upload` route and `deleteUpload()` are untouched (the inspection report still uses them), so a hand-made DELETE for `signed` is still accepted under its existing rules.

**Effect on the Finalize lock** (entry above): the tenant can no longer remove the signed copy from the UI, so once it's uploaded the landlord's Finalize choice stays locked. A re-upload keeps it locked.

Tested by rendering application 66's Agreement tab with a signed copy and an inspection report on record, inside a rolled-back transaction: 0 signed-agreement Delete forms, the inspection Delete still present (1), Download Signed Agreement and Re-upload present, and no comment text in the HTML.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Signed-agreement Delete `@if` block wrapped in `{{-- --}}` |

### 2026-10-07 — Finalize appears only after "Request for Contact info"

On `landlord/properties/{property}/applicants` the **Finalize** control on a tenant's card renders only once **Request for Contact info** has been done for that application (`contact_info_requested_at` set). Before that the card shows no Finalize control at all, and **Profile** takes the full width of the actions row. `finalizeTenant()` refuses it server-side too, with "Please use Request for Contact info for this tenant before finalizing them." The message has no apostrophe on purpose, because the layout's toast double-escapes it. The existing locks (rejected, approved / rented out, signed agreement uploaded) apply on top.

An application that is **already finalized** still shows its "Finalized" status whether or not contact was requested. It is a status, not an action. Application 66 is such a case: it was finalized before this rule existed.

Tested on property 2061 with a second applicant created inside a rolled-back transaction:
- Without a contact request there is no Finalize control, and the actions row holds only Profile.
- A direct POST to finalize is refused, and the flash shows the reason.
- After the contact request the Finalize button appears.
- Application 66 (finalized, no contact request) still shows "Finalized".

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `finalizeTenant()` refuses without `contact_info_requested_at` |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Finalize control behind `@elseif($row->contact_info_requested_at)` |

### 2026-10-07 — Generating the agreement ID emails the tenant, the landlord and every other applicant

When the landlord generates the agreement ID on the applicants page (`generateAgreementId()`), three kinds of email now go out. Each is sent on its own and logged if it fails, so one failure can't stop the others. The number is already saved, so a mail failure never 500s.

1. **Tenant** — `TenantAgreementFinalizedMail` (`emails.tenants.agreement_finalized`): "Your rental agreement is final - Agreement ID …". It includes the agreement ID in a highlighted box, property, application no., move-in date and a "View my agreement" button to the Agreement tab. It shows the landlord's name only, like the other tenant mails. Replies go to AssuredRent. This **replaces** the two mails this step used to send: the generic `ApplicationCommunicationMail` and the old "Check Your Final Agreement File" (`sendCongratulationEmail()`), which predated the finalize flow.
2. **Every other non-rejected applicant** for the property — the existing `property_rented_out` mail, now subject "Property rented out - your application was not accepted", with a body that says so. `notifyOtherApplicants()` now sends each mail separately and returns the count. It also had an address bug: `a ?? '' . b ?? '' …` chains, which by operator precedence produced only the street. The address is now street, city, province, postal. Their application **status is not changed**; this is email only.
3. **Landlord** — `LandlordAgreementFinalizedMail` (`emails.landlords.agreement_finalized`): "Final agreement {ID} - {tenant}". It lists the tenant name and Tenant ID, application no., property and move-in date, says how many other applicants were told, and links to the application.

The landlord's flash now says who was emailed. `generateAgreement()` (the older application-page path) still calls `notifyOtherApplicants()` and ignores the new return value.

Tested by driving the real `POST landlord/applications/66/generate-agreement-id` on property 2061, inside a rolled-back transaction with a temporary signed-agreement file (deleted afterwards). The test used two extra applicants, one Pending and one Rejected, and `mail.default = array` (`Mail::fake()` doesn't record raw `Mail::send(view, …)` sends) — 8/8:
- **Generation:** the ID was generated and the application set to Approved.
- **Count:** exactly **3** emails went out: tenant, the other applicant, landlord. The rejected applicant got nothing.
- **Tenant mail:** it carries the ID and "final", with no landlord email address.
- **Landlord mail:** it names the tenant and the ID, and says "the other 1 applicant".
- **Other applicant's mail:** it says "not been accepted", with their application no. and the full address.
- **Flash:** the landlord's flash confirms the emails.

Application 66 already had a real ID (`AGR-OYUB-261007-66`, generated before this change via the old mails); rollback restored it untouched. Both new emails were screenshotted.

| File | Change |
|---|---|
| [app/Mail/TenantAgreementFinalizedMail.php](app/Mail/TenantAgreementFinalizedMail.php), [emails/tenants/agreement_finalized.blade.php](resources/views/emails/tenants/agreement_finalized.blade.php) | New — tenant's "agreement is final" mail |
| [app/Mail/LandlordAgreementFinalizedMail.php](app/Mail/LandlordAgreementFinalizedMail.php), [emails/landlords/agreement_finalized.blade.php](resources/views/emails/landlords/agreement_finalized.blade.php) | New — landlord confirmation |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `generateAgreementId()` sends the three; `notifyOtherApplicants()` per-send try/catch, returns count, address fix |
| [resources/views/emails/property_applications/property_rented_out.blade.php](resources/views/emails/property_applications/property_rented_out.blade.php) | "rented out … your application has not been accepted" |

### 2026-10-09 — Reference "Relation" options are an admin-managed table, stored by id

The **Relation** dropdown on the tenant reference form (`tenant/application/step2`) was hardcoded in three places (the Blade, `TenantReferenceRequest`, and an unused `TenantReference::RELATIONS`), and saved the name as free text in `tenant_references.relation`. It now reads from a new **`relationships`** table (`name` unique, `sort_order`, `is_active`), managed at **admin → Reference Relations** (`admin/reference-relations`, `Admin\RelationshipController`). References store **`tenant_references.relation_id`** (FK, restrict on delete).

- **Admin:** add (blank sort order appends at the end), edit/rename, activate/deactivate. A relation used by any reference **cannot be deleted** (button disabled with a tooltip, server refuses too) — deactivate it instead. Renaming changes the name shown on every reference that uses it.
- **Tenant form:** posts `relation_id`; only active relations are listed, and validation is `exists:relationships,id` where `is_active = 1`, so an inactive, unknown or old text value is rejected.
- **Display:** every place that showed a reference's relation now uses `$ref->relation_name` (linked name, falling back to the legacy text): `partials/tenant-profile/references` (tenant profile + landlord Tenant Profile tab), `admin/tenant_applications/show`, `tenant/application/step2`, `landlord/tenants/application`. `User::tenantReferences()` eager-loads `relationship`.
- **Migration:** seeds the 10 previous options (same order as the old dropdown), backfills `relation_id` from the text case-insensitively — all 19 existing references mapped, 0 left null — and makes the legacy `relation` column nullable (raw `MODIFY`). It is no longer written.

Tested through the HTTP kernel in a rolled-back transaction, 28/28: admin index/edit, create (trimmed, appended sort order), case-insensitive duplicate and empty name rejected; step 2 lists options by id and hides inactive ones; inactive / unknown id / old `relation` text all rejected; a valid post stores `relation_id` with `relation` NULL; a rename shows on step 2, the tenant profile, admin tenant-application show and the landlord Tenant Profile tab; used relation not deletable, unused deleted; tenant → 403. `DB/deploy_2026_10_09.sql` run on a scratch copy of `tenant_references` in its pre-migration state: identical columns and identical `relation_id` on all 19 rows. `php artisan view:cache` compiles. Not screenshotted in a browser.

| File | Change |
|---|---|
| [database/migrations/2026_10_09_000000_create_relationships_table.php](database/migrations/2026_10_09_000000_create_relationships_table.php) | New table + seed + `relation_id` FK + backfill; `relation` → nullable |
| [app/Models/Relationship.php](app/Models/Relationship.php) | New model (`active`, `ordered` scopes) |
| [app/Models/TenantReference.php](app/Models/TenantReference.php) | `relation_id` fillable, `relationship()`, `relation_name` accessor; `RELATIONS` removed |
| [app/Http/Requests/TenantReferenceRequest.php](app/Http/Requests/TenantReferenceRequest.php) | `relation` rule → `relation_id` exists-active + messages |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `step2()` passes `$relationships` |
| [app/Http/Controllers/Admin/RelationshipController.php](app/Http/Controllers/Admin/RelationshipController.php), [resources/views/admin/relationships/](resources/views/admin/relationships/) | New admin CRUD |
| [routes/web.php](routes/web.php), [layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | `admin.relationships.*` routes; "Reference Relations" sidebar link |
| [app/Models/User.php](app/Models/User.php) | `tenantReferences()` eager-loads `relationship` |
| [resources/views/tenant/partials/reference-form.blade.php](resources/views/tenant/partials/reference-form.blade.php) + the four display views | Select by id; `relation_name` display |
| [DB/deploy_2026_10_09.sql](DB/deploy_2026_10_09.sql) | Live-server SQL; run before uploading the PHP/Blade files. The `ADD CONSTRAINT` line is not re-runnable — run the file once. |

### 2026-10-09 — Profile-submitted confirmation is an OK popup instead of a toast

After the final step (step 4) `storeStep4()` used to flash `success` → "Application submitted successfully! Awaiting admin approval." as the layout's top toast. It now flashes a dedicated `profile_submitted` key with **"Your profile has been created and is awaiting document verification and screening. You will be notified by email upon approval or rejection."**, and `tenant/application/show` shows it in a SweetAlert2 popup (success icon, title "Profile Submitted", **OK** button, not dismissible by clicking outside). A separate key is used so the layout's `session('success')` toast doesn't also fire.

Tested: rendered `tenant/application/show` through the HTTP kernel with the flash — popup script present with the exact message (JSON-encoded), OK button, no toast, SweetAlert loaded before it; without the flash, no popup. Screenshotted in headless Chrome (popup opens with the text and OK). `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `storeStep4()` flashes `profile_submitted` with the new text |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | SweetAlert popup when `session('profile_submitted')` is set |

### 2026-10-10 — KYC: name on the Didit-scanned ID is compared with the registered name

Didit only confirmed that the ID was real and the selfie matched it; nothing compared the name on the ID with the tenant's registered name. `App\Services\KycNameMatcher` now does, and records the result on the KYC row. It **only flags** — the admin still approves or rejects.

- **Where the ID name comes from:** `decision.id_verifications[0]` → `first_name`, `last_name`, `full_name`, `extra_fields.middle_name` (field names confirmed against the 15 saved Didit payloads). It is fetched **server-to-server** with `DiditKycService::getSession()` (now `timeout(15)`), never taken from the webhook body, because the webhook has no signature check.
- **Comparison:** both names are lower-cased, accent-stripped (`Str::ascii`), apostrophes dropped, hyphens/dots → spaces. The registered first + last name is compared against every word on the ID, so reversed order (`DAS TANMAY`), a middle name on only one side, `Josée`/`JOSEE`, `Jean-Luc`/`JEAN LUC` and `O'Brien`/`OBRIEN` all match.
  - **match:** first name and every word of the last name are on the ID.
  - **partial:** last name found, but the first name is a short form (`Bob`/`Robert`, `Alex`/`Alexandra` — small nickname list + 3-letter prefix), or a different first name, or only part of a double surname; also when the registered name has no first or last name.
  - **mismatch:** no word of the registered last name is on the ID.
  - **unavailable:** Didit returned no name.
- **New columns** on `tenant_kyc_verifications`: `id_first_name`, `id_last_name`, `id_full_name`, `name_match_status`, **`name_match_reason`** (the readable reason, NULL on a match) and `name_checked_at`.
- **When it runs:** in the webhook when Didit approves (status → `pending_review`), wrapped in try/catch so it can't fail the webhook; and on `admin/kyc-reviews/{id}` for any non-pending row not checked yet (older rows), where the saved webhook data is allowed as a fallback if the Didit API can't be reached (the reason then says so). **Check name again** (`POST admin/kyc-reviews/{kyc}/recheck-name`, `admin.kyc_reviews.recheck_name`) reruns it.
- **Admin page:** a **Name Check** card (registered name, name on ID, badge, reason, checked on). The **Approve** popup shows the result; on partial/mismatch it shows the reason and a required "I have checked the ID and the name difference is acceptable" checkbox, enforced server-side (`name_mismatch_ack`, `accepted`), and the popup reopens with the error if skipped. The **Reject** popup shows the reason with a **Use this as the reason** button that fills the textarea with tenant-facing wording.

Tested: `compare()` against 15 name pairs (exact, reversed, middle on either side, accent, hyphen, apostrophe, nickname, prefix, different first name, double surname, different last name, all different, missing last name, `Al`/`Ali`) plus the three payload shapes — 16/16. End to end through the HTTP kernel with `Mail::fake()` inside a rolled-back transaction — 17/17: the real Didit API returned the ID name for 10 rows (2 match / 2 partial / 6 mismatch / 4 unavailable; the mismatches were checked with masked names and are genuine — test tenants registered under other names than the scanned ID); the admin page checks an unchecked row and shows the card; approve without the checkbox on a mismatch is refused with the message and sends no mail, with it approves and mails; a matching row approves without it; recheck works and a tenant can't use it; a Didit "Approved" webhook sets `pending_review` and runs the check. No row was left checked after rollback. `DB/deploy_2026_10_10.sql` run twice on a scratch copy: 0 errors, columns identical to local. `php -l`, `view:cache`. **Not screenshotted in a browser.**

| File | Change |
|---|---|
| [database/migrations/2026_10_10_000000_add_name_match_to_tenant_kyc_verifications_table.php](database/migrations/2026_10_10_000000_add_name_match_to_tenant_kyc_verifications_table.php) | New — the six columns |
| [app/Services/KycNameMatcher.php](app/Services/KycNameMatcher.php) | New — fetch, extract, compare, save |
| [app/Services/DiditKycService.php](app/Services/DiditKycService.php) | `getSession()` timeout |
| [app/Models/TenantKycVerification.php](app/Models/TenantKycVerification.php) | New columns fillable; `name_checked_at` cast |
| [app/Http/Controllers/Tenant/KycController.php](app/Http/Controllers/Tenant/KycController.php) | Webhook runs the check on `pending_review` |
| [app/Http/Controllers/Admin/AdminKycReviewController.php](app/Http/Controllers/Admin/AdminKycReviewController.php) | `show()` lazy check; `recheckName()`; `approve()` requires the acknowledgement on partial/mismatch |
| [routes/web.php](routes/web.php) | `admin.kyc_reviews.recheck_name` |
| [resources/views/admin/kyc_reviews/show.blade.php](resources/views/admin/kyc_reviews/show.blade.php) | Name Check card; result in the Approve and Reject popups; reopen/fill JS |
| [DB/deploy_2026_10_10.sql](DB/deploy_2026_10_10.sql) | New — the ALTER for the live server; no data seed needed |

The name check still fetches the ID name from the Didit API rather than the webhook body, even now that the webhook is signature-checked (entry below).

### 2026-10-10 — Didit KYC webhook: signature verified (rollout mode first)

`POST api/kyc/webhook` accepted anything: `DiditKycService::verifyWebhookSignature()` existed but was never called, so anyone could post `{"status":"Declined"}` and reject a tenant's in-progress KYC, or `Approved` to push it to `pending_review`. The webhook now checks Didit's signature before reading the request, following [docs.didit.me/integration/webhooks](https://docs.didit.me/integration/webhooks):

1. `X-Timestamp` (Unix seconds) must be within **300 s** of now — older requests are treated as replays.
2. `X-Signature` = HMAC-SHA256 (hex) of the **raw body** with `DIDIT_WEBHOOK_SECRET`. Laravel gives the raw bytes (`$request->getContent()`), so this is the primary check.
3. Fallback `X-Signature-V2` = HMAC of the canonical JSON (keys sorted recursively, compact separators, unescaped slashes/Unicode, whole floats as integers, `{}` kept as an object).
4. `X-Signature-Simple` is **not** accepted: it signs only `timestamp:session_id:status:webhook_type`, not the decision.

Comparison is constant-time (`hash_equals`). The logic is `DiditKycService::verifyWebhook()` (replaces the dead `verifyWebhookSignature()`).

**Rollout switch — `DIDIT_WEBHOOK_ENFORCE` (`config('services.didit.webhook_enforce')`, default `false`):**
- `false`: a bad signature is logged as `Didit webhook signature FAILED (not enforced yet, still processed): <reason>` and the webhook is still processed, so nothing can break while it's confirmed against real Didit traffic.
- `true`: a bad signature returns **401** and changes nothing (`Didit webhook REJECTED: <reason>`).
- Every good one logs `Didit webhook signature OK` with which header matched. **Once the live log shows that line for real webhooks (and no FAILED lines from Didit's IP), set `DIDIT_WEBHOOK_ENFORCE=true` and run `php artisan config:cache`.**

Log hygiene, same change: the webhook no longer logs every header and the raw body (it held the tenant's ID data); "No session ID" logs only the payload's keys; the 500 no longer echoes the exception text. `DiditKycService`'s constructor no longer logs the first 10 characters of the API key on every request, and the unauthenticated `/debug-didit-config` route no longer prints that prefix either.

Tested through the HTTP kernel against the real route, inside a rolled-back transaction, with Didit's name-check API call faked — 17/18, the one failure being a test artefact (the router caches the controller, so swapping the secret mid-process had no effect; `verifyWebhook()` called directly with an empty secret returns `not configured`). With enforce on: a valid `X-Signature` → 200 and processed; `X-Signature-V2` alone, signed over a canonical form produced by **Python using Didit's documented algorithm** (unsorted keys, `Québec`, `a/b`, `100.0`, `{}`), → 200 — so PHP's canonical JSON matches byte for byte; wrong `X-Signature` + valid V2 falls back → 200; wrong signature, another secret, a body edited after signing, no signature headers, no timestamp, a 6-minute-old timestamp, Simple-only, and the old unsigned `{"status":"Approved"}` attack → all 401 with the row unchanged; a 4-minute-old timestamp → 200. With enforce off, a bad signature is still processed and logged. The log tail had the OK / REJECTED / FAILED lines and none of the body, headers or secret. The name-check suite re-ran 17/17. `php -l`; `route:list`.

**Not verified against a real Didit webhook** — Didit can't reach localhost, so no real one has ever hit this dev machine (the local log has none). That is exactly what the rollout mode is for.

| File | Change |
|---|---|
| [app/Services/DiditKycService.php](app/Services/DiditKycService.php) | `verifyWebhook()` + `canonicalJson()`; constructor log removed |
| [app/Http/Controllers/Tenant/KycController.php](app/Http/Controllers/Tenant/KycController.php) | `webhook()` verifies first (401 when enforced); header/body dumps removed |
| [config/services.php](config/services.php), [.env.example](.env.example) | `DIDIT_WEBHOOK_ENFORCE` (default false); Didit keys listed in the example |
| [routes/web.php](routes/web.php) | `/debug-didit-config`: API-key prefix removed, shows `webhook_enforce` |

### 2026-10-14 — KYC review page shows `pending_review` as "Pending"

`admin/kyc-reviews/{id}` printed the raw status, so a Didit-approved KYC waiting for admin read "Pending_review". The User Information **Status** row now shows **Pending** for `pending_review`; other statuses are unchanged (underscores become spaces, CSS capitalizes). Display only — the stored status, the Approve/Reject buttons and the index page's "Pending Review" tab are unchanged.

Tested: rendered `admin/kyc-reviews/37` through the HTTP kernel with the status set to each value inside a rolled-back transaction — `pending_review` → "Pending", `pending`/`approved`/`rejected` unchanged, all 200. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/admin/kyc_reviews/show.blade.php](resources/views/admin/kyc_reviews/show.blade.php) | Status row: `pending_review` → "Pending" |

### 2026-10-14 — Name and email locked on `/profile` once a tenant's KYC is approved

After admin approves a tenant's KYC (`admin/kyc-reviews/{id}` → Approve), the tenant's **First Name, Middle Name, Last Name and Email** on `/profile` are `disabled`, with a note: "Your identity has been verified (KYC approved), so your name and email can no longer be changed. Please contact support if any of them is wrong." Mobile, address, photo and password stay editable. Landlords, admins and tenants whose latest KYC isn't `approved` are unaffected.

Enforced server-side too: `ProfileController::identityLocked()` (tenant + latest `kycVerification` approved). When locked, `update()` drops the four fields from validation and never writes them, so a hand-made PATCH with a different name/email changes nothing. This is needed anyway, because disabled inputs aren't posted. It uses `isApproved()` directly rather than `User::hasApprovedKyc()`, which writes a `Log::info` on every call.

Tested (rolled-back transaction): KYC-approved tenant 1131 — page 200, all four inputs `disabled`, mobile editable, note shown; a PATCH posting changed name/email saved the other fields but left name/email unchanged, and a PATCH without the four fields succeeded. Non-approved tenant 1132 and a landlord — inputs editable, no note, a name change saves, and first/last name are still required. DB verified unchanged afterwards. `php -l`; `php artisan view:cache`. Not screenshotted in a browser.

| File | Change |
|---|---|
| [app/Http/Controllers/ProfileController.php](app/Http/Controllers/ProfileController.php) | `identityLocked()`; `edit()` passes `$identityLocked`; `update()` skips validating/writing name + email when locked |
| [resources/views/profile/edit.blade.php](resources/views/profile/edit.blade.php) | Lock note; `disabled` on the four inputs when locked |

### 2026-10-14 — Apply page: property name at 16px

On `tenant/properties/{property}/apply` the property name in the "Apply for: …" heading is now `font-size: 16px` (inline on its `.property-name` span; weight 900 from the global rule is unchanged). "Apply for:" and the ID badge keep their sizes. Tested: rendered the page through `PropertyApplyController@create` for property 2052 — the span carries the style; `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/create.blade.php](resources/views/tenant/property_applications/create.blade.php) | `style="font-size: 16px;"` on the heading's property-name span |

### 2026-10-14 — Admin dashboard: Background Check / Income Verification pills show pending requests

In **Admin – Landlord Dashboard** on `admin/dashboard`, the two purple pills "Background Check Requested {year}" and "Income verification Requested {year}" showed the year's total requests. They now show what is **still waiting to be processed**, with the year's total on a small line underneath ("of 34 requested in 2026"):

| Pill | Big number (pending) | Links to |
|---|---|---|
| Background Check Requested – Pending | `tenant_applications.landlord_background_check_status = 'pending'` (landlord paid, admin hasn't marked it checked) | `admin.background.pending.index` (was `admin.payments.index`) |
| Income Verification Requested – Pending | `income_verifications.status` in `pending` / `email_sent` / `in_progress`, not deleted | `admin.income_verifications.index` (unchanged) |

No controller change: both counts reuse `$tenantStats['backgroundCheckApprovalPending']` / `['incomeVerificationPending']`, already computed for the yellow tiles in the tenant section, so the two places can't disagree. Pending counts are **not year-bounded** (a request from last year that is still open is still pending); only the "of N requested" line is.

Tested: rendered `admin/dashboard` through the HTTP kernel as admin — 200; pills read 7 (of 34 in 2026) and 0 (of 36 in 2026), each equal to a direct DB count; links as above. `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | Two pills: pending count + label + "of N requested" line; background-check pill links to the pending queue; `.stat-pill-sub` style |

### 2026-10-14 — Admin dashboard: pending count shown in red while above 0

On the two purple pills ("Background – Pending", "Income Verification – Pending"; labels shortened by the user), the **number only** is now highlighted red while it is above 0, and back to plain white at 0. It is a red chip with white text (`.stat-pill-alert`: `#c62828` background, ~5.8:1 contrast) rather than red text, because red text on the `#8B7EC8` pill would be about 1.1:1 and unreadable. The label is unchanged.

Tested through the HTTP kernel: live data gave 7 → red, 0 → plain; inside a rolled-back transaction (background checks marked checked, one income verification set to `email_sent`) it flipped to 0 → plain, 1 → red; data verified restored. `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | Count wrapped in a `<span>` with `stat-pill-alert` when > 0; `.stat-pill-alert` style |

### 2026-10-14 — Same red pending number on the tenant section's yellow pills

The red-chip rule from the entry above now also applies to the two yellow pills in the tenant section, **Background Check Approval Pending** and **Income Verification Pending** (same `$tenantStats` values, same `.stat-pill-alert` class). White on `#c62828` reads fine on the yellow pill too. Tested the same way: live 7 → red / 0 → plain, and flipped inside a rolled-back transaction to 0 → plain / 1 → red, on both the purple and yellow pills. `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | Yellow pills' count wrapped in the conditional `stat-pill-alert` span |

### 2026-10-14 — Red pending number on the "Tenant KYC Pending" pill too

Same conditional `.stat-pill-alert` chip on the yellow **Tenant KYC Pending** pill (`$tenantStats['tenantKycPending']`, KYC rows in `pending_review`). Tested through the HTTP kernel: live 5 (= DB) → red; inside a rolled-back transaction with those rows set to approved → 0, plain; data verified restored (5). `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | Tenant KYC Pending count wrapped in the conditional `stat-pill-alert` span |

### 2026-10-14 — Move-in Checklist: landlord can view the blank inspection form

On `landlord/applications/{id}?tab=prerequisites`, the **Move-in Inspection Report** row's Action cell now has a **View Inspection Form** button that opens the blank form admin uploaded on **admin/acknowledgement-details → Move-in Inspection Form** (`MOVE_IN_INSPECTION_FILE`). It opens in the in-page document preview (`partials.document-preview`, already on this page), and its plain `href` opens a new tab on Ctrl/middle-click. It shows whether or not the tenant has uploaded their filled report; when they have, it sits next to the existing **View** for the report. With no form on disk (`Settings::moveInInspectionPath()` null) the button is hidden and the cell falls back to "—" as before.

`show()` passes `$inspectionFormUrl`, built the same way as the applicants page's `$inspectionUrl` (`Province::leaseFormUrl()`), but only when the file actually exists, so a stale setting never renders a broken link.

Tested through the HTTP kernel for application 59 as its owning landlord: 200, button present with the right URL (which returns 200 `application/pdf` over XAMPP); with the setting pointed at a missing file the button disappears (setting restored afterwards and verified); another landlord → 403. `php -l`; `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `show()` passes `$inspectionFormUrl` |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | "View Inspection Form" button in the Move-in Inspection Report row's Action cell |

### 2026-10-14 — "View Inspection Form" moved into the Move-in Checklist header

**Supersedes the placement in the entry above.** Per the user, the **View Inspection Form** button now sits in the Move-in Checklist card header, right after the title (the "N of 4 complete" text stays on the right), instead of in the Move-in Inspection Report row. The row is back to what it was: **View** for the tenant's report, or "—". Same `$inspectionFormUrl` (hidden when no form is on disk), same in-page preview.

Tested through the HTTP kernel for application 59 as its owning landlord: 200, the button renders directly after the header title and appears exactly once on the page; with the setting pointed at a missing file it is gone (setting restored and verified). `php artisan view:cache`. Not screenshotted; on phones the global `.d-flex.align-items-center` rule stacks the header, so the button drops under the title there.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Button moved from the Inspection Report row's Action cell to the checklist card header |

### 2026-10-14 — Flash messages show as a centred popup with an OK button

Every `session('success')` / `session('error')` flash on a `layouts.admin` page (all three panels) used to appear as the small top toast from `$.notify`. They now open a centred **SweetAlert2** popup (already loaded by the layout) — icon, "Success" / "Error" title, the message, and an **OK** button (theme navy). If one redirect flashes both, they show one after the other. The `notify.js` script include is left in place; nothing calls it any more.

The message is passed with `@json()` instead of being echoed inside a JS string, so apostrophes, quotes and `&` now render as typed (the old toast showed `tenant&#039;s`, which is why several flash messages were written without apostrophes). SweetAlert's `text` option renders plain text, so HTML in a message is shown literally, not run.

Not changed: `session('info')` / `session('warning')` flashes were never shown by the layout and still aren't (one view, `tenant/kyc/start`, renders its own); the inline AJAX toast on admin/acknowledgement-details' label saves (`leaseToast`) stays a toast, since it fires on every field save; and the 19 views that also render `session('success')` as an inline alert still do, as they did alongside the old toast.

Tested by rendering `admin/dashboard` through the HTTP kernel with both flashes set (success text containing `'`, `&`, `"` and `<b>`): no `$.notify` left, both pushed with correct JS escaping. Driven in headless Chrome: the success popup opens with title "Success", the text shown literally and an "OK" button, centred horizontally (711/711); OK opens the "Error" popup, whose OK starts the close. No notify toast appears, and the OK button is the topmost element at its point (SweetAlert sits at z-index 200000, above the notifications panel). `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | `$.notify` flash blocks → queued `Swal.fire` popups with OK, text via `@json()` |

### 2026-10-14 — Applicants cards: "Pending For Landlord Review" under the application number

On `landlord/properties/{property}/applicants`, each card header's application status badge now sits on its **own line under the application number** (`.applicant-appno` is a column now, was a wrapping row), and a `Pending` application reads **Pending For Landlord Review**. `Approved` / `Rejected` keep their wording; badge colours unchanged. Display only — the stored status is still `Pending`.

Tested through the HTTP kernel as the owner of property 2052: 200, both cards (ASR-PA-141026-000035, ASR-PA-121026-000033, both `Pending` in the DB) show "Pending For Landlord Review". Measured in headless Chrome at 1440px and 482px: on both cards the badge starts below the number, left-aligned with it, and stays inside the card. Screenshotted at 1440px. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | `.applicant-appno` → column; Pending badge text |

### 2026-10-14 — Applicants cards: Approved reads "Accepted and move-in inspection pending" until the report is in

Follow-up to the entry above. On `landlord/properties/{property}/applicants` the card's status badge now reads:

| Stored status | Badge |
|---|---|
| `Pending` | Pending For Landlord Review |
| `Approved`, no `inspection_report_file` yet | **Accepted and move-in inspection pending** |
| `Approved`, tenant has uploaded the move-in inspection report | **Accepted** |
| `Rejected` | Rejected (unchanged) |

Display only; badge colours unchanged. `applicants()` already selected `ta.inspection_report_file`, so no controller change. The badge in `.applicant-appno` now wraps (`white-space: normal`), because Bootstrap badges don't wrap by default and the long text would otherwise run past a narrow card.

Tested through the HTTP kernel as the owner of property 2052, states set inside a rolled-back transaction: live → both "Pending For Landlord Review"; one Approved without a report → "Accepted and move-in inspection pending", one Approved with a report → "Accepted"; Rejected → "Rejected". Applications 59 and 61 verified back to `Pending` / no report afterwards. Measured in headless Chrome at 1440px and 482px: the long badge wraps to two lines inside the card, no page overflow. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | `$statusLabel` per status/inspection report; badge wraps |

### 2026-10-14 — Same landlord status wording on the application page

The status badge in the header of `landlord/applications/{id}` (any tab) now uses the same wording as the applicants cards: **Pending For Landlord Review**, **Accepted and move-in inspection pending** (Approved, no move-in inspection report yet), **Accepted** (Approved, report uploaded), and Rejected unchanged. Badge colours unchanged; display only.

The rule moved into the model so the two pages can't drift: `TenantApplication::landlordStatusLabelFor($status, $hasInspectionReport)` (static, for the applicants page's query-builder rows) and `$application->landlordStatusLabel()`. The applicants card's inline `match` was replaced by the static call.

Tested through the HTTP kernel as the owner of application 61, states set inside a rolled-back transaction: live Pending, Approved without a report, Approved with a report and Rejected — the application page header and the applicants card showed the identical text in all four, with the right badge colour; 61 verified back to Pending / no report afterwards. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `landlordStatusLabelFor()` + `landlordStatusLabel()` |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Header status badge uses `landlordStatusLabel()` |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Card badge uses `landlordStatusLabelFor()` |

### 2026-10-14 — Finalize Tenant modal laid out in rows and columns

The **Finalize** modal on `landlord/properties/{property}/applicants` was one long single column that had to be scrolled. It is now `modal-lg` (800px) with a grid:

- Row 1: **Date of your in-person meeting** (`col-md-6`) | **Final move-in date** (`col-md-6`, with the "Tenant requested move-in / Use this date" box under it).
- Row 2: **Agreement / lease copy** choice + upload (`col-md-7`) | **Sign and upload by** date (`col-md-5`).
- The email note + View Move-in Inspection Form stays full width below.

Below `md` every field stacks full width as before. Markup only — field names, ids, validation, the per-card JS and the error-bag reopen are unchanged.

Tested: rendered the page through the HTTP kernel as the owner of property 2052 (200) and opened the modal with the page's own JS in headless Chrome. At 1440px: dialog 800px, meeting and move-in share a row, agreement and sign-by share the next row, no horizontal overflow, and the whole form fits without scrolling (screenshotted). At 482px all fields stack and nothing overflows. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Finalize modal: `modal-lg`, two `.row`s with `col-md-6/6` and `col-md-7/5` |

### 2026-10-14 — Finalize modal: file box above the "Upload the agreement" radio

Per the user, in the Finalize modal's agreement group the file input (with its "PDF or Word, up to 5 MB." hint) now sits **above** the "Upload the agreement" / "Change: upload a different agreement" radio instead of below it. Only the order changed; ids, the show/hide JS (`agreementUploadWrap` still appears only while that radio is selected) and validation are untouched. For a property that has its own agreement, the order is therefore: property option, (upload box when chosen), upload radio.

Tested on property 2052 (no property agreement, so upload is the only option) in headless Chrome with the page's own JS: the upload box is visible, sits above the radio, the radio is checked and the file input is required; the rest of the grid is unchanged, no overflow. Screenshotted. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | `#agreementUploadWrap` moved before the upload radio |

### 2026-10-14 — Finalize modal: second row split 6 / 6

The Finalize modal's second row (agreement choice | sign-by date) was `col-md-7` / `col-md-5`, so its columns didn't line up with the 6 / 6 date row above. Both are now `col-md-6`. Measured in headless Chrome at 1440px: the agreement column starts and is as wide as the meeting-date column, and the sign-by column lines up with the move-in column; at 482px everything still stacks; no overflow. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Agreement fieldset `col-md-7` → `col-md-6`; sign-by `col-md-5` → `col-md-6` |

### 2026-10-14 — Finalize modal shows the property's agreement even when its file is missing

The Finalize modal's "Agreement uploaded on this property" option only rendered when `propertyAgreementPath()` found the file on disk. On this dev machine **12 of the 20 properties with an agreement on record have no file** in `public/upload/properties/agreements/` (2033–2037 and 2046–2052; the DB rows appear to come from the live server without the uploads), so for those the option simply vanished and the landlord saw only "Upload the agreement".

Now, when the property has `agreement_file_path` set but the file isn't on disk, the modal shows that agreement (name) as an **unavailable** box with "This file can't be found on the server, so it can't be sent. Please upload the agreement instead." It is a note, not a radio, so it can't be chosen and the send/copy logic is unchanged; the server already refuses `agreement_source=property` when the file is missing. When the file exists, the normal selectable option is shown as before.

`applicants()` passes `$propertyAgreementMissing` (path set, file not found).

Tested through the HTTP kernel: property 2052 (file missing) — 200, no property radio, the unavailable box with `test_doc_2.pdf` and the message, upload labelled "Upload the agreement"; property 2038 (file present) — the selectable radio, no missing message, upload labelled "Change: upload a different agreement". `php -l`; `php artisan view:cache`.

**Not done:** creating placeholder PDFs at the 12 missing paths so the option becomes selectable locally — the step was blocked by the tool's permission check and is waiting on the user.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `applicants()` passes `$propertyAgreementMissing` |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Unavailable property-agreement box + `.agreement-option-missing` style |

### 2026-10-14 — Finalize modal: compact "view" badges for both files

The email note at the bottom of the Finalize modal had one large **View Move-in Inspection Form** button. It now has two small pill-style links instead (`.finalize-doc-link`, teal text on white, ~27px tall):

- **Agreement** — follows the chosen agreement option: the property's agreement, the one already sent to this tenant, or (for "Upload") the file just picked, opened from a local `blob:` URL so nothing is uploaded early. Hidden when there's nothing to show yet (Upload chosen, no file picked). The previous blob URL is revoked when a new file is picked.
- **Move-in Inspection Form** — the admin's blank form, shown when one is on disk (`$inspectionUrl`), as before.

The note's wording is unchanged; the links now also render when no inspection form exists (Agreement only). The selector is two classes deep because AdminLTE's `.alert a { color:#fff; text-decoration:underline }` otherwise turned the badge text white — the first screenshot showed empty pills.

Tested in headless Chrome with the page's own JS. Property 2052 (upload only): the Agreement badge is hidden until a file is picked, then points at a `blob:` URL; the inspection badge shows. With 2052's `agreement_file_path` pointed at 2038's existing file inside a rolled-back transaction (path verified restored): "property" is selected by default and the Agreement badge points at the property agreement; switching to Upload hides it, picking a file shows the blob link, switching back restores the property URL. Computed style: `rgb(0,105,90)` on white, no underline. The old button is gone. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Email note: big button → two `.finalize-doc-link` badges; `syncAgreementLink()` + file-pick blob URL in the Finalize JS; badge styles |

### 2026-10-14 — Applicants cards: Finalize and Profile buttons the same height

In each applicants card footer the **Finalize** control measured 35px and **Profile** 42px. Profile gets the theme `.btn` padding; Finalize has its own smaller padding, and its `height: 100%` stopped the flex row's `align-items: stretch` from evening them out. Both now have `min-height: 42px` (scoped to `.applicant-actions`), which also covers the disabled Finalize inside its tooltip `<span>` and the "Finalized" state.

Measured in headless Chrome on property 2052: Finalize trigger and Profile both 42px with the same top, at 1440px and 482px; with application 61 set to finalized inside a rolled-back transaction (verified back to NULL), the "Finalized" box is also 42px. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | `min-height: 42px` on `.finalize-radio` and `.applicant-profile-btn` inside `.applicant-actions` |

### 2026-10-14 — Finalize modal: "Upload the agreement" → "Upload Final Agreement Copy"

The Finalize modal's upload radio, shown when the property has no usable agreement of its own, now reads **Upload Final Agreement Copy**. When the property does have one, the radio still reads "Change: upload a different agreement". Text only. Tested: rendered property 2052's applicants page through the HTTP kernel — the label reads "Upload Final Agreement Copy" and the old text is gone. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Upload radio label text |

### 2026-10-14 — Finalize modal: meeting date can't be before the application date

In the Finalize modal, **Date of your in-person meeting with the tenant** now blocks every date before the day the tenant applied. Each Finalize trigger carries `data-applied-on` (Y-m-d), and the modal JS sets it as the date input's `min` (greying out the earlier days in the calendar), clears a stale earlier value, and shows "Can't be before the application date (14 Oct 2026)." under the field. Server-side, `finalizeTenant()` adds `after_or_equal:<applied date>` with the message "The in-person meeting date cannot be before the application date (14 Oct 2026)."

"Application date" is the same date the card's **Applied On** shows: `submitted_at` in the tenant's `submission_timezone` (falling back to `created_at`). It lives in `TenantApplication::appliedOnDateFor()` (static, for the applicants page's query-builder rows) and `$application->appliedOnDate()`, so the calendar and the validator can't disagree. The move-in and sign-by dates were already limited to today or later, which is never before the application date.

Tested: application 61 (applied 2026-10-14, Asia/Kolkata) through `finalizeTenant()` inside rolled-back transactions — 13 Oct rejected with the message, 14 and 15 Oct pass the meeting rule; 61 verified unchanged (not finalized, no meeting date). In headless Chrome with the page's own JS, opening the modal from each card sets `min` to that card's own date (2026-10-14 / 2026-10-13), shows the help text, and an earlier date fails `checkValidity()`. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `appliedOnDateFor()` + `appliedOnDate()` |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `applicants()` sets `$row->applied_on_ymd`; `finalizeTenant()` meeting-date `after_or_equal` rule + message |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | `data-applied-on(-label)` on the trigger; help text under the meeting date; JS sets `min` |

### 2026-10-14 — Applicants page: two cards per row

`landlord/properties/{property}/applicants` showed three applicant cards per row at ≥1200px (`col-12 col-md-6 col-xl-4`). It now shows **two per row** from `lg` (≥992px) up and one per row below (`col-12 col-lg-6`), so each card is wider (531px instead of ~350px at 1440). Card contents are unchanged.

Measured in headless Chrome on property 2052 (2 applicants) and 2032 (4 applicants): 2 per row at 1440 and 1024 (rows of 2 / 2+2), 1 per row at 482; no element past a card's edge and no page overflow at any width. Screenshotted at 1440. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Card column `col-12 col-md-6 col-xl-4` → `col-12 col-lg-6` |

### 2026-10-14 — Pages opened from a notification no longer sit behind the loader

Reported as "opening a page from a notification takes a very long time". The server was not the problem: `tenant/applications/61` builds in ~50–220ms warm (29 queries, ~60ms of DB), the dashboard in ~60ms. The time was the **global page loader** (`#app-loader`, `layouts/partials/custom-script`), for three reasons:

1. **It got stuck on same-page links.** The capture-phase click handler showed the loader for any link without a `target`. Notification links like `…/tenant/applications/61#agreement`, clicked while already on that application, only change the `#hash` — no navigation, so nothing ever hid the loader again. Now the handler skips same-document links (same origin + path + query, differs only by hash), modified/middle clicks, `download`, `data-toggle` and `data-doc-preview` links, and `javascript:`/`mailto:`/`tel:`.
2. **It waited for everything.** The loader hid only at `readyState === 'complete'`, i.e. after every image, CDN script, font and iframe. It now hides at `'interactive'` (the HTML is parsed and the page usable), and on `pageshow` (a back/forward-cache restore used to bring the page back with the loader on). Any loader that is shown now clears itself after **10s** as a last-resort safety.
3. **The script crashed on `landlord/applications/{id}`.** That page loads its own jQuery **slim** build, which has no AJAX methods, so `$(document).ajaxStart(...)` threw `TypeError` and everything after it in the script never ran there. Guarded with `jQuery.fn.ajaxStart`.

And, since a same-page notification link now just changes the hash, the hash **opens the tab it names**: on `hashchange` and on first load, `openHashTab()` clicks `a[data-toggle="tab"][href="#<hash>"]` if it exists and isn't already active. It is a real `click()`, not `jQuery(...).tab('show')`, so it works on the landlord page too, whose tabs run on that page's own Bootstrap copy. This also fixes the landlord notification `…/landlord/applications/{id}#agreement`, which used to open the default Documents tab (that page only read `?tab=`).

Tested in headless Chrome against the real rendered tenant and landlord application pages (application 61), 6 scenarios × 6 checks, all passing: loader hidden after load; with `#agreement` the Agreement tab opens on load; a same-page `#agreement` / `#documents` link keeps the loader hidden and switches the tab; a link to another page still shows the loader; the safety timeout hides it after 10s. The landlord page now reports no JS errors apart from the cross-origin "Script error." from its CDN scripts (it previously threw the `ajaxStart` TypeError). Server timings measured through the HTTP kernel. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/layouts/partials/custom-script.blade.php](resources/views/layouts/partials/custom-script.blade.php) | Loader: hide at `interactive` + `pageshow`, 10s safety, skip same-page/hash and non-navigating clicks, `ajaxStart` guard for jQuery slim; `openHashTab()` on load and `hashchange` |

Still true and unchanged: `landlord/applications/show` loading a second jQuery (slim) + Popper + Bootstrap from CDNs is the underlying problem behind (3) — noted in the 2026-09-26 entry; untangling it is its own job.

### 2026-10-14 — Tenant application page: new "Move-in" tab

`tenant/applications/{id}` has a third tab, **Move-in** (`#movein`, `?tab=movein`), next to Agreement. It is shown whenever the Agreement tab is, i.e. once the landlord has sent the agreement. The move-in rows moved out of the Agreement table into it, in this order: **Meeting with Landlord**, **Final Move-in**, **Move-in Inspection Report** (with its upload / re-upload / view / delete actions and the consent line), and **Tenant Insurance** (only when the landlord uploaded one). The Agreement tab keeps Agreement Number, Agreement File Received, Signed Agreement File Sent, Sign & Upload By and Agreement Date, plus its Save footer and checklist, which still lists the inspection report. Rows were moved, not rewritten, so markup and actions are identical.

- `PropertyApplyController` redirects back to the tab the action belongs to: `uploadInspectionReport()` and `changeMoveInDate()` → `tab=movein`; `deleteUpload()` → `movein` for the inspection report, `agreement` for the signed copy.
- A `?tab=agreement` / `?tab=movein` link on an application with no agreement yet now falls back to Documents instead of an empty page.
- `#movein` in the URL opens the tab (the global `openHashTab()` from the loader fix above).

Tested through the HTTP kernel as application 61's tenant: no tab / `agreement` / `movein` each return 200 with tabs `[documents, agreement, movein]` and the right one active. The Move-in pane holds Meeting, Final Move-in and Inspection Report (61 has no insurance) plus the upload button. Agreement Number and Signed Agreement are only in the Agreement pane, and none of the moved rows is left there. Application 30, a KYC-approved tenant with no agreement, with `?tab=movein`: no Move-in tab, Documents active. In headless Chrome: clicking Move-in shows the pane; loading with `#movein` opens it; no page overflow. Screenshotted. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Move-in tab + pane (rows moved from Agreement); tab fallback when no agreement |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | Inspection-report / move-in-date redirects → `tab=movein`; `deleteUpload()` tab by type |

### 2026-10-14 — Applicants card tracker: Inspection after Agreement

The agreement tracker on `landlord/properties/{property}/applicants` cards now reads **Sent → Signed → Agreement → Inspection** (was Sent → Signed → Inspection → Agreement), matching the flow: the move-in inspection follows the agreement number. The Inspection step's state follows that too. It shows **waiting / "pending" only once the agreement number is issued**; before that it is "—" (not started). If the tenant has already uploaded the report it is "done" with View, whatever the order. The steps were moved, not rewritten.

Tested through the HTTP kernel on property 2052 / application 61, states set inside a rolled-back transaction:

| State | Tracker |
|---|---|
| live (sent, not signed) | Sent ✓ → Signed due 18 Oct → Agreement — → Inspection — |
| agreement issued | Sent ✓ → Signed View → Agreement Issued → Inspection pending |
| report uploaded | … → Inspection View (done) |

61 verified back to no agreement number / Pending. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Agreement and Inspection `<li>` swapped; `$inspState` / "pending" keyed on `agreement_id` |

### 2026-10-14 — Tenant application page: Agreement / Move-in tabs red until their upload is done

On `tenant/applications/{id}` the **Agreement** tab is red (text, icon, and the border when it's the open tab) until the tenant uploads the signed agreement (`signed_agreement_file`). The **Move-in** tab is red until the move-in inspection report is uploaded (`inspection_report_file`). Once the file is in, the tab goes back to the normal tab colours. Each red tab also carries `sr-only` text ("signed agreement not uploaded yet" / "inspection report not uploaded yet"), so the state isn't conveyed by colour alone. Class `.tab-pending`, styled in the page's own `<style>` block (`#c62828`, ~5.6:1 on white).

Tested through the HTTP kernel as application 61's tenant, states set inside a rolled-back transaction: nothing uploaded → both red; signed copy only → Agreement normal, Move-in red; both uploaded → both normal. 61 was verified back to no files. In headless Chrome the red state computes to `rgb(198,40,40)` (with a red border on the active Agreement tab), and the done state falls back to the theme colours. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | `tab-pending` + sr-only text on the two tabs; `.tab-pending` style |

### 2026-10-14 — Move-in tab gets the inspection / move-in-date checklist and its own Save

On `tenant/applications/{id}`, the Agreement tab's footer checklist had three lines: signed agreement, move-in inspection report, move-in date. The last two moved to a new footer on the **Move-in** tab, with a **Save** button of its own. The Agreement tab keeps the "Signed agreement …" line and its Save.

- **Move-in Save** posts to the same `tenant.applications.submit-agreement` route with `section=movein`. `submitAgreement()` (now takes `Request`) then also requires the inspection report ("Please upload the move-in inspection report before saving.") and redirects back to `tab=movein`. If the signed copy is missing it says "Please upload your signed agreement on the Agreement tab first." The button is disabled until both files are in, with a tooltip saying which one is missing.
- It is the **same save** (`agreement_submitted_at`, same communication-log line, same "Saved!" popup), so either tab's Save marks the application saved. Uploading or deleting the inspection report already clears `agreement_submitted_at`, so a Saved badge never outlives a later change. No new column.
- The Move-in footer shows "Saved {date}" / "Not saved yet" only once the report exists.

Tested by rendering the page and calling `submitAgreement()` for application 61, inside a rolled-back transaction with probe files (deleted afterwards; 61 verified back to no files and not saved):

| State | Agreement tab | Move-in tab |
|---|---|---|
| Rendered markup | only the signed-agreement line | the inspection and move-in-date lines, plus the hidden `section=movein` |
| Nothing uploaded | Save disabled | Save disabled; a forced post is refused with the signed-copy message and returns to `tab=movein` |
| Signed copy only | Save enabled; posting saves and returns to `tab=agreement` | Save disabled; a forced post is refused with the inspection message |
| Both uploaded | Save enabled | Save enabled; posting saves and returns to `tab=movein` |

`php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Inspection/move-in-date lines moved from the Agreement footer to a new Move-in footer with Save (`section=movein`) |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `submitAgreement(Request …)`: `section=movein` requires the inspection report and returns to `tab=movein` |

### 2026-10-14 — Agreement tab Save is one-shot until the signed copy is re-uploaded

On `tenant/applications/{id}` → Agreement, **Save** is now disabled once the agreement has been saved (`agreement_submitted_at` set). Its tooltip reads "Already saved. Re-upload the signed copy to save again." Re-uploading the signed copy (`uploadSignedAgreement()`, which already clears `agreement_submitted_at`) opens it again. Server-side, `submitAgreement()` refuses an Agreement-tab save when the agreement is already saved: "Your agreement is already saved. Re-upload the signed copy if you need to save it again." The Move-in tab's Save (`section=movein`) is not affected.

Tested on application 61 inside a rolled-back transaction, with `Mail::fake()` and the real `uploadSignedAgreement()`. Signed and not saved → Save enabled; saving works; then Save is disabled with the tooltip, and a forced post is refused. A real re-upload clears the saved state → Save enabled again → saving works. Afterwards 61's real signed copy and saved time were verified unchanged, and the re-upload's file was deleted, so the tenant folder matches before. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Agreement Save disabled when already saved, with tooltip |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `submitAgreement()` refuses a repeat Agreement-tab save |

### 2026-10-14 — Upload Inspection Report popup: file input above the consent checkbox

In the tenant's **Upload Inspection Report** popup (`#uploadInspectionReportModal` on `tenant/applications/{id}`), the "Filled-in move-in inspection report" file input and its hint now come **first**, and the admin-managed consent checkbox(es) with their label sit **below** it (was checkbox first). Only the order and two margins changed; the `required` checkboxes, the Upload-disabled-until-ticked JS and the server-side `ensureAcknowledged()` are untouched.

Tested in headless Chrome with the page's own JS on application 61: the file input sits above the consent block, Upload starts disabled and enables once the box is ticked. Screenshotted. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Inspection modal: file `form-group` moved above the consent `fieldset` |

### 2026-10-14 — Accepted-tenant email says "Application accepted" (flow already in place, re-verified)

When the landlord generates the agreement ID, `generateAgreementId()` already emails the accepted tenant (with the ID), every other non-rejected applicant ("Property rented out - your application was not accepted"), and the landlord. That was built on 2026-10-07. For application 61 (AGR-TP8M-261014-61, generated 14 Oct 08:18) the log shows no mail failure, so those emails went out over SMTP.

Per the user's wording, the tenant's email now leads with success:

- The subject changed from "Your rental agreement is final - Agreement ID …" to **"Application accepted - Agreement ID …"**.
- A green **"✔ Success — your application has been accepted."** banner sits at the top of the body, above the existing agreement-ID box, property, application no. and move-in date.

Nothing else changed: recipients, the other applicants' "rented out" mail and the landlord mail are as before.

Tested by running the real `generateAgreementId()` for application 61 inside a rolled-back transaction, with its agreement ID cleared first and `mail.default = array`:

- The ID was generated and the status set to Approved, with exactly 3 emails.
- **Accepted tenant:** "Application accepted - Agreement ID AGR-…", with the banner and the ID.
- **Other applicant (59, Pending):** "Property rented out - your application was not accepted".
- **Landlord:** "Final agreement AGR-… - Tanmay Das".

After rollback, 61 is back to AGR-TP8M-261014-61 / Approved and property 2052 is still `rented-out`. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Mail/TenantAgreementFinalizedMail.php](app/Mail/TenantAgreementFinalizedMail.php) | Subject "Application accepted - Agreement ID …" |
| [resources/views/emails/tenants/agreement_finalized.blade.php](resources/views/emails/tenants/agreement_finalized.blade.php) | Success banner at the top |

### 2026-10-14 — "Agreement Date" is the day the agreement number was generated

The **Agreement Date** row on the tenant, landlord and admin application pages read `tenant_applications.agreement_date`, which only the older approve flow ever set, so every application numbered through the current flow showed "—". `issueAgreementNumber()` now sets `agreement_date` to today when it generates the number (only if it is still empty, so a date set by the older flow is kept). Because every page and email already reads that column, none of them needed changing.

Existing rows were backfilled by a new data migration: rows with an agreement number, no `agreement_date`, and an `agreement_generated_at` get `DATE(agreement_generated_at)`. On this database that was 2 rows: application 60 (2026-10-13) and 61 (2026-10-14). The 8 rows that already had a date were not touched. `down()` is a deliberate no-op, since the filled rows can't be told apart afterwards.

Tested: ran the migration (via `--path`). Application 61 now reads **14 Oct 2026** on `tenant/applications/61`, `landlord/applications/61` and `admin/applications/61`. The real `generateAgreementId()` was run with 61's number and date cleared, inside a rolled-back transaction with `mail.default = array`: it set `agreement_date` = today alongside the new number. 61 was verified back to AGR-TP8M-261014-61 / 2026-10-14 afterwards. `php -l`; `php artisan view:cache`. `DB/deploy_2026_10_14.sql` holds the same UPDATE for the live server; it wasn't executed separately here, since the migration ran the identical statement.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `issueAgreementNumber()` sets `agreement_date` when empty |
| [database/migrations/2026_10_14_000000_backfill_agreement_date_from_generated_at.php](database/migrations/2026_10_14_000000_backfill_agreement_date_from_generated_at.php) | New — backfill from `agreement_generated_at` |
| [DB/deploy_2026_10_14.sql](DB/deploy_2026_10_14.sql) | New — the same UPDATE for the live server (re-runnable) |

### 2026-10-14 — Tenant can't leave the application page with an unsaved upload

On `tenant/applications/{id}`, once the tenant has uploaded the signed agreement and hasn't pressed **Save** (`signed_agreement_file` set, `agreement_submitted_at` empty — a later inspection-report upload also clears it), leaving the page is blocked:

- **Any link on the page** (sidebar, navbar, notifications, Back to Properties…) is stopped. A "Please save first" popup appears: "You have uploaded a document that is not saved yet. Press Save before leaving this page.", with OK only, not dismissible by clicking outside. OK opens the tab that needs saving and scrolls to and focuses its Save button. That is **Move-in** when an inspection report is on file (either Save covers both, so the most recent upload's tab), otherwise **Agreement**.
- **Everything else** (refresh, Back, closing the tab, typing a URL, the navbar's logout form) gets the browser's own "Leave site?" prompt via `beforeunload`. Browsers don't allow a custom popup there. If the tenant chooses to stay, the global loader the layout showed is cleared after 600ms.
- **Not blocked:** tab switches, same-page `#hash` links, document previews, downloads, new-tab/modified clicks, and this page's own forms (uploads, Save, delete — including the delete form's programmatic `form.submit()` after its confirm dialog). Those reload this same page.
- **Never traps the tenant:** the guard is only rendered while Save can actually be pressed. With an inspection report but no signed copy (Save disabled), there is no guard.

The link handler runs in the **window capture** phase and stops propagation, so the global loader's document-level click handler never shows a loader for a navigation that isn't happening.

Tested through the HTTP kernel on application 61, inside rolled-back transactions; 61 was verified back to saved with its signed copy:

| State | Guard |
|---|---|
| saved | no guard script |
| unsaved, signed only | guard, target Agreement |
| + inspection report | target Move-in |
| inspection but no signed copy | no guard |

In headless Chrome on the unsaved render:

- **Blocked:** a sidebar link click is stopped (URL unchanged, no loader), the "Please save first" popup opens, and OK switches to the Agreement tab with focus on its Save. A synthetic `beforeunload` is cancelled (prompt).
- **Not blocked:** tab switching still works. After one of the page's own forms submits (not prevented), `beforeunload` is no longer cancelled; a prevented submit doesn't count.
- **Loader:** it is cleared after a stay.

`php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | `$unsavedDoc` + leave guard script (link intercept + popup, `beforeunload`, own-form allowance) |

### 2026-10-14 — Agreement and Move-in tabs have separate "saved" states

Reported: uploading the inspection report on the **Move-in** tab re-enabled the **Agreement** tab's Save. Both tabs' Save shared `agreement_submitted_at`, which the inspection upload cleared. The Move-in tab now has its own column, **`tenant_applications.movein_submitted_at`** (nullable timestamp, after `agreement_submitted_at`):

| Action | Clears |
|---|---|
| Signed copy re-upload / delete | `agreement_submitted_at` only |
| Inspection report upload / delete | `movein_submitted_at` only |
| Move-in date change | `movein_submitted_at` only |

- `submitAgreement()` sets the saved column for the tab it was posted from. The Move-in Save is now **one-shot** like the Agreement one: disabled once saved, with the tooltip "Already saved. Re-upload the inspection report to save again." A repeat post is refused with "Your move-in details are already saved. …".
- The communication-log line and the "Saved!" popup list only what that tab saved: "Signed agreement uploaded" for Agreement; "Move-in inspection report uploaded" + "Move-in date" for Move-in.
- The leave-page guard targets **Agreement** while it is unsaved, otherwise **Move-in** while an inspection report is unsaved (and a signed copy exists, so Save can be pressed).
- The migration backfills `movein_submitted_at = agreement_submitted_at` where one save already covered an inspection report. On this database that was 0 rows: application 61's Agreement save had already been cleared by the inspection upload under the old logic, so its tenant needs to press Agreement **Save** once more.

Tested with the real save/upload methods on application 61, inside a rolled-back transaction with `Mail::fake()`. The probe's 2 uploaded files were deleted afterwards; the folder and row match before.

| Step | Agreement saved | Move-in saved | Agreement Save | Move-in Save | Guard |
|---|---|---|---|---|---|
| start | n | n | enabled | enabled | agreement |
| save Agreement | Y | n | disabled | enabled | movein |
| save Move-in | Y | Y | disabled | disabled | none |
| forced Move-in save | refused | | | | |
| re-upload inspection | **Y** | n | disabled | enabled | movein |
| save Move-in → re-upload signed | n | **Y** | enabled | disabled | agreement |

Migration run (`--path`); `php -l`; `php artisan view:cache`. `DB/deploy_2026_10_14.sql` gained step 2 (the ALTER + backfill) for the live server.

| File | Change |
|---|---|
| [database/migrations/2026_10_14_000001_add_movein_submitted_at_to_tenant_applications_table.php](database/migrations/2026_10_14_000001_add_movein_submitted_at_to_tenant_applications_table.php) | New — `movein_submitted_at` + backfill |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `movein_submitted_at` cast |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `submitAgreement()` per-tab saved column + one-shot Move-in; inspection upload / move-in date change / `deleteUpload()` clear only their tab's column |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Move-in badge/Save read `movein_submitted_at`; guard per tab |
| [DB/deploy_2026_10_14.sql](DB/deploy_2026_10_14.sql) | Step 2: `ADD COLUMN IF NOT EXISTS movein_submitted_at` + backfill |

### 2026-10-14 — Landlord emails go out on Save, not on upload

The two landlord emails about the tenant's agreement documents were sent the moment a file was uploaded. They now go out only when the tenant presses **Save** on the matching tab:

| Tenant action | Before | Now |
|---|---|---|
| Upload / re-upload signed copy | `LandlordSignedAgreementReceivedMail` sent | no email; flash "Signed agreement uploaded. Press Save to send it to your landlord." |
| Upload / re-upload inspection report | `LandlordInspectionReportReceivedMail` sent | no email; flash "Inspection report uploaded. Press Save to send it to your landlord." |
| **Agreement tab Save** | — | `LandlordSignedAgreementReceivedMail` (signed copy attached) |
| **Move-in tab Save** | — | `LandlordInspectionReportReceivedMail` (report attached, plus the consent wording the tenant accepted, read from `latestInspectionConsent()` — the snapshot saved at upload) |

Both are sent from `submitAgreement()` after the save is stored. A mail failure is logged (application id + error only) and never undoes the save. When the email goes out, the "Saved!" popup gains a line "Your landlord has been notified by email". Since each Save is one-shot until the file is re-uploaded, the landlord gets one email per saved upload, not one per click.

Tested with `Mail::fake()` and the real upload/save methods on application 61, inside a rolled-back transaction. Uploading the signed copy and the inspection report sent **0** landlord emails. Agreement Save sent 1 signed-agreement email; Move-in Save sent 1 inspection email. A forced repeat save was refused and sent nothing. Both emails went to the property's landlord. Each had its attachment (file on disk), and the inspection email carried the 1 consent line. The 2 probe files were deleted; 61's row and folder are unchanged. `php -l` on both controllers.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `submitAgreement()` sends the tab's landlord email; `uploadInspectionReport()` no longer does |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `uploadSignedAgreement()` no longer emails; success message points to Save |

### 2026-10-14 — "View Inspection Form" moved from the Move-in Checklist header to the landlord sidebar

Per the user, the **View Inspection Form** button added earlier the same day to the Move-in Checklist card header on `landlord/applications/{id}` was removed. The blank move-in inspection form is now a **Move-in Inspection Form** link in the landlord sidebar, under **Helpful**, after Sample Forms. It opens the admin's file (`MOVE_IN_INSPECTION_FILE`, via `Province::leaseFormUrl()`) in a new tab and is rendered only while `Settings::moveInInspectionPath()` finds the file on disk. The landlord therefore has it on every page, not just one application. `show()` no longer builds `$inspectionFormUrl`, which only fed the removed button. The Finalize modal's own "Move-in Inspection Form" badge is unchanged.

Tested through the HTTP kernel:

- **Landlord:** the dashboard and `landlord/applications/61` show the link under Helpful → Sample Forms, and the application page no longer has the header button. The link URL returns 200 `application/pdf` over XAMPP.
- **Other roles:** the tenant and admin sidebars don't show it.
- **Missing file:** with the setting pointed at a missing file the link disappears; the setting was restored and verified.

`php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | "Move-in Inspection Form" under Helpful (landlord), only when the file exists |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Header button removed |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `show()` no longer passes `$inspectionFormUrl` |

### 2026-10-14 — Move-in Checklist: tenant insurance uploads inside its own row

On `landlord/applications/{id}?tab=prerequisites`, the **Tenant Insurance** row used to say "see below", and the upload form sat as a separate block under the table. The upload is now in the row itself:

- **Not uploaded:** the Status cell shows "Upload required" followed on the same line by a compact file input and an **Upload** button, with the "PDF or photo (JPG/PNG), up to 5 MB…" hint underneath. The Action cell shows "—".
- **Uploaded:** Status reads "Uploaded". The Action cell has **View** (in-page preview, like the other rows), **Replace**, and the existing **Remove**. Replace is a button-styled label for a hidden file input; picking a file submits straight away.

Both forms post to the existing `landlord.applications.upload-prereqs` route with the same `tenant_insurance_file` field, so validation, storage and the `?tab=prerequisites` redirect are unchanged. The old form under the table was removed. Nothing shows for a rejected application, as before.

Tested through the HTTP kernel as application 61's landlord:

- **Before upload:** the row holds the in-row form and "Upload required", and the old form is gone.
- **Upload:** the real `uploadPrereqs()` inside a rolled-back transaction succeeded and redirected to `tab=prerequisites`. The row then showed Uploaded, View, Replace and Remove, with no upload form.
- **Clean-up:** the probe's uploaded file and the `prereqs` folder it created under `public/upload/applications/1158/2052/` were deleted, and 61 is back to no insurance.

In headless Chrome:

- **1440px:** the badge and the file input share a line, with no page overflow.
- **482px:** the row wraps, still with no overflow.
- **Replace:** picking a file triggers the form submit.

Screenshotted. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Insurance upload moved into the row; View/Replace/Remove in the Action cell; old form removed; `.insurance-inline*` styles; Replace auto-submit |

### 2026-10-14 — Tenant Insurance: Remove button commented out

Per the user, the **Remove** (delete) button in the Move-in Checklist's Tenant Insurance row on `landlord/applications/{id}` is commented out in place with a Blade comment. **View** and **Replace** stay, and Replace still swaps the file. The `landlord.applications.remove-insurance` route and `removeInsurance()` are untouched, so a hand-made DELETE is still handled under its existing rules, and restoring the button is just removing the comment.

Tested: rendered application 61's checklist with an insurance file set inside a rolled-back transaction. The row has View and Replace and no Remove button, and no comment text leaked into the HTML. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Insurance Remove form wrapped in `{{-- --}}` |

### 2026-10-14 — Tenant application page and tenant notification use the "Accepted …" wording

The landlord-side status wording now also shows to the tenant. It comes from the same `TenantApplication::landlordStatusLabelFor()` / `landlordStatusLabel()` helpers, so the two sides can't drift.

- **Header badge on `tenant/applications/{id}`:** Pending → **Pending For Landlord Review**; Approved → **Accepted and move-in inspection pending** until the move-in inspection report is uploaded, then **Accepted**; Rejected unchanged. Badge colours unchanged.
- **Navbar bell / notification panel (`NotificationFeed::tenant()`):** an approved application's notification is titled with the same label, its message reads "Your application for … was accepted — upload your move-in inspection report" while the report is missing, and it links to `#movein` in that case. Rejected notifications are unchanged. The notification **key is unchanged** (`app:{id}:approved`), so anything the tenant already dismissed stays dismissed.

Tested through the HTTP kernel as application 61's tenant, states set inside a rolled-back transaction (61 verified back to Approved with its report):

| State | Badge | Notification |
|---|---|---|
| Approved + report | Accepted | "Accepted", plain link |
| Approved, no report | Accepted and move-in inspection pending | same title + "upload your move-in inspection report", link `#movein` |
| Pending | Pending For Landlord Review | none (as before) |
| Rejected | Rejected | "Application rejected" (unchanged) |

`php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Header badge uses `landlordStatusLabel()` |
| [app/Services/NotificationFeed.php](app/Services/NotificationFeed.php) | Tenant "application decided" notification: accepted wording, inspection prompt, `#movein` link |

### 2026-10-14 — Consolidated deploy SQL for 10-10-26 → 14-10-26

`DB/deploy_2026_10_10_to_2026_10_14.sql` carries every database change in that window, in migration order. It replaces running `deploy_2026_10_10.sql` and `deploy_2026_10_14.sql` separately; both are left in place as the record.

1. `2026_10_10_000000` — the six KYC name-check columns on `tenant_kyc_verifications`.
2. `2026_10_14_000000` — backfill `tenant_applications.agreement_date` from `agreement_generated_at`.
3. `2026_10_14_000001` — `tenant_applications.movein_submitted_at` + backfill.

Every statement is re-runnable (`ADD COLUMN IF NOT EXISTS`, `WHERE … IS NULL`), so it is harmless if the 10-10 part already went out. It is written for MariaDB; on MySQL 8 the `IF NOT EXISTS` on the ADD COLUMN lines must be removed.

Tested on a scratch database holding copies of both tables, rolled back to the pre-10-10 state (the 6 KYC columns and `movein_submitted_at` dropped, 60/61's `agreement_date` nulled). The file ran twice, 4 statements, 0 errors both times. Both tables came out identical to local in column name, type, nullability, default and position. Data matched on 34 of 35 rows; the only difference is application 61's `movein_submitted_at`, which locally was set by a real Move-in Save (08:39) while the backfill takes the Agreement save time (08:38) — expected. The scratch database was dropped.

| File | Change |
|---|---|
| [DB/deploy_2026_10_10_to_2026_10_14.sql](DB/deploy_2026_10_10_to_2026_10_14.sql) | New — all three migrations' SQL, re-runnable |

### 2026-10-19 — admin/tenant-applications: Pending / Approved / Incomplete tabs

The status dropdown (All / Pending / Approved / Rejected) on `admin/tenant-applications` was replaced by two tabs, **Pending** (default) and **Approved**, each with a count badge, filtering on `tenant_profiles.status`. `?tab=approved` opens the Approved tab; any other value falls back to Pending. Pagination keeps the tab (`withQueryString()`). The empty row reads "No {tab} applications found."

A third tab, **Incomplete** (`?tab=incomplete`, grey badge), was added the same day for profiles with status `Incomplete` (2 today). **Still not shown:** `Rejected` profiles (0 today) — reachable before via the dropdown; add a tab if needed. While any `Incomplete` profile exists, the Incomplete tab's text and icon are red (`.tab-alert`, `#c62828`, same red as the tenant page's `.tab-pending`; red border when active) with `sr-only` "(needs attention)"; at 0 it falls back to normal tab colours. Tested: live (2) → red on every tab; all Incomplete set to Pending inside a rolled-back transaction → not red; restored to 2.

Tested through the HTTP kernel as admin: default and `?tab=pending` → Pending active, 3 rows, all Pending; `?tab=approved` → 15 + 7 rows over two pages, all Approved (= 22 in the DB); `?tab=incomplete` → 2 rows, all Incomplete (= DB); `?tab=nonsense` → Pending; no dropdown left; all 200, nothing in `laravel.log`. `php -l`.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/TenantProfileApprovalController.php](app/Http/Controllers/Admin/TenantProfileApprovalController.php) | `index()`: `tab` → status filter, per-tab counts |
| [resources/views/admin/tenant_applications/index.blade.php](resources/views/admin/tenant_applications/index.blade.php) | Dropdown → `nav-tabs` with count badges; empty-row text per tab |

### 2026-10-19 — admin/income-verifications: tabs by verification status

`admin/income-verifications` is now split into four tabs on `income_verifications.status`, each with a count badge:

| Tab (`?tab=`) | Statuses |
|---|---|
| **Pending** (default) | `pending`, `email_sent`, `in_progress` — the same set as the admin dashboard's "Income Verification – Pending" pill, which links here |
| **Verified** (`verified`) | `verified` |
| **Failed** (`failed`) | `failed` |
| **Expired / Cancelled** (`expired`) | `expired`, `cancelled` |

An unknown `tab` falls back to Pending. The search box carries a hidden `tab`, so a search stays in the open tab, and the badge counts follow the search; the tab links keep `q`, and Clear keeps the tab. Pagination keeps both (`withQueryString()`).

The old **Status** column showed the latest *payment* status (`income_verification_payments.status`, mostly "No Payment"), not the status the tabs filter on, so a new **Verification** column shows the verification status (Pending / Email Sent / In Progress / Verified / Failed / Expired / Cancelled) and the old column was renamed **Payment** (unchanged values). Empty-row `colspan` 9 → 10, with text per tab.

Tested through the HTTP kernel as admin: default → Pending, 0 rows today with "No pending income verifications found."; Verified 14 / Failed 20 / Expired 2 rows, every Verification badge matching its tab, counts = DB; `?tab=xyz` → Pending; search "Bittu Sen" → Verified 2 (= DB) and Failed 0, hidden `tab` correct. With three failed rows set to `pending` / `email_sent` / `in_progress` inside a rolled-back transaction, Pending showed those 3 and Failed 17; DB verified unchanged afterwards. `php -l`; `php artisan view:cache`. Not screenshotted in a browser.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/IncomeVerificationController.php](app/Http/Controllers/Admin/IncomeVerificationController.php) | `index()`: `tab` → status set, per-tab counts honouring the search |
| [resources/views/admin/income_verifications/index.blade.php](resources/views/admin/income_verifications/index.blade.php) | Tabs; hidden `tab` in the search form; Verification column; Status → Payment; empty row per tab |

### 2026-10-19 — admin/payments: tabs by transaction type

The **Type** dropdown on `admin/payments` (All Transactions) became three tabs above the table, each with a count badge: **All** (default), **Background Check** (`?type=background_check`) and **Income Verification** (`?type=income_verification`). Tab badge colours match the row badges (Background Check `info`, Income Verification `dark`).

- The other filters (from/to date, landlord, year, status, invoice search) stay in the filter card and **carry across tabs**: each tab link keeps them, the filter form posts the open tab as a hidden `type`, and Reset keeps the tab. Pagination keeps everything (`appends($request->query())`).
- Badge counts honour the active filters (`$typeCounts`, counted with `DB::query()->fromSub(...)` because the select carries a binding).
- `type` is no longer validated: an unknown value now falls back to **All** instead of the validation redirect (302) it used to give.

Tested through the HTTP kernel as admin: All 44 (25 + 19 rows over 2 pages, 35 BC + 9 IV), Background Check 35 (25 + 10, no IV row), Income Verification 9 (no BC row) — all equal to the two payment tables' non-deleted rows; `?type=bogus` → 200 on All; with `status=succeeded&year=2026` the badges read 34 / 27 / 7 (= DB) and every tab link carries both filters; no Type dropdown left. `php -l`; `php artisan view:cache`. Not screenshotted in a browser.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/AdminPaymentController.php](app/Http/Controllers/Admin/AdminPaymentController.php) | `type` normalised instead of validated; `$typeCounts` per tab |
| [resources/views/admin/payments/index.blade.php](resources/views/admin/payments/index.blade.php) | Type dropdown → hidden input; tabs with counts above the table; Reset keeps the tab |

**Tab border style (same day):** the selected tab has a **2px green** border (`#1b8a4c`) and the others a **1px grey** one (`#ced4da`); each tab is its own rounded box (the strip's bottom line removed). Inactive tabs get 1px more padding so every tab is the same size whichever is selected. Scoped to this page (`.payment-type-tabs`, in the view's `@push('styles')`), so other tab strips are unchanged. Checked with a headless-Chrome screenshot of `?type=background_check` at 1440px against the real CSS.

### 2026-10-19 — Same tab border style on every admin page

The tab style first made for `admin/payments` (selected tab **2px green** `#1b8a4c`, the others **1px grey** `#ced4da`, each tab its own rounded box, no strip bottom line) now applies to **every tab strip in the admin panel**: settings, acknowledgement details, KYC reviews, notifications, properties, background-check queue, tenant applications, income verifications, and the application / payment / tenant-profile detail pages.

- It lives once in `public/admin/css/custom-style.css`, scoped to `body.role-admin .content-wrapper .nav-tabs`. `layouts/admin.blade.php`'s `<body>` now carries a `role-{role}` class for this. **Landlord and tenant pages are unchanged.** The page-scoped copy on `admin/payments` was removed.
- Tabs and their `li` are flex, so every tab in a strip is the same height. The teal/green count badges (`badge-info` / `badge-success`) have a 1px border that otherwise made their tabs 2px taller. Inactive tabs get 1px more padding, so a tab keeps its size when selected.
- `admin/tenant-applications`' red **Incomplete** tab keeps a red border when selected (its `.tab-alert.active` rule was raised to beat the green one).

Tested by rendering six pages through the HTTP kernel and measuring them in headless Chrome at 1440px: payments, tenant applications, settings, acknowledgement details and KYC reviews all have `role-admin` and exactly one 2px green tab (red for Incomplete), every other tab 1px grey, and equal heights within each strip. A landlord application page has `role-landlord` and its old tab borders. Screenshotted settings (strip inside the tab-scroller arrows) and acknowledgement details. Phone widths were not checked.

| File | Change |
|---|---|
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | Admin-only tab border rules |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | `role-{role}` class on `<body>` |
| [resources/views/admin/payments/index.blade.php](resources/views/admin/payments/index.blade.php) | Page-scoped tab style + `payment-type-tabs` class removed |
| [resources/views/admin/tenant_applications/index.blade.php](resources/views/admin/tenant_applications/index.blade.php) | Red active border on the alert tab raised in specificity |


### 2026-10-19 — Acknowledgement Details: selected checklist in theme teal instead of blue

On `admin/acknowledgement-details`, the selected item in the Tenant / Landlord sub-menus (`#tenantSubTabs`, `#landlordSubTabs` list-groups, e.g. "Application Checklist") was Bootstrap's blue. It is now the theme teal `var(--brand-teal)` (`#00CEA8`) with white text, the same as the Filter / primary buttons. Scoped in the view's own `@push('styles')`; nothing else changes.

Tested by rendering the page through the HTTP kernel as admin and measuring it in headless Chrome: both active items compute to `rgb(0, 206, 168)` with white text, inactive items stay white; screenshotted at 1440px. **Contrast note:** white on `#00CEA8` is about 2:1, below WCAG AA (4.5:1). That is the same as the existing teal buttons, but a darker green would read better.

| File | Change |
|---|---|
| [resources/views/admin/required_documents/index.blade.php](resources/views/admin/required_documents/index.blade.php) | `@push('styles')` with the active list-group colour |

### 2026-10-19 — Complaint / rating waiting period is an admin setting

Tenants and landlords could rate each other or file a complaint only **3 months after the final move-in date**, and that 3 was hard-coded (`addMonths(3)` / `addMonthsNoOverflow(3)`) in ten places: the four controllers that enforce it and six views that decide whether the buttons show. It is now **admin/settings → Complaints & Ratings → Waiting period (months)** (`FEEDBACK_WAIT_MONTHS`, integer 0–60, default **3** when unset, 0 = straight after move-in). **One value covers both sides and both features** (ratings and complaints).

- `Settings::feedbackWaitMonths()`, `feedbackOpensAt($finalMoveIn)` and `feedbackOpen($finalMoveIn)` are the single source. All ten call sites use `feedbackOpen()`, so the buttons and the server checks can't disagree.
- All of them now use `addMonthsNoOverflow` (the tenant side used `addMonths`, so 30 Nov + 3 months gave 2 Mar instead of 28 Feb).
- The 403 message states the configured period ("Allowed only N month(s) after the final move-in date.").
- Changing the value applies to every tenancy at once, including running ones. Ratings and complaints already submitted are untouched.
- Not touched: the `addMonths(3)` in `tenant/property_applications/create.blade.php` / `PropertyApplyController.php:72`, which caps the requested move-in date. It is unrelated.

Tested, everything in rolled-back transactions:

- **Real routes** (tenant complaint, tenant rating, landlord complaint, landlord rating) for all 9 approved tenancies with a move-in date and live users, at unset (3) / 1 / 0 / 6 months. Every route was open or 403 exactly as the setting predicts: **0 mismatches**. Today, 3 months opens 27–35; 1 month also opens 52–54; 0 also opens 61, moved in today; 6 opens only 27. Application 26 was skipped because its user no longer exists.
- **Tenant buttons:** with wait 3, tenant 1138's My Applications page shows 2 complaint buttons; with 7, it shows 0.
- **Validation:** `''`, -1, 61, 2.5 and `abc` are rejected; 0, 3 and 60 are accepted.
- **Settings page:** returns 200 with the new tab, showing 3. A real Save, posting the page's own form fields, stored 5. Posting 61 or -1 was refused with readable messages, and the value stayed 5.
- **Rollback:** the settings table was verified identical afterwards. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Support/Settings.php](app/Support/Settings.php) | `feedbackWaitMonths()`, `feedbackOpensAt()`, `feedbackOpen()` |
| [app/Http/Controllers/Admin/SettingsController.php](app/Http/Controllers/Admin/SettingsController.php) | `FEEDBACK_WAIT_MONTHS` in `edit()`, validation + attribute name in `update()` |
| [resources/views/admin/settings/edit.blade.php](resources/views/admin/settings/edit.blade.php) | "Complaints & Ratings" tab |
| [Tenant/LandlordComplaintController.php](app/Http/Controllers/Tenant/LandlordComplaintController.php), [Tenant/LandlordRatingController.php](app/Http/Controllers/Tenant/LandlordRatingController.php), [Landlord/TenantComplaintController.php](app/Http/Controllers/Landlord/TenantComplaintController.php), [Landlord/TenantRatingController.php](app/Http/Controllers/Landlord/TenantRatingController.php) | `ensureEligible()` uses `Settings::feedbackOpen()` |
| [tenant/property_applications/index](resources/views/tenant/property_applications/index.blade.php), [landlord/applications/index](resources/views/landlord/applications/index.blade.php), [tenant/landlords/ratings/property-index](resources/views/tenant/landlords/ratings/property-index.blade.php), [tenant/landlords/complaints/property-index](resources/views/tenant/landlords/complaints/property-index.blade.php), [landlord/tenants/ratings/index](resources/views/landlord/tenants/ratings/index.blade.php), [landlord/tenants/complaints/index](resources/views/landlord/tenants/complaints/index.blade.php) | Button eligibility uses `Settings::feedbackOpen()` |

No migration or deploy SQL: the value lives in the `settings` table and defaults to 3 until an admin saves it.

### 2026-10-19 — admin/settings: duplicate tab arrows removed; admin scroll arrows match the boxed tabs

`admin/settings` showed **four** arrows around its tab strip. The page has its own older `tabs-scroll-btn` pair, and the site-wide `tab-scroller.js` (07-10) wraps the strip with a second pair. The page's own buttons are now commented out in place (Blade comment). Their JS already returns early when the buttons are missing. The page's `.tabs-scroll-container` also lost its bottom line, matching the boxed admin tabs (2026-10-19 above).

On admin pages, the site-wide scroller arrows now look like the tabs:
- **Shape:** 40px wide, 1px grey border, rounded `.5rem`, no shadow, `.5rem` gap to the strip.
- **Disabled end:** lighter border, plus the existing grey icon.
- **Hover:** green border.
- **Height:** the bottom margin includes the scroller's 1px strip padding, so the arrows are exactly tab height.

Landlord and tenant scroller arrows are unchanged (rules scoped to `body.role-admin`).

Tested on `admin/settings` rendered through the HTTP kernel, in headless Chrome at 1440px:
- **Count:** 0 legacy buttons and 2 scroller arrows.
- **At the start of the strip:** prev disabled (light border), next enabled.
- **Scrolled to the middle:** both enabled.
- **Size:** each arrow is 42px tall, the same as a tab, top-aligned with the tabs, radius 8px.

Screenshotted both states. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/admin/settings/edit.blade.php](resources/views/admin/settings/edit.blade.php) | Own scroll buttons commented out; container bottom line removed |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | Admin-only `.tab-scroller-arrow` box style |

### 2026-10-19 — Tenant property page shows the cover thumbnail

`tenant/properties/{property}` (Details tab, Property Information card) now opens with the same cover-photo header as the admin and landlord property pages (`partials.property-identity`): the landlord's chosen cover as a 60×60 rounded thumbnail, the property name and "Cover photo". Clicking the thumbnail opens it full size in the page's existing lightbox. With no images, or a cover whose file is missing on disk, it shows the grey home icon and "No cover photo uploaded" instead of a broken image. `show()` already eager-loads `images` (cover-first), so there are no extra queries.

Tested as tenant 1137 through the HTTP kernel:

| Case | Result |
|---|---|
| Property 2026, cover on disk | header with its `is_cover` image, screenshotted at 1440px |
| Property 2048, the one reported | header with the icon fallback |
| Property 2047, cover file missing | header with the icon fallback |
| Property 2048 with its images deleted, in a rolled-back transaction | icon fallback; the 5 images were restored afterwards |

**Local-data note:** none of property 2048's five image files (`upload/properties/property_image_20260829070506_*`) exist on this machine. The rows came from the live server without the uploads, so its Images tab is empty locally as well. On the live server, where the files exist, the thumbnail renders.

| File | Change |
|---|---|
| [resources/views/tenant/properties/show.blade.php](resources/views/tenant/properties/show.blade.php) | `@include('partials.property-identity')` at the top of the Property Information card |

### 2026-10-19 — Tenant property page: landlord profile picture on the Landlord tab

`tenant/properties/{property}#landlord` now opens the Landlord Info card with the landlord's photo and name, laid out like the tenant profile header: a 72px circle, the name, and a caption under it.

The photo follows **the same rule as the name**. The tab already masks the landlord's name, email and mobile (`s***`, `su****@gmail.com`) until the tenant's own application for that property is Approved (`$canViewLandlord`), and a photo identifies the landlord just as the name does:

| Tenant's application | Shown |
|---|---|
| Approved, landlord has a photo | photo, caption "Landlord" |
| Approved, landlord has no photo (or the file is missing) | grey person icon, "No profile picture uploaded" |
| Pending, or not applied | grey person icon, "Photo shown once your application is approved" |

The URL is `$landlordSafe['avatar']` from `Tenant\PropertyController@show`, via `User::avatar_url` (null when there is none or the file is gone). It is null whenever `$canViewLandlord` is false, so a non-approved tenant never receives the URL at all, not even hidden. A scoped `.landlord-identity` rule keeps the photo and name side by side on phones, the same fix as `.tenant-profile-identity`.

Tested as real tenants through the HTTP kernel:
- **Approved tenants:** all six approved applications on visible properties showed the landlord's photo, or the icon for the one landlord without a photo.
- **Property 2048:** tenant 1137 (Approved) saw the photo. Tenant 1138 (Pending) saw `s***` and the placeholder.
- **Not applied:** tenant 1137 on property 2026, which they haven't applied to, saw the placeholder. On 2048 a non-applicant gets 404, because it is rented out (existing rule).
- **Screenshots:** both states at 1440px. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/PropertyController.php](app/Http/Controllers/Tenant/PropertyController.php) | `$landlordSafe['avatar']`, only when `$canViewLandlord` |
| [resources/views/tenant/properties/show.blade.php](resources/views/tenant/properties/show.blade.php) | Photo + name header in Landlord Info; `.landlord-identity` style |

### 2026-10-19 — Tenant property page: name only beside the image, property ID added

On `tenant/properties/{property}` the property name and the landlord name were each shown twice: once beside the new image header, and again as a table row.

- **Details tab:** the header now shows the cover photo, the property name, and the **property ID** as a `badge-dark` + `fa-hashtag` badge (the property-list convention) in place of the "Cover photo" caption. The table's **Name of Property** and **Property ID** rows are commented out in place. The `width:40%` on the first `<th>` moved to the Property Type row, so the columns keep their widths.
- **Landlord tab:** the **Name:** line is commented out, since the name sits beside the photo. Email, Mobile and Registered on are unchanged.
- **Shared partial:** `partials.property-identity` gained an optional `$showIdentifier`. Only the tenant page passes it. Admin and landlord property pages keep their captions ("Cover photo chosen by the landlord" / "Your cover photo"), because they still list the ID in their own tables.

Tested through the HTTP kernel:
- **Tenant 1137 on 2048 and 2026:** the header has the name and the correct ID badge. There are 0 "Name of Property" / "Property ID" rows, 0 landlord "Name:" rows, and the Email row is still present.
- **`admin/properties/2026` and `landlord/properties/2026`:** both still render their captions, with no ID badge in the header.
- **Visual:** screenshotted the tenant Details tab at 1440px.

`php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/partials/property-identity.blade.php](resources/views/partials/property-identity.blade.php) | Optional `$showIdentifier` → ID badge instead of the caption |
| [resources/views/tenant/properties/show.blade.php](resources/views/tenant/properties/show.blade.php) | Passes `showIdentifier`; duplicate Name / Property ID rows and the landlord Name line commented out |

### 2026-10-19 — Landlord rates the tenant in a popup on the application page

Rating a tenant used to open a separate page, `landlord/applications/{app}/rate` (`landlord.tenants.rate`). Viewing the rating opened another, `…/rating` (`rate-show`). Both now live in a popup, `#rateTenantModal`, on `landlord/applications/{id}`. It opens from a button in the page header, under the tenant's average stars, so it is available on every tab, including `?tab=tenant-profile`.

**Header button:**

| State | Shows |
|---|---|
| Rating open, not rated yet | **Rate Tenant** → the rating form |
| Already rated | **View Your Rating (n/5)** → read-only |
| Approved, waiting period not over | "You can rate this tenant from {date}" |
| Not approved / no final move-in | nothing |

"Rating open" uses the same rules as `Landlord\TenantRatingController`: Approved + final move-in date + the admin waiting period (`Settings::feedbackOpen`). `show()` passes `$tenantRating`, `$ratingOpen` and `$ratingOpensAt`.

**The popup** carries over the old pages' content:
- **Tenant Details:** Tenant, Application #, Property, Final Move-in.
- **Not rated yet:** the 5-star widget (default 5, Poor / Fair / Good / Very Good / Excellent, live "Good — 3 stars selected" text, keyboard focus ring), an optional 2000-character comment, and Submit.
- **Already rated:** Rated Date, Rated By (you), the stars n/5 with their label, and the comment.

**Left out on purpose:**
- **Documents tab:** this page already lists the documents.
- **Tenant's email / phone:** this page hides them until "Request for Contact info".

The old pages and routes still work for their existing links (`landlord/applications/index`, `landlord/tenants/ratings`).

**Submitting** posts to the existing `landlord.tenants.rate.store` with `from=application`. In that mode, every outcome returns to `landlord/applications/{id}?tab=tenant-profile`:
- **Success:** a success flash; the tenant still gets `TenantRatedMail`.
- **Already rated:** an error flash.
- **Validation error:** errors go back in the named bag `rateTenant` with old input; the popup reopens via `data-reopen` and shows the error. A named bag keeps the page's other forms from showing it.

Without `from`, `store()` behaves as before. The submit button disables itself on submit.

**Security fix (same change):** `TenantRatingController::create()`, `store()` and `show()` had `ensureOwnership()` commented out. Any logged-in landlord could therefore rate, or read the rating of, any tenant application, including ones on other landlords' properties. It is re-enabled with an `(int)` comparison.

Tested through the real HTTP kernel with a cookie/session client and `Mail::fake()`, writes in a rolled-back transaction:
- **Page states:** application 54 (rated 4) shows View Your Rating (4/5) with a read-only popup; 34 (open) shows the form; 52 shows the not-yet-open date; 28 (Pending) shows nothing.
- **Submitting:** rating 7 returns to the page with the popup reopened and the error shown, nothing saved. A valid 3 + comment is saved, emails the tenant, and the header switches to View Your Rating (3/5). A second submit is refused and the rating stays 3.
- **Ownership:** another landlord gets 403 on store, on the old create page and on `…/rating`. The owner still gets 200 on the old page. Before the waiting period ends, 403.

In headless Chrome, using the page's own jQuery/Bootstrap: the popup opens, focus moves inside it, and clicking star 3 selects 3 and updates the text. With transitions disabled, stars 1–3 are gold and 4–5 grey. Under virtual time, headless Chrome leaves CSS transitions at their start colour, so measure with transitions off. Both popups screenshotted.

**Also fixed:** `TenantRating` has no date cast on `rated_at`, so `optional($rating->rated_at)->format()` silently rendered "—". The popup parses it with `Carbon::parse`.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/TenantRatingController.php](app/Http/Controllers/Landlord/TenantRatingController.php) | `ensureOwnership()` re-enabled (int compare); `store()` supports `from=application` (redirect back, `rateTenant` bag) |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `show()` passes `$tenantRating`, `$ratingOpen`, `$ratingOpensAt` |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Header button; `#rateTenantModal` (form / read-only); star styles; label, reopen and double-submit JS |

### 2026-10-19 — Landlord files a complaint against the tenant in a popup on the application page

Same treatment as the rating popup above. Filing a complaint used to open `landlord/applications/{app}/complaints/create`; viewing it opened `…/complaint` (`landlord/tenants/complaints/create` + `show`). Both now live in `#complaintTenantModal` on `landlord/applications/{id}`. It opens from a button next to Rate Tenant in the page header.

**Header button:**

| State | Shows |
|---|---|
| Open (same rule as rating), none filed | **File Complaint** → the form |
| Filed | **View Complaint (Pending / Approved / Rejected)** → read-only |
| Approved, waiting period not over | the shared line "You can rate or file a complaint about this tenant from {date}" |

**The popup**, carrying over the old pages:
- **Tenant Details:** Tenant, Application #, Property, Final Move-in.
- **Form:** a required **PDF supporting document**, max 10 MB, using Bootstrap's `custom-file` with the chosen file's name and size shown; an optional **remark**, max 2000 words; and a note that the complaint stays Pending until admin review, only approved complaints are shown to other landlords, and only one is allowed per application.
- **Read-only:** Complaint ID, Filed On, a status badge, the admin's **Reject Reason** (only when rejected), the document (opens in a new tab), the remark, and a one-line explanation of what the status means.

As with rating, the old pages' Documents tab and the tenant's email/phone are left out. The old pages and routes still work for their existing links.

**Submitting** posts to the existing `landlord.tenants.complaints.store` with `from=application`. In that mode every outcome returns to `?tab=tenant-profile`:
- **Success:** a success flash.
- **Already filed:** an error flash.
- **Validation error:** errors go back in the named bag `complaintTenant`, the typed remark is kept and the popup reopens. A file input can't be refilled, so the PDF must be picked again.

Readable messages replace the defaults for a missing PDF, a non-PDF and over 10 MB. Without `from`, `store()` behaves as before.

**Fixed along the way:**
- **Ownership:** `TenantComplaintController::create()` / `store()` / `show()` had `ensureOwnership()` commented out, so any landlord could file or read a complaint on any application. It is re-enabled with an `(int)` comparison.
- **Admin email recipients:** `adminEmails()` read only `env('ADMIN_EMAILS')`, which is null once the server runs `config:cache`, so admins silently got no email. It now reads admin/settings → Admins & Notifications (`Settings::get('ADMIN_EMAILS')`) first, then `.env`.
- **Admin email failures:** a failed admin email no longer 500s after the complaint is already saved. It is caught and logged (complaint id + error).
- **Reject reason:** `reject_reason` was missing from `$fillable` on **both** `TenantComplaint` and `LandlordComplaint`. The admin Reject action writes it through `update()`, which silently dropped it, so a rejection reason was never saved: it only went out in the email. Added to both. No rejected complaints existed yet, so no data was lost.

**Not changed:** the other `env('ADMIN_EMAILS')` readers (`BackgroundCheckPaymentController`, `IncomeVerificationPaymentController`, `Landlord\PropertyController`, and the tenant-side `Tenant\LandlordComplaintController`) still have the `config:cache` problem.

Tested through the real HTTP kernel with a cookie/session client and `Mail::fake()`, writes in a rolled-back transaction, **25/25**:
- **Page states:** 34 shows the form; 52, before the waiting period, shows no popup and the "opens on" line; 28 (Pending) shows nothing.
- **Validation:**
  - No PDF: the popup reopens with "Please attach…" and the remark is kept.
  - A text file renamed `.pdf`: rejected.
- **Successful filing:** a real PDF upload is saved as pending with ID `ASR-CMPL-…`, the file is on disk and the admins are emailed. The header becomes View Complaint (Pending), read-only, and a second complaint is refused.
- **Admin decisions:** the real **admin Reject route** now saves the reason, and the landlord's popup shows the red badge plus the reason. Approved shows a green badge and no reason row.
- **Ownership:** another landlord gets 403 on store, on the old create page and on `…/complaint`. The owner keeps 200. Before the waiting period, 403.
- **Cleanup:** the uploaded probe file was deleted and `public/upload/complaints` is back to exactly its earlier contents.

In headless Chrome, with the page's own scripts: the popup opens with focus inside; picking a file shows "lease-breach-notice.pdf (20 KB)"; the form is invalid without a file. Both states were screenshotted.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/TenantComplaintController.php](app/Http/Controllers/Landlord/TenantComplaintController.php) | Ownership re-enabled; `from=application` mode (redirect back, `complaintTenant` bag, friendly messages); admin emails from settings; mail failure caught |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `show()` passes `$tenantComplaint` |
| [app/Models/TenantComplaint.php](app/Models/TenantComplaint.php), [app/Models/LandlordComplaint.php](app/Models/LandlordComplaint.php) | `reject_reason` added to `$fillable` |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Header button; `#complaintTenantModal` (form / read-only); file-name, reopen and double-submit JS |

### 2026-10-19 — Admin dashboard: complaint cards like "Background Check Approval Pending", plus a Support Tickets card

In the **Admin – Dashboard** row, the two olive "Total Complaints against Landlords / Tenants {year} – (n)" tiles now use the yellow card and the logic of "Background Check Approval Pending":
- **Big number:** what still waits for the admin, shown in the red `stat-pill-alert` chip while it is above 0 and plain at 0.
- **Label:** under the number.
- **Small line:** the year's total.

A third card, for support tickets, works the same way:

| Card | Big number | Small line | Opens |
|---|---|---|---|
| Complaints against Landlords Pending | `landlord_complaints.status = 'pending'` | "of N filed in {year}" | `admin.complaints.landlord.index?status=pending` |
| Complaints against Tenants Pending | `tenant_complaints.status = 'pending'` | "of N filed in {year}" | `admin.complaints.tenant.index?status=pending` |
| **Support Tickets Open** (new) | `tickets.status = 'open'`, the same count as the navbar's "Open Tickets" | "of N raised in {year}" | `admin.tickets.index?status=open` |

- **Not year-bounded:** the pending and open counts include older items, because an old item still pending still needs action. Only the small line is per year.
- **Status casing:** complaints are stored as lowercase `pending`, while approve/reject write `Approved` / `Rejected`.
- **Layout:** Total Sponsors moved up, so the six olive "totals" cards fill the first row and the three yellow "needs action" cards sit together on the next.
- **Controller:** `DashboardController` adds `pendingComplaintsLandlords`, `pendingComplaintsTenants`, `openTickets` and `totalTicketsThisYear` to `$adminOverviewStats`.

Tested through the HTTP kernel as admin, **21/21**:
- **Live data:** 0 / **1** / 0 matches the DB. The 1 is a real pending complaint on application 54, `ASR-CMPL-20261019-000002`, filed through the new landlord popup. Its card is red; the two 0 cards are plain. The small lines read "of 0 / of 2 filed", "of 6 raised". The old olive complaint tiles are gone.
- **Flipped states** (rolled-back transaction): the tenant complaint set to Approved → 0, plain; a pending landlord complaint added → 1, red; an open ticket added → 1, red. Restored afterwards.
- **Links:** all three filtered lists return 200, and the tenant pending list shows `ASR-CMPL-20261019-000002`.

Screenshotted the dashboard at 1440px.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/DashboardController.php](app/Http/Controllers/Admin/DashboardController.php) | Pending complaint / open ticket counts |
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | Two complaint tiles → yellow pending cards; new Support Tickets Open card; Sponsors moved before them |

**Follow-up (same day): olive, first, one size.** The three "needs action" cards (Complaints against Landlords Pending, Complaints against Tenants Pending, Support Tickets Open) now use the **olive** background like the rest of the Admin – Dashboard section instead of yellow. They come **first** in the section, before Total Background Check. Their counts are bold; the olive style is `font-weight: 400`, so `.stat-pill-olive .stat-pill-count` sets 700.

The section's `.row` is now `.admin-overview-row`, a CSS grid with `grid-auto-rows: 1fr`, so **every card in it has the same height and width**:
- **Why a grid:** a flex `.row` sizes each row to its own tallest card, which gave 146px vs 95px at 1440px.
- **Columns:** they match the cards' own `col-lg-2 / col-md-4 / col-sm-6` (6 / 3 / 2 / 1).
- **Equal widths:** columns are `minmax(0, 1fr)`, so a long word can't widen its column. With plain `1fr` the widths ran 82–117px at 1024px. `overflow-wrap: anywhere` covers the narrowest case.

Measured all 9 cards in headless Chrome: a single size at every width — 173×146 at 1440, 103×205 at 1024, 230×146 at 800, 253×146 at 600. The dashboard test re-ran 21/21 with the olive markup. Screenshotted at 1440.

**Follow-up 2 (same day): all nine cards share one layout.** The six "total" cards used a sentence with the number inline, e.g. "Total Background Check (2026) - **$99.24** (On click details)". They now use the same **big number → label → small line** layout as the pending cards. Values and links are unchanged; the "(On click details)" hints are replaced by a line saying what the number counts:

| Card | Number | Small line |
|---|---|---|
| Total Background Check | $99.24 | paid in {year} |
| Total Income Verify | $16.93 | paid in {year} |
| Total Clicks | 143 | property views, all time |
| Total Users | 36 | active accounts |
| Total Users This Year | 35 | joined in {year} |
| Total Sponsors | 4 | active, added in {year} |

Tested through the HTTP kernel: all 9 cards parse as number/label/small-line. Clicks, users, users-this-year and sponsors each equal a direct DB count, and the money values are unchanged from before. Measured in headless Chrome: still a single card size at every width (173×146 at 1440, 103×222 at 1024, 230×146 at 800). Screenshotted.

### 2026-10-19 — Complaints against Tenants: status tabs

`complaints/tenant` (admin) replaced its Status dropdown (with an "All" option) with **Pending** (default) / **Approved** / **Rejected** tabs, each with a count badge. They use the admin tab style: the selected tab has a 2px green border.

- **Query param:** still `?status=`, so the dashboard card's `?status=pending` link and any bookmarks keep working. The value is lower-cased; anything else falls back to Pending.
- **Status casing:** complaints are stored `pending` while approve/reject write `Approved` / `Rejected`. The tab filter relies on MySQL's case-insensitive comparison, and the counts group on `LOWER(status)`.
- **Pagination and empty state:** pagination keeps the tab (`withQueryString()`), and the empty row reads "No {tab} complaints."
- **Gone:** the "All" view. Every complaint is in exactly one of the three tabs.

Tested through the HTTP kernel as admin:
- **Each tab:** for no param, `pending`, `approved`, `rejected`, `bogus` and `Approved` (capital A), the right tab is active, rows equal the DB count, and every row shows that tab's status.
- **Badges and old filter:** the badges read 1/1/0, equal to the DB, and the dropdown is gone.
- **Rejected case:** with the real pending complaint set to `Rejected` inside a rolled-back transaction, it moved to the Rejected tab and the badges read 0/1/1. It was restored to `pending` afterwards.
- **Dashboard link:** the card still links to `?status=pending`.

Screenshotted at 1440px.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/TenantComplaintsController.php](app/Http/Controllers/Admin/TenantComplaintsController.php) | `index()`: tab from `status`, per-status counts |
| [resources/views/admin/complaints/tenant/index.blade.php](resources/views/admin/complaints/tenant/index.blade.php) | Dropdown → tabs with counts; empty row per tab |

**Same for `complaints/landlord` (same day).** Admin "Complaints against Landlords" got the identical change: Pending (default) / Approved / Rejected tabs with counts replace the Status dropdown. The `?status=` param is kept for the dashboard card, unknown values fall back to Pending, and the empty row reads "No {tab} complaints." Files: [Admin/LandlordComplaintsController.php](app/Http/Controllers/Admin/LandlordComplaintsController.php) `index()`, [admin/complaints/landlord/index.blade.php](resources/views/admin/complaints/landlord/index.blade.php).

Tested through the HTTP kernel, 9/9:
- **Empty table (live data):** Pending is active, the badges read 0/0/0, the empty row shows, and the dropdown is gone.
- **One complaint per status:** added inside a rolled-back transaction, on three different applications. `landlord_complaints` has a unique key `uniq_tenant_app_complaint` on (tenant, application), so one complaint per tenant per application.
  - Each tab shows only its own row; `REJECTED` and `xyz` resolve correctly.
  - The badges read 1/1/1.
  - The table is back to 0 rows afterwards.
- **Dashboard link:** the card still links to `?status=pending`.

### 2026-10-19 — Admin complaint details open in a popup on both complaint lists

`complaints/tenant/{id}` and `complaints/landlord/{id}` were separate detail pages with their own Approve / Reject modals. Both lists now open the details in a popup instead. **View details** on each row targets `#complaintModal{id}`, rendered by the shared partial `admin/complaints/partials/detail-modal` (`$complaint`, `$type` = `tenant` | `landlord`, `$returnTab`).

**The popup:**
- **Complaint column:** Filed On, a status badge, the Reject Reason (when rejected), the document (opens in a new tab) and the remark.
- **Parties column:** **Filed By** (Landlord for complaints against tenants, Tenant for complaints against landlords), tenant and landlord with their IDs, application and property.
- **Actions while pending:** Approve and Reject open **inline steps inside the same popup**, because Bootstrap 4 can't stack a second modal.
  - **Approve:** a confirm bar that names who will be emailed.
  - **Reject:** an optional reason (max 2000), with focus moved into it.
- **Behaviour:** Cancel or closing the popup resets it. Submit buttons disable themselves while saving. A decided complaint shows read-only: "This complaint has been approved/rejected."

**Controllers** (`Admin\TenantComplaintsController`, `Admin\LandlordComplaintsController`):
- **`show()` redirects to the list:** it goes to `index?status={complaint's status}&open={id}`, and the popup opens itself. The admin's "new complaint" email (`NewComplaintSubmittedMail`) links to the old detail URL, so those links keep working. The old `show.blade.php` views are no longer rendered.
- **`?open=` from another page or tab:** `index()` loads `$openComplaint` separately when the requested complaint isn't on the current page of the tab, so its popup always exists.
- **After Approve / Reject:** `approve()` / `reject()` return to the list tab the admin was on (`return_tab`, via the new private `backToList()`), never `back()` to a URL carrying `?open=`.
- **Mail failures:** a status email failure is caught and logged instead of 500-ing after the decision is saved.

**Correction to earlier notes today:** `tenant_complaints.status` and `landlord_complaints.status` are `enum('pending','approved','rejected')`. MySQL stores the enum's own lowercase value even though `approve()` writes `'Approved'`, so stored statuses are always lowercase. They are not mixed-case.

Tested through the HTTP kernel as admin with a session client, `Mail::fake()` and rolled-back transactions, **19/19**:
- **Popup content:** the Pending tab opens complaint #12's popup, with no links to the old page left. The popup has the ID, "Filed By Landlord", and Approve/Reject forms carrying `return_tab=pending`.
- **Old URLs:** `/complaints/tenant/12` → `?status=pending&open=12`; an approved complaint's old URL → `?status=approved&open=7`, with a read-only popup.
- **`?open=` on another tab:** a complaint from another tab still gets its popup.
- **Reject:** the reason is saved, the landlord is emailed, the admin lands on the Pending tab without `?open`, and the Rejected tab's popup shows the reason.
- **Approve:** the complaint becomes approved and the admin returns to the Pending tab.
- **Complaints against landlords:** popup with "Filed By Tenant", old URL redirect, Approve emails the tenant. The table is back to 0 rows afterwards.
- **Access:** a tenant gets 403 on the list and on the old URL.

In headless Chrome: `?open=12` opens the popup on load; Approve reveals the confirm bar and hides the buttons; Cancel restores them; Reject reveals the reason box with focus inside it. Both states screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/complaints/partials/detail-modal.blade.php](resources/views/admin/complaints/partials/detail-modal.blade.php) | New — the popup, the inline Approve/Reject steps and the `?open=` JS |
| [Admin/TenantComplaintsController.php](app/Http/Controllers/Admin/TenantComplaintsController.php), [Admin/LandlordComplaintsController.php](app/Http/Controllers/Admin/LandlordComplaintsController.php) | `index()` `$openComplaint`; `show()` → redirect; `approve()`/`reject()` → `backToList()`, mail try/catch |
| [admin/complaints/tenant/index.blade.php](resources/views/admin/complaints/tenant/index.blade.php), [admin/complaints/landlord/index.blade.php](resources/views/admin/complaints/landlord/index.blade.php) | View details opens the popup; popups rendered after the table |

**Follow-up:** the complaint popup's Parties → **Property** row now shows the property ID (`property_identifier`) on a small muted line under the name, like the tenant/landlord IDs above it. It applies to both lists, since they share the partial. The line is omitted when the property has no identifier. Checked: #12 shows "Nabapally / ASR-290826-000022" and #7 "suman-property / ASR-260226-000001", both matching the DB. With the identifier nulled inside a rolled-back transaction, only the name renders, with no empty line.

### 2026-10-19 — Admin Support Tickets: Open / Closed tabs, stat cards removed

`admin/tickets` lost its two AdminLTE `small-box` stat cards (Open Tickets / Closed Tickets) and its status dropdown with "All". In their place are **Open** (default) / **Closed** tabs with count badges, in the admin tab style.

- **Status param:** stays `status`, so the navbar's "View Open Tickets" and the dashboard's Support Tickets Open card (`?status=open`) still land on the Open tab. Unknown values fall back to Open.
- **Landlords / Tenants filter:** kept, as a separate filter. Tab links carry it, the form keeps the open tab (hidden `status`), and the tab counts are scoped to it. Clear keeps the tab. Unknown roles are ignored.
- **Empty row:** reads "No {tab} tickets[ from {role}s]."

Tested through the HTTP kernel as admin, 12/12:
- **Live data:** Open 0 / Closed 6, equal to the DB. Closed + Landlords shows 5 rows and Closed + Tenants 1 row, with the badges scoped to the role. The cards and dropdown are gone, tab links keep `user_role`, and bogus values fall back to the Open tab, unfiltered.
- **Open ticket:** one added inside a rolled-back transaction is listed on `?status=open`; with the Tenants filter, the Open tab shows "No open tickets from tenants."

Screenshotted at 1440px.

| File | Change |
|---|---|
| [app/Http/Controllers/TicketController.php](app/Http/Controllers/TicketController.php) | `adminIndex()`: tab from `status`, role-scoped counts |
| [resources/views/admin/tickets/index.blade.php](resources/views/admin/tickets/index.blade.php) | Stat cards + status dropdown → tabs; role filter keeps the tab |

### 2026-10-19 — Card-header buttons right-aligned site-wide (all roles)

A card header written as `d-flex justify-content-between` left its right-hand button in the **middle** of the header, e.g. "Raise New Ticket" on `tickets`. AdminLTE gives `.card-header`, `.card-body` and `.card-footer` a clearfix `::after { display:block; content:"" }`, and on a flex container that pseudo-element becomes a third flex item, so the space was split three ways. This was first fixed only on `tenant/application/show` (2026-09-16); it is now fixed in `custom-style.css` for every page of every role:
- **Clearfix:** `.card-header.d-flex::after`, `.card-body.d-flex::after`, `.card-footer.d-flex::after` (and `d-md-flex` / `d-lg-flex` headers) → `display: none`. A clearfix does nothing in a flex container.
- **`.card-tools`:** `.card-header.d-flex > .card-tools { margin-right: 0 }`. AdminLTE's `.card-tools` carries `margin-right: -.625rem` for its float layout, which pushed the button 10px past the header padding on the landlord dashboard's "My Properties" and both "All Ratings Received" pages.

Phone layout is unchanged (the existing `<768px` rule still stacks these headers). `tenant/application/show`'s own copy of the clearfix rule is now redundant and harmless.

**How it was checked:**
- **Static scan:** 18 card headers use `justify-content-between` with a button; the other 38 use `ml-auto` and were already fine. 8 views also have `card-body` / `card-footer` flex rows.
- **Rendering:** 19 pages across admin, landlord and tenant were rendered through the HTTP kernel (dashboards, tickets list/show, properties, users, background/income lists, ratings, application pages, property create/show, the tenant profile), with every tab pane forced visible.
- **Measurement:** headless Chrome at 1440px measured every flex header/body/footer with `space-between` and two or more children, 21 in total. All end with their last item **exactly** at the content edge (gap 0px), with `::after` = none. Before the fix the gaps ran from the middle of the header to −10px.

### 2026-10-19 — Support tickets (landlord + tenant): view and raise in popups on `tickets`

`tickets/{id}` (view) and `tickets/create` (raise) were separate pages. Both now open as popups on `tickets`, for landlords and tenants:
- **View** on each row opens `#ticketModal{id}` (new partial `tickets/partials/detail-modal`). It has the same content as the old page: issue type, status, created by + role, created/closed dates, ticket #, description, document (new tab) and the **admin's reply**. An open ticket shows "Waiting for an admin to reply".
- **Raise New Ticket** opens `#raiseTicketModal`, with the same fields and rules:
  - Issue Type, one of 5 options.
  - Description of 50–500 characters, with a live counter that turns red when out of range.
  - Optional PDF/JPG/PNG up to 10 MB, shown with its name and size.
  - Still offered only when the user has no open ticket.

  Errors come back in the `raiseTicket` bag: the popup reopens with an alert, field errors and the typed values (the file must be picked again). The submit button disables itself.
- **Old URLs:** `tickets/create` → `tickets?new=1`, which opens the raise popup; it still refuses with an error when a ticket is open. `tickets/{id}` → `tickets?open={id}`, which opens that ticket. The "ticket received" / "ticket closed" emails and the notification bell link there. `index()` loads the `?open=` ticket separately when it isn't on the current page, **only if it belongs to the user**. An admin opening `tickets/{id}` goes to `admin.tickets.show`. The old `tickets/create.blade.php` / `show.blade.php` are no longer rendered.

**Fixed along the way:**
- **Logged-out visitors:** the `tickets.*` route group had **no `auth` middleware**, so a logged-out visitor hit `Auth::user()->id` on null and got a **500** on every tickets URL. It is now `['auth', 'prevent.back.history']`, and logged-out visitors are redirected to login.
- **Issue type:** `issue_type` is now validated against the 5 options (`Rule::in`); before, any string up to 100 characters was accepted. There are readable messages for the issue type and the document.
- **Admin email:** `getAdminEmails()` reads admin/settings `ADMIN_EMAILS` first, then `.env`, the same `config:cache` fix as complaints.

Tested through the HTTP kernel with session clients, `Mail::fake()` and a rolled-back transaction, 21/21 plus one count artefact (the 6 `<option>`s are 5 types plus the placeholder):
- **Logged out:** the three URLs → 302 /login, where they were 500.
- **Landlord 1139:** raise popup, popups #4/#6 with the admin reply, no old links; create → `?new=1`, which opens the popup; `tickets/4` → `?open=4`; someone else's #1 → 403, and `?open=1` renders no popup.
- **Raising a ticket:** an invalid post reopens the popup with both errors and the text kept. A valid post with a real PDF saves an open ticket (file on disk), emails the admins and the landlord, and switches the header to "You have an open ticket"; a second ticket is refused. Rolled back, with the probe file and folder removed.
- **Tenant and admin:** the tenant page renders; an admin opening `tickets/1` → the admin ticket page.

In headless Chrome:
- **Raise popup:** it opens; the counter is red at 9 characters and normal at 87; the file label reads "receipt.pdf (50 KB)"; the form is valid once filled.
- **View popup:** it opens.

Both screenshotted.

| File | Change |
|---|---|
| [routes/web.php](routes/web.php) | `tickets.*` group gains `auth`, `prevent.back.history` |
| [app/Http/Controllers/TicketController.php](app/Http/Controllers/TicketController.php) | `index()` passes `$issueTypes`, `$openTicket`; `create()`/`show()` redirect; `store()` validates into the `raiseTicket` bag with `Rule::in`; `ISSUE_TYPES`; admin emails from settings |
| [resources/views/tickets/index.blade.php](resources/views/tickets/index.blade.php) | Buttons open popups; raise popup; counter, file-name, reopen and double-submit JS |
| [resources/views/tickets/partials/detail-modal.blade.php](resources/views/tickets/partials/detail-modal.blade.php) | New — ticket details popup |

### 2026-10-19 — Tenant "My Applications": status tabs

`tenant/applications` (`tenant.property_applications.index`) replaced its Status dropdown with "All Statuses" with **Pending** (default) / **Approved** / **Rejected** tabs, each with a count badge. The counts and rows are scoped to the logged-in tenant.

- **Status param:** stays `?status=`, matched case-insensitively; unknown values fall back to Pending.
- **Pagination:** 12 per page; it keeps the tab via `withQueryString()`.
- **Empty row:** it spanned 6 columns of a 7-column table; it now spans 7 and reads "No {tab} applications."
- **Row actions unchanged:** the Rate Landlord / Complain About Landlord buttons still show on eligible Approved rows.
- **Tab style:** this is a tenant page, so its tabs use the default style. The 2px-green tab style is admin-only.

Tested through the HTTP kernel as real tenants, 12/12:
- **Tenant 1137 (15 Pending / 1 Approved / 0 Rejected, equal to the DB):** Pending page 1 has 12 rows and page 2 the other 3, with no repeats. Approved shows just application 54, with its Rate and Complain buttons. Lower-case `approved` works. Rejected shows the 7-column empty row. An unknown status → Pending.
- **Tenant 1138:** sees only their own applications (2/2/0).
- **Rejected case:** a pending application set to Rejected inside a rolled-back transaction is listed on the Rejected tab.

Screenshotted at 1440px.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `indexApplications()`: tab from `status`, per-status counts for the tenant |
| [resources/views/tenant/property_applications/index.blade.php](resources/views/tenant/property_applications/index.blade.php) | Dropdown → tabs; empty row colspan 6 → 7 |

### 2026-10-19 — Tenant rates / complains about the landlord in popups on the property page

The tenant's Rate Landlord and Complain About Landlord used to be small icons on `tenant/applications` that opened separate pages: `tenant/applications/{app}/rate-landlord` (+ `/show`) and `.../complaints/create` (+ `tenant/complaints/{id}`). They are now popups on the property page's **Landlord** tab (`tenant/properties/{id}#landlord`), the same treatment as the landlord side.

- **New partial `tenant/properties/partials/landlord-feedback`:**
  - `section=buttons` renders a "Your Review of This Landlord" block inside the Landlord tab.
  - `section=modals` renders `#rateLandlordModal` / `#complaintLandlordModal` outside every tab pane, since a modal inside a hidden pane can't show.
  - It is rendered only for the tenant whose application for that property is Approved. `Tenant\PropertyController@show` passes `$feedbackApp`, `$feedbackOpen`, `$feedbackOpensAt`, `$myLandlordRating` and `$myLandlordComplaint`.
- **Before the waiting period:** "You can rate or file a complaint about this landlord from {date} (N month(s) after your final move-in date)".
- **Rate popup:**
  - Landlord Details: landlord, property + ID, application #, final move-in.
  - Form: 5 stars (default 5, Poor…Excellent, live label) and an optional comment (2000 characters).
  - Once rated: read-only "View Your Rating (n/5)" with date, stars and comment.
- **Complaint popup:**
  - Form: a required PDF (10 MB), shown with its name and size, plus an optional remark (2000 characters).
  - Once filed: read-only "View Complaint (Pending/Approved/Rejected)" with ID, date, status badge, the admin's reject reason, the document, the remark and a status note.
- **Controllers:** `Tenant\LandlordRatingController::store()` and `Tenant\LandlordComplaintController::store()` accept `from=property`:
  - **Outcomes:** every outcome returns to `tenant/properties/{id}#landlord`, and the page's hash code opens the Landlord tab.
  - **Validation:** errors go to the `rateLandlord` / `complaintLandlord` bags, with old input, and reopen the popup.
  - **Messages:** readable messages replace the defaults for the PDF.
  - **Mail:** failures are caught and logged.
  - **Admin emails:** the complaint controller's admin emails read admin/settings `ADMIN_EMAILS` first.
  - Without `from`, both behave as before.
- **My Applications:** the ⭐/⚠ icon block on `tenant/applications` is disabled with `@if (false)` (it already contains a Blade comment). That also drops the two queries it ran per row. View Application / View Property remain.

Tested through the HTTP kernel with session clients, `Mail::fake()` and rolled-back transactions, **20/20**:
- **Who sees what:** tenant 1137 on 2048 (application 54, open since 01 Sep 2026) sees both buttons and both popups with the property ID. Tenant 1138 (Pending on 2048) and 1137 on an unapplied property see nothing. Application 52 (open 01 Dec 2026) shows the "from" line and no popups.
- **Rating:** 9 stars → back to `#landlord` with the popup reopened and the comment kept. 4 stars → saved, the landlord is emailed, and the popup becomes "View Your Rating (4/5)". A second rating is refused.
- **Complaint:** with no PDF, the popup reopens with the error and the remark kept; a text file renamed `.pdf` is rejected. A real PDF → pending complaint, file on disk, admins emailed, "View Complaint (Pending)". After the **admin Reject route**, the tenant sees Rejected plus the reason. The upload folder was restored.
- **Security:** another tenant posting on application 54 → 403 / 403.

In headless Chrome:
- **Landlord tab:** it opens, with the section shown.
- **Rate popup:** it opens with focus inside; clicking 4 stars → "Very Good — 4 stars selected".
- **Complaint popup:** it opens and shows "deposit-receipt.pdf (30 KB)".

All three screenshotted. My Applications re-checked: 0 rate/complain buttons, View Application + View Property still present, and no comment text leaked.

| File | Change |
|---|---|
| [resources/views/tenant/properties/partials/landlord-feedback.blade.php](resources/views/tenant/properties/partials/landlord-feedback.blade.php) | New — buttons + both popups, styles, JS |
| [resources/views/tenant/properties/show.blade.php](resources/views/tenant/properties/show.blade.php) | Includes the partial (buttons in the Landlord tab, modals after the tabs) |
| [app/Http/Controllers/Tenant/PropertyController.php](app/Http/Controllers/Tenant/PropertyController.php) | `show()` passes the feedback state |
| [app/Http/Controllers/Tenant/LandlordRatingController.php](app/Http/Controllers/Tenant/LandlordRatingController.php), [Tenant/LandlordComplaintController.php](app/Http/Controllers/Tenant/LandlordComplaintController.php) | `from=property` mode, named bags, mail try/catch; complaint admin emails from settings |
| [resources/views/tenant/property_applications/index.blade.php](resources/views/tenant/property_applications/index.blade.php) | Rate/Complain icons disabled (`@if (false)`) |

### 2026-10-19 — Admin "All Applications" menu: every tenant application, searchable and date-filtered

New sidebar item **All Applications** (after Landlord Properties) → `admin/applications` (`admin.applications.all`, `Admin\PropertyApplicationController@all`). Before this, admin could only reach an application through one property's list (`admin/properties/{id}/applications`). Each row opens the existing read-only admin application page `admin/applications/{id}` (`admin.applications.show`), the admin's equivalent of the landlord's application page.

- **Columns:** #, **Application No.** (links to the application), **Property** (name + `property_identifier` badge), **Tenant** (name + Tenant ID), **Landlord** (name + Landlord ID), Status, **Applied On**, View.
- **Order and paging:** newest first by `COALESCE(submitted_at, created_at)`, then id. **20 per page**, `onEachSide(1)` Bootstrap 4 links.
- **Filters:**
  - **Search** (`q`, max 100): application no., property name, property ID, tenant name / Tenant ID, landlord name / Landlord ID.
  - **Applied from / to** (`from`, `to`, validated dates): a range on the application date. Swapped dates are corrected, not rejected.
  - **Status tabs:** All (default) / Pending / Approved / Rejected (`status`). The tab counts follow the search and dates.
  - **Combining them:** tab links keep the filters, and the form keeps the tab. Clear keeps the tab.
- **Back button:** on the application page it returns to the All Applications list **with its filters** when that is where the admin came from (`url()->previous()` starts with the list URL), otherwise to the property's list as before. The sidebar marks All Applications active on both the list and the detail page.

Tested through the HTTP kernel as admin, **24/24**, plus a session-client check of the Back button:
- **List:** the badges read 34/25/9/0, equal to the DB. Page 1 (20) plus page 2 (14) cover every application exactly once, newest first. The Approved tab shows exactly the approved ones.
- **Search:** each search type matches a DB-computed set — application no. 1, property name 2, property ID 2, "Tanmay" 19, Tenant ID 16, Landlord ID 6 — and a no-match shows the empty row.
- **Dates:** a single day, from-only, to-only, an August range equal to the swapped range, and tab + search + date combined all equal the DB. An invalid date is rejected.
- **Back button:** from `?status=approved&q=Nabapally` it reads "Back to All Applications" and links back with those filters; from the property list, the old link.
- **Access:** a tenant or landlord gets 403.

Screenshotted at 1440px.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/PropertyApplicationController.php](app/Http/Controllers/Admin/PropertyApplicationController.php) | New `all()` |
| [routes/web.php](routes/web.php) | `GET admin/applications` → `admin.applications.all` |
| [resources/views/admin/applications/all.blade.php](resources/views/admin/applications/all.blade.php) | New list page |
| [resources/views/layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | "All Applications" menu item |
| [resources/views/admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Back button returns to the filtered list when coming from it |

### 2026-10-19 — Landlord property applications: status tabs

`landlord/properties/{property}/applications` (`landlord.properties.applications.index`) listed every application for the property in one table. It now has **Pending** (default) / **Approved** / **Rejected** tabs with count badges, scoped to that property.

- **Status param:** `?status=` is matched case-insensitively; unknown values fall back to Pending.
- **Pagination:** 15 per page; it keeps the tab via `withQueryString()`.
- **Empty row:** it spanned 8 columns of a 6-column table; it now spans 6 and reads "No {tab} applications for this property."
- **Unchanged:** the owner check (403 for another landlord) and the row actions.

Tested through the HTTP kernel as the owners, 14/14 + 1:
- **Property 2048:** badges 1/1/0.
- **Property 2046:** 0/2/0.
- **Property 2032:** 2/2/0.

Every tab's rows equal the DB set, empty tabs show their message, and an unknown status → Pending. Another landlord gets 403. A Pending application set to Rejected inside a rolled-back transaction was listed on the Rejected tab, with badges 0/1/1. Screenshotted at 1440px.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `index()`: tab from `status`, per-status counts |
| [resources/views/landlord/applications/index.blade.php](resources/views/landlord/applications/index.blade.php) | Status tabs; empty row colspan 8 → 6 |

**Follow-up (same day): All Applications grouped by property, with applicant cards.** This supersedes the one-row-per-application table described above. `admin/applications` now shows **one row per property that has applications**, like the landlord dashboard's "Applications Received":
- **Columns:** Property (name linking to `admin.properties.show`, plus the `property_identifier` badge), Cover Image (`partials.property-cover-thumb`), Landlord (name + Landlord ID), **Property Rental Status** (Available / Rented Out), Last Applied, and an **Applicants** count button with an arrow.
- **Rented Out:** `property_status = 'rented-out'` **or** an application that is Approved with an `agreement_id` (the landlord dashboard's rule).
- **Search box + Applied from/to:** decide **which applications count** (private `filteredApplications()`). A property is listed when it has at least one match, and its count then reads "N matching".
- **Tabs:** **All / Available / Rented Out**, counting properties (`?tab=`). The filters carry across them.
- **Paging and order:** 20 properties per page, ordered by the latest application.

The arrow opens the new **`admin/properties/{property}/applicants`** (`admin.properties.applicants`, `@applicants`). It shows the **landlord's applicant cards, read-only**:
- **Header:** photo, name, Tenant ID + KYC tick, application no. (→ `admin.applications.show`) with the landlord-side status label, and Sl. No.
- **Screening tiles:** Background Check, Income Verification, Credit Score with its band, and Contact Consent ("Saved · N points" / Not recorded / Not given yet).
- **Agreement tracker:** Sent / Signed / Agreement / Inspection, plus the agreement no. and move-in date.
- **Applied On** stays the last row.
- **Footer:** **View Application** and **Tenant Profile** (`admin.tenant.applications.show`).

There are no finalize, screening, payment, contact or generate actions. The finalized card keeps its green outline, and Back returns to All Applications with its filters.

**Supporting changes:**
- **Shared card styles:** the applicant-card CSS moved from `landlord/applications/applicants.blade.php` into **`partials/applicant-card-styles`**, included by both pages. The landlord page is unchanged.
- **Document route:** new **`admin.applications.document`** (`GET admin/applications/{id}/document?type=signed|inspection|agreement`) serves those files inline from the public disk for admin. An unknown type or a missing file → 404.
- **Sidebar:** All Applications is active on the list, the cards and the application page. Landlord Properties no longer lights up on the cards page, since its `admin.properties.*` match now excludes `admin.properties.applicants`.

Tested through the HTTP kernel, 16/19 at first. The 3 failures were test artefacts:
- **Pagination:** the test read only page 1. Page 1 has 20 and page 2 has 5, totalling 25 = the DB.
- **Read-only check:** "finalize-radio" matched the shared CSS, not a button.
- **Signed file:** application 54's file is not on this machine.

What was confirmed:
- **Grouped list:** the tab badges read 25/18/7 properties = DB. The Available and Rented Out tabs equal the DB, and per-property counts equal the DB grouping for search "Nabapally" ({2048: 2}), a Tenant ID (15 properties / 16 applications) and `from=2026-10-01`. A no-match shows the empty row.
- **Cards:** 2048 shows one card per application with the shared styles, both status labels, the tracker, and the View Application / Tenant Profile buttons.
- **Documents:** with a temporary PDF on the public disk inside a rolled-back transaction, `type=signed` and `type=inspection` each return 200 `application/pdf` inline, and the card shows the Inspection View link. The probe file was deleted and the row restored. An unknown type → 404.
- **Access:** a landlord gets 403 on the admin cards and a tenant 403 on the document route.
- **Landlord page:** the landlord's own applicants page still renders 2 cards, with its styles and finalize actions.

Both pages screenshotted at 1440px.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/PropertyApplicationController.php](app/Http/Controllers/Admin/PropertyApplicationController.php) | `all()` rewritten (grouped); new `filteredApplications()`, `applicants()`, `document()` |
| [routes/web.php](routes/web.php) | `admin.properties.applicants`, `admin.applications.document` |
| [resources/views/admin/applications/all.blade.php](resources/views/admin/applications/all.blade.php) | Grouped property table |
| [resources/views/admin/applications/applicants.blade.php](resources/views/admin/applications/applicants.blade.php) | New — read-only applicant cards |
| [resources/views/partials/applicant-card-styles.blade.php](resources/views/partials/applicant-card-styles.blade.php) | New — the shared card CSS |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Styles block → `@include` of the partial |
| [resources/views/layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | Active-state rules for the two menu items |

**Follow-up: nothing finalize-related for admin.** Per the user, finalizing a tenant is a landlord-only feature. The admin applicant cards had no Finalize action, and they also no longer show the green "finalized" outline: `is-finalized` was removed from the card, and `ta.finalized_at` was dropped from `applicants()`'s select. Checked: `admin/properties/2048/applicants` returns 200 with 2 cards, no `is-finalized`, and no "finaliz" anywhere in the page text outside the shared CSS. The landlord's page keeps its Finalize controls and outline.

**Follow-up: contact details shown directly to admin.** The landlord only sees a tenant's mobile/email after "Request for Contact info". Admin sees them **always**: every admin applicant card now ends with the same green contact strip (`.applicant-contact`): mobile as a `tel:` link and email as a `mailto:` link, or "No mobile" / "No email". `applicants()` selects `u.email` / `u.mobile`. The Contact Consent tile stays as information about the landlord's own request. Checked: properties 2048 (2 cards) and 2032 (4 cards) show a strip on every card, with each tenant's real email and mobile, even though the landlord had requested contact for none of those 6 applications. Screenshotted.

### 2026-10-19 — Admin application page: "Application Info" tab laid out like the landlord's

On `admin/applications/{id}` (`admin.applications.show`) the first tab was "Documents". It showed a plain 2-column list of the application fields and a tile grid of documents. It is now **Application Info** (same `#documents` id and `?tab=documents`), laid out like the landlord's Application Info tab on `landlord/applications/{id}`:
- **Application Details:** the landlord's 4-column grid (`app-details-grid`, with the same phone stacking) — Requested Move-in, Bi-Weekly Income, Total Occupants, Adults, Minors, Has Pets, Pet Details, Remarks — plus the admin-only **Lease Agreement Consent** row.
- **Admin-only acknowledgement cards, kept:** **Required Documents Acknowledged** and **Consent Acknowledged**, with the snapshot labels, descriptions and acknowledged time.
- **Submitted Documents:** now a table (Sl. No. / Document / File) with **View** opening the in-page document viewer (`partials.document-preview`, now included on this page), and an "N/M provided" badge. It uses the landlord page's document names (Latest Pay Stub, Current Month's Bank Statement…) **plus ID Proof 1/2**, which admin sees and the landlord doesn't.

**Layout bug fixed:** the old pane closed right after its first card, so Required Documents Acknowledged, Consent Acknowledged and Submitted Documents rendered **outside** the tab and showed under every tab (Communication, Agreement, Prerequisites). It is now one properly nested pane. The view's `<div>`s balance at 50/50.

Tested on application 60 (4 document acks + 2 consent acks) through the HTTP kernel and headless Chrome:
- **Tab and contents:** the page returns 200 with the tab labelled Application Info and the preview included. The pane holds Application Details | Required Documents Acknowledged | Consent Acknowledged | Submitted Documents (11/11, all with View), and 0 of these cards are outside the pane.
- **Tab switching:** after opening Communication, 0 of them remain visible.

Screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Documents pane rewritten as Application Info (grid + acknowledgements + documents table), tab renamed, grid styles + `partials.document-preview` added |

### 2026-10-19 — Admin application page: Agreement tab laid out like the landlord's

`admin/applications/{id}?tab=agreement` now shows the same 7 rows as the landlord's Agreement tab, read-only:
1. **Agreement Number**, or "— not generated —"
2. **Agreement File Send**: View + Download Agreement, and the original file name
3. **Signed Agreement File Received**: View + Download
4. **Move-in Inspection Report**: View + Download
5. **Final Move-in**
6. **Agreement Date**
7. **Landlord Verified**

- **View** opens the file in the page's document viewer (`partials.document-preview`). **Download** saves it.
- Both go through `admin.applications.document`, which now accepts `?download=1` (attachment; inline otherwise).
- **Not included:** "Generate Agreement ID" and resend. Those are landlord actions.
- **Removed legacy rows:** the old admin-only "Tenant Accepted" row and its "Waiting for tenant to accept / Agreement accepted" notes. They come from an earlier agreement flow (`tenant_accepted_at`) and would always read "Pending" under the current one.
- **Always shown:** unlike the landlord page, which hides the tab until the agreement file exists, the tab is always shown for admin, with "— not uploaded —" where a file is missing.

Tested through the HTTP kernel, 10/10:
- **Application 60:** exactly the 7 rows in the landlord's order, empty values shown as not generated / not uploaded, and no Generate, Resend or Tenant Accepted.
- **Application 54:** with three temporary PDFs on the public disk inside a rolled-back transaction, it shows the agreement number, the original file name, and 3 View + 3 Download buttons. For each of agreement / signed / inspection, View → 200 inline and Download → 200 attachment. The View buttons point at the document viewer. The temp files and folder were removed, and 54 was restored.

Screenshotted. The view's `<div>`s still balance (48/48).

| File | Change |
|---|---|
| [resources/views/admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Agreement pane rewritten with the landlord's rows |
| [app/Http/Controllers/Admin/PropertyApplicationController.php](app/Http/Controllers/Admin/PropertyApplicationController.php) | `document()`: `?download=1` → attachment |

**Follow-up: Communication / Agreement / Prerequisites tabs commented out.** On request, `admin/applications/{id}` now shows only **Application Info**:
- **Tab links:** the three links are inside a Blade comment.
- **Panes:** they are wrapped in `@if (false) … @endif`, because they already contain Blade comments, so they aren't rendered at all.
- **Tab selection:** `$tab` is fixed to `documents`, so `?tab=agreement` / `?tab=communication` / `#agreement` all open Application Info.

The Agreement pane rebuilt earlier the same day is still in the file, so restoring it means removing the two wrappers and putting back `$tab = request('tab', 'documents')`. The `document()` route and its `?download=1` option stay; nothing links to them from this page for now. Checked: 54, `54?tab=agreement` and `60?tab=communication` all return 200 with only Application Info active, none of the three panes rendered and no comment text leaked. The `<div>`s balance 48/48. Screenshotted with `#agreement`.

### 2026-10-19 — Admin "View Details": the landlord's tabs on the admin application page

On `admin/properties/{property}/applicants` each card's two buttons (View Application + Tenant Profile) became one **View Details** button → `admin/applications/{id}`. That page now has the **landlord's tabs**, read-only. **This supersedes the "three tabs commented out" follow-up above:** Agreement is back, and Prerequisites is replaced by Move-in Checklist.

| Tab | Content |
|---|---|
| **Application Info** | As built earlier today: details grid, the admin-only acknowledgement cards, the documents table |
| **Tenant Profile** | New partial `admin/applications/partials/tenant-profile-pane`, with the same sub-tabs from the same shared partials: Personal Info (**with the tenant's email/mobile**; the landlord only sees them after "Request for Contact info"), Previous Landlord (when the tenant rents, with reference answers + request status), Screening, Reference Check, Documents, Credit Score, **Background Check**, **Income Verification** |
| **Agreement** | The landlord's 7 rows (built earlier today), View + Download via `admin.applications.document` |
| **Move-in Checklist** | The landlord's 4 items + progress bar + the legacy Legal Agreement row, View only. "Provided by: You" reads **Landlord**. No upload / replace / remove / generate |

- **Communication:** stays hidden, as on the landlord page.
- **Deep links:** `?tab=` takes documents / tenant-profile / agreement / prerequisites, and `?sub=` takes the sub-tab. Anything else → Application Info / Personal Info.
- **Back button:** returns to the applicants cards or the All Applications list when the admin came from one, and otherwise defaults to the property's applicants page. The previous `str_starts_with()` check also matched the application page itself, so it now compares exact paths.

**Shared screening summaries:** the Background Check / Income Verification summaries moved from private methods in `Landlord\PropertyApplicationReviewController` to **`App\Support\ScreeningSummary`** (`backgroundCheck()` / `incomeVerification()`), which takes the landlord id:
- **Landlord page:** its wrappers pass `auth()->id()`, so it behaves exactly as before.
- **Admin page:** passes the property owner's id, so admin sees exactly what that landlord sees, behind the same payment gate.

The admin sub-tabs carry **no** Request / Open / Pay / invoice buttons.

Tested through the HTTP kernel, **33/33**:
- **Cards:** one View Details button per card on 2048, linking to the application page.
- **Applications 54, 60, 31:** for each, the four tabs, all 8 sub-tabs (7 when the tenant doesn't rent) and every pane render. There is no Communication pane and no `/landlord/` URL. Personal Info shows the tenant's email, and the checklist reads "Provided by: Landlord".
- **Matches the landlord:** the Background Check and Income Verification statuses equal the landlord's own page for the same application — 54 Completed / Verified, 60 Completed / Not requested, 31 Not requested / Not requested.
- **Deep links:** `?tab=tenant-profile&sub=income` and `?tab=prerequisites` open the right panes. The hidden `?tab=communication` falls back to Application Info.
- **Access:** a landlord gets 403.
- **Back button:** checked with a session client — from the cards, from the filtered list and on a reload.
- **Browser:** headless Chrome switched Tenant Profile → Background Check → Move-in Checklist → Agreement, each showing only its own pane. The Background sub-tab showed the real result: Completed, the note and the report PDF. Screenshotted.
- **Landlord side after the refactor:** the rating suite re-ran with the same results as before.

| File | Change |
|---|---|
| [app/Support/ScreeningSummary.php](app/Support/ScreeningSummary.php) | New — the two summaries, scoped by landlord id |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | The summary methods delegate to `ScreeningSummary` with `auth()->id()` |
| [app/Http/Controllers/Admin/PropertyApplicationController.php](app/Http/Controllers/Admin/PropertyApplicationController.php) | `show()` passes `$backgroundCheck` / `$incomeVerification` for the property's landlord |
| [resources/views/admin/applications/partials/tenant-profile-pane.blade.php](resources/views/admin/applications/partials/tenant-profile-pane.blade.php) | New — the read-only Tenant Profile tab |
| [resources/views/admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Tabs: Application Info / Tenant Profile / Agreement / Move-in Checklist; Agreement re-enabled; new Move-in Checklist pane + styles; Back button |
| [resources/views/admin/applications/applicants.blade.php](resources/views/admin/applications/applicants.blade.php) | One View Details button |

### 2026-10-19 — Admin Users: "Tenants & Landlords" and "System Users" tabs

`admin/users` used to exclude admins entirely (`role != 'admin'`). It now has two tabs with count badges:
- **Tenants & Landlords** (default): `role IN (tenant, landlord)`.
- **System Users** (`?tab=system`): every other role. Today that is the one admin; any role added later lands here automatically.

How the filters work with the tabs:
- **Keyword and status:** they apply to both tabs and to their counts.
- **Role dropdown:** offers only the open tab's roles (System Users reads the distinct non-tenant/landlord roles from the DB). A role that doesn't belong to the open tab is ignored, so `?role=admin` on Tenants & Landlords shows no admins.
- **Keeping the tab:** the filter form keeps the tab via a hidden `tab` input, the tab links keep keyword + status, and pagination keeps everything (`withQueryString()`).
- **Existing links:** dashboard links like `?role=tenant` still land on Tenants & Landlords.
- **Unchanged rows:** an admin row shows "—" for rating and no status/delete controls for your own account.

Also fixed: the status filter was applied twice in `index()`. The empty row spanned 6 of 7 columns; it now spans all 7, with a per-tab message.

Tested through the HTTP kernel:
- **Default tab:** Tenants & Landlords 37 / System Users 1, equal to the DB (`withTrashed`). Page 1 has 10 rows with no admin, and the role options are tenant / landlord.
- **System Users:** 1 row (the admin account), role options admin.
- **Role filters:** `?role=tenant` → tenants only. `?role=admin` on the platform tab and `?tab=system&role=tenant` are both ignored.
- **Keyword search:** it narrows the rows and both badges (1/0).
- **Empty System Users:** the message spans all 7 columns.

A few first-pass failures were test artefacts: the sidebar's active "Users" link matched first, and the option capture overflowed into the Status select. Screenshotted.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php) | `index()`: `tab`, per-tab counts, tab-scoped role filter, single status filter |
| [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php) | Tabs; hidden `tab`; role options per tab; empty row colspan 7 |

### 2026-10-19 — Roles & permissions: system users, new roles, per-page access

The Super Admin can now create **roles**, choose which admin pages each role can open, and add **system users** with one of those roles. A system user signs in on `/secret-admin/login` (or by OTP) and sees only the menus their role allows. Every other admin URL returns 403.

**Model**
- `users.role` holds the role name. `admin` is the **Super Admin**: a locked row in `roles`, always full access, can't be edited or deleted. `tenant` / `landlord` are platform roles, are not in `roles`, and never get into the admin panel. Any other name in `roles` is a system role.
- `permissions`: one row **per named admin route**, grouped by the sidebar menu it belongs to. 104 rows across 18 menus today. `permission_role` stores which routes each role may open.
- The list fills itself: `AdminAccess::sync()` reads every named route behind the `admin.panel` middleware, gives it a menu (`AdminAccess::MENUS`, longest prefix wins) and a readable label, and deletes rows for routes that no longer exist. It runs on `php artisan permissions:sync`, on opening `admin/roles`, and on "Sync admin pages". A new admin route therefore shows up in the role editor with no extra work. If its name doesn't match a prefix in `MENUS`, it is listed under "Other".

**Enforcement**
- New middleware `admin.panel` (`App\Http\Middleware\AdminPanelAccess`) replaces `role:admin` on both admin route groups (`/admin/*` and `/complaints/*`). It allows the Super Admin everything, and a system user only the routes ticked for their role. A JSON request gets a JSON 403.
- Always allowed: `admin.logout` and `admin.no-access`.
- **Super Admin only**, never grantable: `admin.roles.*` and `admin.system-users.*`. Otherwise a role that could edit roles could grant itself everything.
- After login a system user lands on the dashboard if allowed, otherwise on the first allowed list page, otherwise on `admin/no-access` ("No pages are allowed for your role yet"). A suspended system user is refused at login.
- **Sidebar:** each admin menu item is wrapped in `AdminAccess::can('<its list route>')`. Treeviews use `canAny()`, so a parent with no allowed child is hidden. "Roles & Permissions" (after Users) is Super Admin only.
- **Navbar:**
  - The bell only shows when the role may open Notifications.
  - The ticket dropdown only shows when it may open Support Tickets.
  - Logout uses `admin.logout`.
  - The label shows the role's name, e.g. "(Support Agent)".
- **Notifications:** a system user gets the admin feed only when allowed Notifications, and only the items whose page the role may open (`prop` → properties, `bgc` → background check, `tkt` → tickets, `kyc` → KYC).
- **Users page:**
  - Changing, suspending, deleting, restoring or permanently deleting a **system** user is Super Admin only, both in the buttons and server-side (`UserController::denySystemUser()`). Without this, a role allowed the Users pages could suspend or delete the Super Admin.
  - The System Users tab gets **Add System User** + **Roles** buttons and a per-row **Edit** (Super Admin only).
  - The role filter and column show the role's display name.
- Hard-coded `role === 'admin'` checks were switched to the panel-user check where they decide admin behaviour on a shared page:
  - `Landlord\BackgroundCheckController`, used by the admin background-check routes (×7).
  - The three background-check views' invoice/back links.
  - `TicketController::show()`, now `allows($user, 'admin.tickets.show')`.
  - The Password tab on `/profile`.
  - Rating columns on the users page / `UserRatingController`: system users have no ratings.
  - The OTP login redirect.

**Pages:**

| Page | URL | Who |
|---|---|---|
| Roles list | `admin/roles` | Super Admin |
| Add / edit role | `admin/roles/create`, `admin/roles/{role}/edit` | Super Admin |
| Add / edit system user | `admin/system-users/create`, `admin/system-users/{user}/edit` | Super Admin |
| No access | `admin/no-access` | any panel user |

- **Roles list:** pages-allowed and user counts, plus Sync. Delete is disabled while the role has users.
- **Role editor:** name, optional key (slug, made from the name when blank; `admin` / `tenant` / `landlord` are reserved), description, and a card per menu. Each card has a "tick all" checkbox, a show/hide list of its pages (label + route name), and live counts; Allow all / Clear all apply to every menu. Renaming a role's key also renames `users.role` for its users.
- **System user form:** name, email, mobile, role, status, password + confirm (optional on edit). You can't change your own role or status.

**Two schema facts this needed:**
- `users.role` was `enum('admin','landlord','tenant')`, so MySQL rejected any new role ("Data truncated for column 'role'"). Migration `2026_10_19_000001` widens it to `VARCHAR(50)` with raw `MODIFY` (same nullability, `'tenant'` default and collation; no data changes). It is skipped on non-MySQL drivers. Its `down()` refuses while any user holds a system role.
- `users.country` / `province` / `city` are `NOT NULL` with no default, so a system user (who has no address) is saved with empty strings.

**Fixed on the way:** `UserController::forceDelete()` read `$user` before loading it, so **permanent delete has always failed**. It now loads the user first.

**Tested** end to end through the real HTTP kernel with a cookie-carrying client (real CSRF tokens, real `/secret-admin/login` POSTs), inside a rolled-back transaction — **60/60**.

*Super Admin:*
- Logs in and lands on the dashboard.
- `admin/roles` lists Super Admin and the sidebar shows Roles & Permissions.
- The role form lists all 104 permissions; the system-user form renders; the System Users tab shows Add System User.

*Roles:*
- A role with 5 ticked pages saves with exactly 5. Its edit form re-ticks the same 5.
- Rejected: key `tenant`; a blank key made from "Landlord" (422 "That role name is reserved."); a duplicate (422 "already exists").
- The locked role's edit page → 403.

*System user — creation:*
- Created with the role and a hashed password.
- Role `landlord` rejected.
- Edit form 200; the users tab shows its Edit link and "Support Agent".

*System user — signed in:*
- Lands on its first allowed page (`admin/notifications`). `admin/tickets` 200.
- The sidebar shows only Support Tickets + Users, not Dashboard, Properties, Settings or Roles.
- Navbar shows "(Support Agent)", uses `admin.logout`, and shows the ticket dropdown.
- 403 on dashboard, properties, settings, roles, system-users/create, tenant-applications and payments.
- On the users page: no Add System User and no system-user Edit links. Suspending the Super Admin → 403 (status unchanged); delete → 403.
- **Granting KYC live:** its feed gains the same 5 KYC items the Super Admin sees, the sidebar gains Tenant KYC and `admin/kyc-reviews` → 200. Removing it → 403 again.
- Logout 302.

*Access edge cases:*
- A suspended system user is refused at login.
- A role with no pages lands on `admin/no-access`, which renders.
- Tenant and landlord get 403 on `admin/tickets` and `admin/roles`.

*Deletion and Super Admin:*
- A role with users isn't deleted, an empty one is, the locked role never is.
- The Super Admin still gets 200 on 7 admin pages.

Nothing survived the rollback (roles = `admin`, probe user gone).

*Browser and SQL:*
- Headless Chrome screenshots of the roles list, role editor and system-user form at 1440px.
- At a true 375px the role editor doesn't overflow (`scrollWidth 365/375`). Its JS works: menu tick-all, indeterminate state, Allow all = 104, Clear all = 0, show/hide with `aria-expanded`.
- First screenshot caught the role Description input turning into a CKEditor — `layouts.admin` converts any `#description`. The id is now `role-description`; **any new form field must avoid `id="description"` for the same reason**.
- `DB/deploy_2026_10_19_roles.sql` run twice on a scratch copy of `users` with the old enum: 0 errors; `users`, `roles`, `permissions`, `permission_role` identical to local in columns and indexes; user roles unchanged.
- `php -l` on every changed PHP; `php artisan view:cache`; `route:list`.

**Not affected by this, but worth knowing:** `php artisan test --filter=Auth` fails 18/18 on SQLite, already before this change. The older migration `2025_07_29_164758_update_user_role_enum` runs `ALTER TABLE users MODIFY role ENUM(...)`, which SQLite can't parse. So the stock test suite can't run until that migration (and the other raw-`MODIFY` ones) skip non-MySQL drivers.

**Deploy:** run `DB/deploy_2026_10_19_roles.sql` (or the two migrations) **before** uploading the files, then `php artisan permissions:sync` once (opening `admin/roles` as the Super Admin does the same).

| File | Change |
|---|---|
| [database/migrations/2026_10_19_000000_create_roles_and_permissions_tables.php](database/migrations/2026_10_19_000000_create_roles_and_permissions_tables.php) | New — `roles`, `permissions`, `permission_role`; seeds the locked Super Admin role |
| [database/migrations/2026_10_19_000001_change_users_role_to_varchar.php](database/migrations/2026_10_19_000001_change_users_role_to_varchar.php) | New — `users.role` enum → `VARCHAR(50)` |
| [app/Models/Role.php](app/Models/Role.php), [app/Models/Permission.php](app/Models/Permission.php) | New models |
| [app/Support/AdminAccess.php](app/Support/AdminAccess.php) | New — `isPanelUser`, `allows`/`can`/`canAny`, `homeUrl`, menu map, `sync()` |
| [app/Http/Middleware/AdminPanelAccess.php](app/Http/Middleware/AdminPanelAccess.php), [bootstrap/app.php](bootstrap/app.php) | New `admin.panel` middleware + alias |
| [app/Console/Commands/SyncAdminPermissions.php](app/Console/Commands/SyncAdminPermissions.php) | New — `permissions:sync` |
| [app/Http/Controllers/Admin/RoleController.php](app/Http/Controllers/Admin/RoleController.php), [Admin/SystemUserController.php](app/Http/Controllers/Admin/SystemUserController.php) | New |
| [resources/views/admin/roles/index.blade.php](resources/views/admin/roles/index.blade.php), [roles/form.blade.php](resources/views/admin/roles/form.blade.php), [system_users/form.blade.php](resources/views/admin/system_users/form.blade.php), [no-access.blade.php](resources/views/admin/no-access.blade.php) | New views |
| [routes/web.php](routes/web.php) | Both admin groups `role:admin` → `admin.panel`; `admin.roles.*`, `admin.system-users.*`, `admin.no-access` |
| [app/Http/Controllers/Auth/AdminLoginController.php](app/Http/Controllers/Auth/AdminLoginController.php), [Auth/OtpLoginController.php](app/Http/Controllers/Auth/OtpLoginController.php), [Middleware/RedirectIfAuthenticatedByRole.php](app/Http/Middleware/RedirectIfAuthenticatedByRole.php) | System users sign in (suspended refused) and land on `homeUrl()` |
| [resources/views/layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | Admin menus gated per permission; Roles & Permissions (Super Admin) |
| [resources/views/layouts/partials/navbar.blade.php](resources/views/layouts/partials/navbar.blade.php), [layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Bell / tickets / logout / role label for system users |
| [app/Services/NotificationFeed.php](app/Services/NotificationFeed.php) | `forSystemRole()` — admin feed filtered by the role's pages |
| [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php), [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php) | Super-Admin-only changes to system users; Add/Edit buttons; role labels; `forceDelete()` fix |
| [app/Http/Controllers/Landlord/BackgroundCheckController.php](app/Http/Controllers/Landlord/BackgroundCheckController.php), [TicketController.php](app/Http/Controllers/TicketController.php), [Admin/UserRatingController.php](app/Http/Controllers/Admin/UserRatingController.php), background-check views, [profile/edit.blade.php](resources/views/profile/edit.blade.php) | `role === 'admin'` → panel-user / permission checks |
| [DB/deploy_2026_10_19_roles.sql](DB/deploy_2026_10_19_roles.sql) | New — live-server SQL, re-runnable |

### 2026-10-22 — Admin application page: acknowledgements as table rows with an info popup

On `admin/applications/{id}` (Application Info tab), the two separate cards **Required Documents Acknowledged** and **Consent Acknowledged** are now rows at the bottom of the **Application Details** table, under Lease Agreement Consent. Each row shows a green "N points accepted" badge, the acknowledged time and the highlighted **info button** (`info-pulse-btn`, the same one landlord Create Property uses). The button opens a read-only popup (`#docAcksModal` / `#consentAcksModal`) listing the accepted points, numbered. The consent popup includes each point's description. A row only renders when that acknowledgement exists. The old cards are commented out in place.

Tested: rendered applications 54 and 60 through the HTTP kernel (both 200, with 4 document + 2 consent acks each). Each has one row, one button and one popup per acknowledgement, no old card left and no comment text leaked. Opened both popups in headless Chrome against the real CSS. They show the correct points and the button sits beside the time. Screenshotted. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Two rows + info buttons in Application Details; two popups; old cards commented out; `.ack-row` / `.ack-modal-list` styles |

### 2026-10-22 — Property ID next to the property name on the landlord application page

The header of `landlord/applications/{id}` (every tab) now shows the property's `property_identifier` as a `badge badge-dark` + `fa-hashtag` beside "Property: {name}", using the same convention as the property lists and the tenant apply page. The badge is hidden when the identifier is null.

Tested: rendered `landlord/applications/54?tab=tenant-profile` through the HTTP kernel as the owning landlord. It returned 200, with the badge reading `ASR-290826-000022` (matching the DB). Screenshotted at 1440px. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Property ID badge in the header |

### 2026-10-22 — Landlord application page header redesigned

The header card on `landlord/applications/{id}` (shown above every tab) was three loose columns with large empty gaps. The Application ID and status sat far right and the Back button was alone at the bottom. It is now:
- **Top bar:** "APPLICATION" + `# ASR-PA-…` badge + status badge (same `landlordStatusLabel()` wording), with **Back** on the right.
- **Three equal panels** (`col-lg-4`, stacked on phones):
  - **Tenant:** photo (`avatar_url`, dummy avatar fallback), name, Tenant ID, rating stars → ratings page.
  - **Property:** cover thumbnail (`partials.property-cover-thumb`), name, property ID badge, city/province.
  - **Application:** Applied On, Requested Move-in, plus Final Move-in and Agreement No. when set.
- **Action bar:** Rate / View Rating, File / View Complaint, Background Check, Reject Application and the "rate from {date}" note, all in one row. The visibility rules are unchanged, and the bar is hidden when it would be empty.

Styles are `.app-head-*` in the page's `@push('styles')`. The old header markup was replaced, not commented out, because it contained Blade comments.

Tested: rendered through the HTTP kernel as the owning landlord for application 54 (Approved), 60 (Approved) and 59 (Pending). All returned 200 with 3 panels and the property ID. Background Check and Reject show on the Pending application only. Screenshotted at 1440px (panels side by side) and at 375px in an iframe (panels stacked, nothing cut off). `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Header card rebuilt as top bar + three panels + action bar |

### 2026-10-22 — Landlord Tenant Profile → Personal Info: no repeat of the header

The redesigned header on `landlord/applications/{id}` already shows the tenant's photo, name and Tenant ID, so the **Personal Info** sub-tab no longer repeats them. The photo + name block and the Tenant ID row are hidden there. First/Middle/Last Name, Registered On and Rental Status stay. This uses a new `$showIdentity` flag on `partials/tenant-profile/personal-info` (default `true`). Only the landlord page passes `false`, so the tenant's own profile and the admin tenant-application page are unchanged.

Tested through the HTTP kernel for application 54's tenant:
- **Landlord tab:** 200, no identity block, no Tenant ID row, First Name still there.
- **Tenant page (`tenant/application/show`) and admin page (`admin/tenant-applications/{profile}`):** both 200, both still showing the identity block and the Tenant ID row.

`php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/partials/tenant-profile/personal-info.blade.php](resources/views/partials/tenant-profile/personal-info.blade.php) | `$showIdentity` flag around the photo/name block and the Tenant ID row |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Passes `'showIdentity' => false` |

### 2026-10-22 — Landlord application header: Application panel removed

Per the user, the header on `landlord/applications/{id}` now shows only the **Tenant** and **Property** panels, side by side as `col-md-6` (stacked below 768px). The **Application** panel (Applied On, Requested Move-in, Final Move-in, Agreement No.) is commented out in place, because these dates already appear on the page:
- Requested Move-in under Application Info → Application Details.
- Final Move-in and the Agreement Number on the Agreement tab.

Applied On is not on this page at all now. It never was before the redesign; it shows on the applicants cards.

Tested: rendered application 54 through the HTTP kernel. It returned 200 with 2 panels and no comment text in the HTML, and Requested Move-in, Final Move-in and the agreement number are still present elsewhere on the page. Screenshotted at 1440px. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Application panel commented out; Tenant/Property panels `col-lg-4` → `col-md-6` |

### 2026-10-22 — "View Your Rating (n/5)" button renamed "View Rating Details"

On `landlord/applications/{id}`, the header button shown once the landlord has rated the tenant now reads **View Rating Details**. The score is no longer in the label; it is still in the popup it opens (`#rateTenantModal`, unchanged). Tested: application 54 renders 200 with the new label, no old label left, and the button still targets the rating popup. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Button label |

### 2026-10-22 — Landlord "Tenant Rating" popup tidied

In `#rateTenantModal` on `landlord/applications/{id}`:
- **Property** row removed from Tenant Details (commented out in `$rtSummary`). This applies to both the read-only view and the Rate form, which share that list. Tenant Details is now Tenant, Application #, Final Move-in.
- **Rating Details order:** Rating, Rated By, Rated Date. Rating and Rated Date were swapped.
- **Comment:** now a **Comment** table row like the other fields, shown **only when there is a comment**. A blank or whitespace-only comment hides it. It replaces the separate grey box that showed "—".

Tested through the HTTP kernel, with the comment changes made inside a rolled-back transaction:

| Case | Popup rows |
|---|---|
| Application 54 as stored (no comment) | Tenant / Application # / Final Move-in / Rating / Rated By / Rated Date, no comment box |
| With a two-line comment | the same plus Comment, showing the text |
| Whitespace-only comment | no Comment row |
| Rate form on application 34 | 200, without Property |

`php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | `$rtSummary` Property commented out; Rating Details rows reordered; comment as a conditional row |

### 2026-10-22 — Landlord "Your Complaint" popup tidied

In `#complaintTenantModal` on `landlord/applications/{id}`:
1. **Property** row removed from Tenant Details (commented out in `$cpSummary`). This applies to both the read-only view and the File Complaint form.
2. The right-hand heading **Complaint Details** is now **Your Complaint Details**.
3. The document link reads **View** (was "View document"), with an `aria-label` saying it opens in a new tab.
4. **Admin decision** rows now come at the end of the table, after a heavier divider: **Status**, **Rejected On / Approved On** and **Reject Reason** (rejected only). There is no decision-date column, so the date is the complaint's `updated_at`; a filed complaint is only ever updated by the admin's approve/reject. A pending complaint shows only Status.
5. The landlord's remark is a **Your Remark** table row instead of a grey box. It is shown only when non-blank.
6. The status sentence ("Rejected by an admin. It is not shown to other landlords." and its pending/approved versions) is no longer rendered. `$cpNote` is still defined but unused.

Tested through the HTTP kernel on application 54. The pending and approved cases ran inside a rolled-back transaction:

| State | Right-hand rows |
|---|---|
| Rejected (stored) | Complaint ID / Filed On / Document / Your Remark / Status / Rejected On / Reject Reason |
| Pending, no remark | Complaint ID / Filed On / Document / Status |
| Approved | Complaint ID / Filed On / Document / Your Remark / Status / Approved On |

In every state: no property name, no status sentence, no remark box. Screenshotted at 1440px. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | `$cpSummary` Property commented out; right column rebuilt; `.cp-decision-start` divider style |

### 2026-10-22 — "Your Complaint" popup: row order

Right-hand table in `#complaintTenantModal` now reads: Complaint ID, Document, Your Remark, **Filed On**, then Status, Reject Reason, **Rejected On / Approved On**. Filed On moved below the remark; the decision date moved below the reject reason.

Tested on application 54: the rejected state renders in that order. Pending with no remark and approved were run inside a rolled-back transaction. Pending ends Filed On, Status; approved ends Status, Approved On. `php artisan view:cache`.

### 2026-10-22 — "Your Complaint" popup: admin decision shown as an "Admin Response" block

In `#complaintTenantModal` on `landlord/applications/{id}`, the admin's decision rows (Status, Reject Reason, Rejected On / Approved On) moved out of the landlord's own Complaint Details table into a separate block. It has its own heading, **Admin Response** with a `fa-user-shield` icon, and a tint and left border that follow the outcome:

| Status | Look | Rows |
|---|---|---|
| Rejected | red tint, red left border | Status, Reject Reason, Rejected On |
| Approved | green | Status, Approved On |
| Pending | amber | Status + "Awaiting admin review" |

The block is a `<section aria-labelledby>`. The colour is not the only cue: the heading and the status badge carry the meaning too. The earlier `.cp-decision-start` divider rule was replaced by the `.cp-admin-*` styles.

Tested through the HTTP kernel on application 54. Rejected is the stored state; pending and approved ran inside a rolled-back transaction, and the complaint was verified back to `rejected` afterwards. All three render 200 with the right class and rows. Rejected and pending screenshotted at 1440px. `php artisan view:cache`.

### 2026-10-22 — "Your Complaint" popup: document View as an eye button

The Document row's link in `#complaintTenantModal` is now an outlined eye button (`btn btn-sm btn-outline-info` + `fa-eye`), the same as the other document View buttons on this page. It replaces the plain text link with a PDF icon. It still opens in a new tab rather than the in-page document viewer, because that viewer is itself a modal and Bootstrap 4 can't stack two. Tested on application 54: the page renders 200, the eye button is present and no PDF icon is left. Screenshotted. `php artisan view:cache`.

### 2026-10-22 — "Your Complaint" popup: Admin Response full width

The **Admin Response** block in `#complaintTenantModal` moved out of the right column to a full-width section under both columns. It fills the empty space that used to sit under Tenant Details. It is a horizontal table (`.cp-admin-table`, inside `.table-responsive`) with labels across the top (STATUS / REJECT REASON / REJECTED ON or APPROVED ON) and the values on one row underneath, keeping the outcome tint:

| Status | Columns |
|---|---|
| Rejected | Status, Reject Reason, Rejected On |
| Approved | Status, Approved On |
| Pending | Status + "Awaiting admin review" |

Tested through the HTTP kernel on application 54. Rejected is the stored state; pending and approved ran inside a rolled-back transaction, and the complaint was verified back to `rejected` afterwards. All three render 200 with the right columns. Rejected and pending screenshotted at 1440px. `php artisan view:cache`.

### 2026-10-22 — "Your Complaint" popup: Tenant + Complaint details in one table

The two side-by-side tables in `#complaintTenantModal` (Tenant Details | Your Complaint Details) are now **one 4-column table** (`.cp-one-table`). A header row names the two halves, and each body row is *tenant label | value | complaint label | value*, with a heavier divider between the halves:

| Left (tenant) | Right (your complaint) |
|---|---|
| Tenant | Complaint ID |
| Application # | Document (eye View button, new tab) |
| Final Move-in | Your Remark (only when given) |
| — | Filed On |

The right-hand order is unchanged. When the remark is blank the table is 3 rows with no empty cell. Values are built in `@php` and every user value goes through `e()`. The Admin Response block below is unchanged.

Tested through the HTTP kernel on application 54, with a remark (stored) and without (rolled-back transaction): both render 200 with one table and 4 cells per body row, in the order above. Screenshotted at 1440px. `php artisan view:cache`.

### 2026-10-22 — "Tenant Rating" popup: Tenant + Rating details in one table

The read-only view of `#rateTenantModal` on `landlord/applications/{id}` now uses the same single 4-column table as the complaint popup (`.cp-one-table`). A header row reads Tenant Details | Rating Details, and the body rows pair Tenant / Rating, Application # / Rated By, Final Move-in / Rated Date. A Comment row is added on the right only when the comment is non-blank. The `.cp-one-table` styles were un-scoped from `#complaintTenantModal` so both popups share them. The Rate form (shown before a rating exists) is unchanged.

Tested through the HTTP kernel on application 54. Without a comment (the stored state) there are 3 body rows. With a two-line comment (rolled-back transaction) there are 4 body rows, each with 4 cells. The rating was verified back to `comment = NULL` afterwards. The complaint popup still renders its table. Screenshotted at 1440px. `php artisan view:cache`.

### 2026-10-22 — Admin "All Applications" renamed "Property Applications"

The admin sidebar item, the list page's title and heading (`admin/applications`), the two "Back to …" buttons (applicants cards and the application page) and the role editor's menu group are now **Property Applications**. Route names and URLs are unchanged, so links and permissions keep working. The menu group name lives in `AdminAccess::MENUS` and is copied onto `permissions.menu`, so `php artisan permissions:sync` was run: the 4 rows now read "Property Applications", with none left under the old name. **On the live server run `php artisan permissions:sync` (or open `admin/roles` as the Super Admin) after uploading.**

Tested: as admin, `admin/applications`, `admin/properties/2048/applicants` and `admin/roles/create` all return 200 with the new name and no "All Applications" text. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | Menu label |
| [resources/views/admin/applications/all.blade.php](resources/views/admin/applications/all.blade.php) | Title + heading |
| [resources/views/admin/applications/applicants.blade.php](resources/views/admin/applications/applicants.blade.php), [admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Back button text |
| [app/Support/AdminAccess.php](app/Support/AdminAccess.php) | Menu group name |

### 2026-10-22 — "Tenant Track Record" card under Rental Status (landlord + admin)

The empty space under **Rental Status** on the tenant-profile **Personal Info** tab now holds a **Tenant Track Record** card, on three pages:
- `landlord/applications/{id}?tab=tenant-profile`
- `admin/applications/{id}?tab=tenant-profile`
- `admin/tenant-applications/{profile}`

The tenant's own profile page does not get it.

- **Ratings from landlords:** the average (e.g. 4.0) with stars (half star supported), the rating count, and a 5→1 bar breakdown with per-star counts (screen-reader text on each bar). **View all** goes to the ratings list: `landlord.tenants.ratings.index` for landlords, `admin.users.ratings.index` for admin. With no ratings it reads "Not rated by any landlord yet."
- **Complaints:** a count badge (red when > 0, green at 0) and the latest 3 (complaint ID, filed date, filed by).
  - **Landlord** sees **approved complaints only**, the same rule as `Landlord\TenantComplaintController@index`, with a note saying so. **View all** goes to `landlord.tenants.complaints.index`.
  - **Admin** sees **every** complaint, with Pending / Approved / Rejected count chips and a status badge per row. Each row's eye **View** opens that complaint in the admin complaint popup (`complaints/tenant?status=…&open=id`).
  - With nothing to show: "No complaints filed against this tenant" (admin) / "No approved complaints against this tenant" (landlord), with a green check.

Data comes from the new `App\Support\TenantTrackRecord::for($tenant, $forAdmin)`, called in the three controllers. The card is `partials/tenant-profile/track-record`, included by `personal-info` through a new optional `$trackRecord`. When a tenant has no profile yet, the card gets its own column.

Tested through the HTTP kernel for application 54's tenant (1 rating; 1 complaint, stored as rejected):
- **Landlord:** sees the 4.0 rating and **0** complaints (the rejected one is hidden).
- **Admin, both pages:** see the complaint as Rejected, with chips 0/0/1.
- **Tenant's own page:** no card.
- **Approved case** (rolled-back transaction, complaint set to approved): the landlord now sees it with the "Only complaints approved…" note; admin's chips read 0/1/0.
- **Links:** every link in the card returns 200, and the admin View lands on the complaint list with that complaint's popup present.
- **Clean tenant (application 60):** shows both empty states on the landlord and admin pages.

Screenshotted the admin and landlord views at 1440px. `php -l` on all changed PHP; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Support/TenantTrackRecord.php](app/Support/TenantTrackRecord.php) | New — ratings average/distribution, complaint counts + latest 3, per-audience visibility and links |
| [resources/views/partials/tenant-profile/track-record.blade.php](resources/views/partials/tenant-profile/track-record.blade.php) | New — the card + its styles |
| [resources/views/partials/tenant-profile/personal-info.blade.php](resources/views/partials/tenant-profile/personal-info.blade.php) | Optional `$trackRecord`, rendered under Rental Status |
| [Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php), [Admin/PropertyApplicationController.php](app/Http/Controllers/Admin/PropertyApplicationController.php), [Admin/TenantProfileApprovalController.php](app/Http/Controllers/Admin/TenantProfileApprovalController.php) | `show()` passes `$trackRecord` |
| [landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php), [admin/applications/partials/tenant-profile-pane.blade.php](resources/views/admin/applications/partials/tenant-profile-pane.blade.php), [admin/tenant_applications/show.blade.php](resources/views/admin/tenant_applications/show.blade.php) | Pass `trackRecord` to `personal-info` |

### 2026-10-22 — Tenant Track Record: hidden when there is nothing to show

The card no longer shows empty states:
- The **Ratings** half renders only when the tenant has at least one rating.
- The **Complaints** half renders only when the viewer has at least one complaint they may see. For a landlord that means approved complaints only.
- The whole **Tenant Track Record** section, heading included, is not rendered when both halves are empty.

`TenantTrackRecord::for()` returns a new `has_any` flag. `personal-info` treats a record with `has_any = false` as no record, so a tenant without a profile doesn't get an empty column either. The "Not rated by any landlord yet" and "No complaints…" messages were removed.

Tested on application 54's tenant inside a rolled-back transaction (data verified restored: 1 rating, 1 rejected complaint):

| Data | Admin | Landlord |
|---|---|---|
| 1 rating + 1 rejected (stored) | ratings + complaints | ratings only |
| 1 rating + 1 approved | both | both |
| no rating + 1 approved | complaints only | complaints only |
| no rating + 1 rejected | complaints only | **no section** |
| nothing | **no section** | **no section** |

The admin tenant-profile page with no data also renders no section. All 200, with no empty column. `php -l`; `php artisan view:cache`.

### 2026-10-24 — Tenant Agreement tab: View / Download only when the file is on disk

On `tenant/applications/{id}?tab=agreement`, the **Agreement File Received** and **Signed Agreement File Sent** rows showed View + Download whenever the column was set, even when the file was missing from the `public` disk (so both buttons 404'd). They now render only when `Storage::disk('public')->exists()` finds the file (`$agreementFileExists` / `$signedFileExists`, computed in the page's top `@php` block). Column set but file missing → "— file not available —"; column empty → "— not uploaded —" as before. **Re-upload / Upload Signed Copy** still shows, so the tenant can replace a missing signed copy.

Tested through the HTTP kernel as application 54's tenant: both files are missing on this machine → 200, both rows read "— file not available —" with no View/Download, Re-upload still present. With both columns pointed at temporary PDFs inside a rolled-back transaction → View + Download in both rows. Probe files deleted, row restored.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | `$agreementFileExists` / `$signedFileExists`; both rows gated on them |

### 2026-10-24 — View / Download shown only when the file exists, project-wide

Follow-up to the entry above: the same rule now applies everywhere a stored file is linked (tenant, landlord and admin). New helper **`App\Support\StoredFile::exists($path)`** checks both places uploads live — the `public/` folder (`asset('public/'.$path)`: `upload/...`, `leasing_forms/...`) and the `public` disk (`storage/app/public`: `tenants/.../AGREEMENT/...`) — strips a leading `public/` / `storage/`, refuses `..`, and caches per request. Model shortcuts: `TenantDocument::file_exists`, `BackgroundCheckDocument::file_exists`, `Property::agreement_file_exists`.

When the DB has a path but the file is gone, the View/Download control is replaced by "File not available" (or "file missing" on the compact applicants-card tracker); upload / re-upload / delete controls are left alone so the file can be replaced. Status badges ("Uploaded") still follow the column.

Covered: application documents tables and Agreement / Move-in Checklist / Tenant Profile tabs on the tenant, landlord and admin application pages; landlord + admin applicant cards (Signed / Inspection steps, the send-record popup, and the Finalize / Generate modals' hidden file URLs); background-check report documents (`landlord/background/checked`, both tenant-profile panes); tenant profile documents, credit report and references; tenant wizard step 2 / step 3 / step 4; property agreement links (admin + landlord property list/show/form, tenant property page, apply page); property image galleries (missing photos are skipped); complaint documents (admin lists/popups, landlord + tenant complaint pages, popups); ticket documents; the admin Leasing Forms / Move-in Inspection Form tabs (filename shown as plain text when missing). Emails were not changed.

**Behaviour change:** `PropertyApplyController::prepareDocState()` now treats a saved profile document whose file is missing as "must upload", so the apply form asks for a fresh upload instead of reusing a file that isn't there (the view and `store()` share this, so they agree).

Tested through the HTTP kernel: 33 pages across tenant 1137, landlords 1130/1139 and admin all return 200 with no error page, and every file link on them (159) resolves — asset links to a file on disk, download routes to 200. Positive case: with app 54's agreement, signed copy and inspection report temporarily present (rolled back, probe files deleted), View/Download return on the tenant, landlord and admin agreement tabs and both applicant-card pages. `php -l` on changed PHP; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Support/StoredFile.php](app/Support/StoredFile.php) | New helper |
| [app/Models/TenantDocument.php](app/Models/TenantDocument.php), [BackgroundCheckDocument.php](app/Models/BackgroundCheckDocument.php), [Property.php](app/Models/Property.php) | `file_exists` / `agreement_file_exists` accessors |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | Missing prefill file → must upload |
| ~35 views (tenant / landlord / admin application, applicants, property, complaint, ticket, tenant-profile partials, wizard steps, admin required documents) | View/Download gated on `StoredFile::exists()` |

### 2026-10-24 — "Complaints" sub-tab under Tenant Profile on the landlord application page

`landlord/applications/{id}?tab=tenant-profile` has a **Complaints** sub-tab between Credit Score and Background Check (red count badge), rendered **only when the tenant has at least one complaint**. `?sub=complaints` opens it; with none it falls back to Personal Info.

Visibility (user decision, same day): **every complaint against the tenant, from any landlord, in any status** — pending, approved and rejected, each with its status badge and, in the popup, the admin's reject reason. This is wider than the Tenant Track Record card on Personal Info, which still counts approved complaints only. The "File Complaint" popup's note no longer promises "only approved complaints are shown to other landlords"; it now says landlords reviewing the tenant can see it with its review status. Built in `show()` as `$tenantComplaints`.

The tab lists Sl. No. / Complaint ID / Filed On / Filed By ("(you)" for own) / Property / Status / **View**. View opens a read-only popup (`#tenantComplaintModal{id}`, one per complaint, rendered outside every tab pane and outside the "File Complaint" popup's condition) laid out like "Your Complaint": one 4-column table — Complaint ID, Filed On, Filed By | Property (+ ID), Application #, Document (eye button, new tab, only when the file exists) — a full-width Remark row when given, and the tinted **Admin Response** block (Status, Reject Reason, Rejected/Approved On).

Tested through the HTTP kernel: app 61 as landlord 1142 — the tenant's rejected complaint #12 (filed by another landlord) shows: tab with badge 1, `?sub=complaints` opens it, popup with the reject reason; app 54 as landlord 1130 (who filed it) — same row marked "(you)"; with #12 set to approved / pending inside a rolled-back transaction the tab stays and the popup shows "Approved On" / "Awaiting admin review". Restored to rejected. App 60, whose tenant has no complaints, shows no tab. Sub-tab order verified: Personal > Previous Landlord > Screening > Reference Check > Documents > Credit Score > Complaints > Background Check > Income Verification. In headless Chrome against the live CSS/JS, clicking View opens the popup. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `show()` passes `$tenantComplaints` |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Complaints sub-tab (before Background Check) + pane; per-complaint read-only popups; `complaints` accepted by `?sub=`; File Complaint note reworded |

### 2026-10-24 — Tenant-profile Documents / Reference Check: View as an eye button with the in-page viewer

The **File** column of the Tenant Profile → Documents table, and the reference file link on Reference Check, were plain "View" text links. Both are now the same outlined eye button used by the other document View buttons (`btn btn-sm btn-outline-info` + `fa-eye`), and open the file in the in-page document viewer (`data-doc-preview` / `data-doc-download`, titled with the document's slot label or the reference's name); Ctrl/middle-click still opens a new tab via the `href`. Both partials are shared, so this applies to `landlord/applications/{id}?tab=tenant-profile`, `admin/applications/{id}?tab=tenant-profile` and the tenant's own `tenant/application/show`. That last page never included the viewer, so `@include('partials.document-preview')` was added to it (`@once`, so pages that already include it are unaffected).

Tested through the HTTP kernel: landlord app 61 (11 eye buttons), tenant 1137's profile (10) and admin app 61 (21) all return 200 with zero plain "View" links left and the viewer present exactly once. In headless Chrome on landlord app 61, clicking the first Documents eye button opens the viewer titled "ID Proof 1"; screenshotted the table.

| File | Change |
|---|---|
| [resources/views/partials/tenant-profile/documents.blade.php](resources/views/partials/tenant-profile/documents.blade.php) | View link → eye button + viewer attributes |
| [resources/views/partials/tenant-profile/references.blade.php](resources/views/partials/tenant-profile/references.blade.php) | Same for the reference file |
| [resources/views/tenant/application/show.blade.php](resources/views/tenant/application/show.blade.php) | Includes `partials.document-preview` |

### 2026-10-24 — Complaints sub-tab on the admin application page; Track Record stops repeating complaints

`admin/applications/{id}` → Tenant Profile gets the same **Complaints** sub-tab as the landlord page (between Credit Score and Background Check, red count, only when the tenant has a complaint, `?sub=complaints` supported, every complaint in any status). The list and the per-complaint popups moved into two shared partials so landlord and admin can't drift: **`partials/tenant-profile/complaints`** (the table) and **`partials/tenant-profile/complaint-modals`** (one read-only `#tenantComplaintModal{id}` each; include it outside the page's tab panes). The modals partial carries its own `@once` styles under `.tc-detail-modal` — the Admin Response tint rules on the landlord page were scoped to `#complaintTenantModal`, so the per-complaint popups added earlier today had rendered untinted; they now get the red / green / amber block.

"Hide it from the other place": on both application pages, when the Complaints tab is shown, the **Tenant Track Record** card on Personal Info no longer shows its complaints block (controllers set `hide_complaints` and recompute `has_any` from the ratings alone, so a tenant with complaints but no ratings shows no card). `admin/tenant-applications/{profile}` has no Complaints tab and keeps the card's complaints block.

Tested through the HTTP kernel: admin app 54 — sub-tab order ends `credit > complaints > background > income`, badge 1, 1 row, 1 popup, Track Record complaints block hidden and ratings still shown; `?sub=complaints` opens it; admin app 60 (no complaints) has no tab and `?sub=complaints` falls back to Personal Info; landlord app 61 and app 54 unchanged after the move to partials (badge 1, 1 row, 1 popup) with the Track Record complaints block hidden; `admin/tenant-applications/3016` still shows it. Headless Chrome on admin app 54 opened with `#tenant-profile`: Complaints → View opens the popup, and the rejected Admin Response computes to `rgb(253, 242, 242)` with a `rgb(198, 40, 40)` left border.

| File | Change |
|---|---|
| [resources/views/partials/tenant-profile/complaints.blade.php](resources/views/partials/tenant-profile/complaints.blade.php) | New — the complaints table |
| [resources/views/partials/tenant-profile/complaint-modals.blade.php](resources/views/partials/tenant-profile/complaint-modals.blade.php) | New — per-complaint popups + their styles |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Inline list/popups replaced by the two partials |
| [resources/views/admin/applications/partials/tenant-profile-pane.blade.php](resources/views/admin/applications/partials/tenant-profile-pane.blade.php) | Complaints sub-tab + pane |
| [resources/views/admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | `complaints` accepted by `?sub=`; includes the popups partial |
| [app/Http/Controllers/Admin/PropertyApplicationController.php](app/Http/Controllers/Admin/PropertyApplicationController.php) | `show()` passes `$tenantComplaints`; hides the Track Record complaints |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | Hides the Track Record complaints when the tab is shown |
| [resources/views/partials/tenant-profile/track-record.blade.php](resources/views/partials/tenant-profile/track-record.blade.php) | Complaints block respects `hide_complaints` |

### 2026-10-24 — "Request Income Verification" on the landlord's Tenant Profile → Income Verification sub-tab

`landlord/applications/{id}?tab=tenant-profile&sub=income` only offered **Open Full Report**, even when nothing had been requested. Now, while no request is out or done (status not `email_sent` / `in_progress` / `verified` — so also after a failed / expired / cancelled one) and the application isn't Rejected, the header shows **Request Income Verification** instead, posting to the same `landlord.income-verification.send` the applicants page uses. When the landlord still has to accept the income-verification terms (same rule `send()` enforces: no real request yet + `needsAcknowledgment`), it opens the shared `partials.required-documents-modal` (`#ivReqAckModal`, Accept disabled until every point is ticked); otherwise it submits directly. Once a request is out, Open Full Report returns. The empty-state text says what the button does. No double submit on either path.

On send, the tenant gets what `send()` already did: the **`IncomeVerificationMail`** (queued after commit) and, via `NotificationFeed::tenant()`, the **"Income verification requested"** bell notification + the dashboard card with the secure link. Nothing new was needed there.

**Security fix in the same change:** `Landlord\IncomeVerificationController::send()` had no ownership check, so any logged-in landlord could trigger a request (and its email to the tenant) for any application id. It now 403s unless the caller owns the property.

Tested on app 61 (landlord 1142, no request yet, 1 active consent point) with Inverite replaced by a fake and `Mail::fake()`: the sub-tab shows the button + popup + hint and no Open Full Report; another landlord's POST → 403; POST without the tick → refused, no row; with the tick → `email_sent` row, flash "Income verification email sent successfully.", the tenant's bell gets "Income verification requested — Tamal Das asked you to verify your income for New Property 150826" and the tenant dashboard lists it with the link; the page then shows "Request sent to tenant" and Open Full Report. Because the email is queued in `DB::afterCommit`, it was verified in a separate committed run: exactly one `IncomeVerificationMail` to the tenant's address; the probe's income-verification row and acknowledgment snapshot were deleted afterwards. Headless Chrome: the button opens the popup, Accept is disabled until the box is ticked, the hidden input carries the ticked id and the form posts to `/landlord/landlord/application/61/verify-income`.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `show()` passes `$ivAckItems`, `$ivNeedsAck` |
| [app/Http/Controllers/Landlord/IncomeVerificationController.php](app/Http/Controllers/Landlord/IncomeVerificationController.php) | `send()` ownership check |
| [resources/views/landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Request button (popup or direct), empty-state text, terms popup + no-double-submit JS |

**Deploy note:** on the live server `QUEUE_CONNECTION` must have a worker running (or be `sync`) for the queued tenant email to go out.

### 2026-10-24 — Income-verification emails are sent immediately, not queued (tenant never got the request email on live)

Reported on live: the landlord sent an income-verification request and the tenant got no email. Every other email in the app is sent synchronously (`Mail::send` / `->send()`), but the seven income-verification emails were **queued** (`->queue()` + `implements ShouldQueue`). The queue default is `database` (`config/queue.php`, `.env.example`), and the live server runs no queue worker, so those emails sat in the `jobs` table forever. Locally `QUEUE_CONNECTION=sync` sends queued mail at once, which is why it worked in testing.

All seven now use **`->sendNow()`** (plain `->send()` would still queue a `ShouldQueue` mailable): the request (`IncomeVerificationController::send`), the reminder and expired commands, and the three `IncomeVerificationCompleted` listeners (tenant / landlord / admin). Failures can't break the caller:
- `send()`'s mail runs in `DB::afterCommit`, which executes inside `DB::commit()` — a throw there would have landed in the catch and recorded a **failed** verification for a request that was actually created. It is now caught and logged, and the landlord sees "The income verification request was created, but the email to the tenant could not be sent. The tenant can still open it from their dashboard." instead of a false "sent successfully".
- The three listeners run inside the Inverite webhook, so each send is wrapped in try/catch + `Log::error` (verification id + error only).
- The two commands already had per-item try/catch.

Tested in the live configuration (`queue.default = database`, mail to the in-memory `array` mailer, Inverite faked, committed runs with every probe row deleted afterwards): the request email reached the tenant with **0** new rows in `jobs`; firing `IncomeVerificationCompleted` delivered all three completion emails (admin, landlord, tenant), again 0 jobs; with SMTP pointed at an unreachable host the request still succeeded (`email_sent` row), the failure was logged and the landlord got the honest message. No `->queue(` calls remain in `app/`. `php -l` on all six files.

**After deploying:** open `/queue-work` once on the live site to send the income-verification emails already stuck in the `jobs` table (it runs `queue:work --stop-when-empty`).

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/IncomeVerificationController.php](app/Http/Controllers/Landlord/IncomeVerificationController.php) | `sendNow` + try/catch in `afterCommit`; honest flash on mail failure; `Log` import |
| [app/Console/Commands/ExpireIncomeVerifications.php](app/Console/Commands/ExpireIncomeVerifications.php), [SendIncomeVerificationReminder.php](app/Console/Commands/SendIncomeVerificationReminder.php) | `queue` → `sendNow` |
| [app/Listeners/SendIncomeVerificationSuccessToTenant.php](app/Listeners/SendIncomeVerificationSuccessToTenant.php), [NotifyLandlordIncomeVerificationCompleted.php](app/Listeners/NotifyLandlordIncomeVerificationCompleted.php), [NotifyAdminIncomeVerificationCompleted.php](app/Listeners/NotifyAdminIncomeVerificationCompleted.php) | `queue` → `sendNow`, wrapped in try/catch |

### 2026-10-24 — Queue worker and scheduler without SSH / cron (`App\Support\BackgroundRunner`)

The live server is FTP-only, so nothing can run `php artisan queue:work` or the cron that `schedule:run` needs. Consequences found: queued mail never left the `jobs` table, and the three scheduled commands in `bootstrap/app.php` — `income-verification:sync` (every minute), `send-reminders` (09:00), `expire` (23:55) — **never ran on live**. The existing `/schedule-work` URL called `schedule:work`, an endless loop, so that request never returned.

**`App\Support\BackgroundRunner::tick()`** does that work from PHP (`Artisan::call` is an in-process function call, no shell needed), guarded by a cache lock so two runs never overlap:
- queued jobs in `jobs` → `queue:work --stop-when-empty --max-time=45`, only when there are pending jobs and the driver is `database`;
- `income-verification:sync` at most once a minute; `expire` at most once an hour (it only touches rows past their 7 days, so this just expires them on time); `send-reminders` once a day on the first tick after 09:00 (each verification is reminded once via `reminder_sent_at`). Intervals use atomic `Cache::add`, so concurrent requests can't double-run.

It is triggered two ways:
1. **Automatically** by **`RunBackgroundTasks`** middleware (appended to the `web` group) in `terminate()` — after Symfony has flushed the response with `fastcgi_finish_request` / `litespeed_finish_request`, so visitors don't wait — at most once a minute.
2. **Manually**: `/queue-work` and `/schedule-work` now both run it immediately and return a JSON summary (`throttle:6,1`).

On/off: `config('app.web_runner')` ← `WEB_RUNNER` in `.env` (read through config so it survives `config:cache`). Unset = on everywhere except `APP_ENV=local`, so local browsing never calls Inverite.

Same change: the two income-verification **invoice** emails (`IncomeVerificationPaymentController`) were `->send()` on `ShouldQueue` mailables, which queues them — now `sendNow()`; the admin copy reads admin/settings `ADMIN_EMAILS` before `env()`.

Tested in the live configuration (`queue.default = database`, `WEB_RUNNER=true`, mail to the `array` mailer, `Http::fake()`): a job dispatched to `jobs` was still pending after `GET /login` was handled and was processed in `terminate()` (jobs 1 → 0), with `sync` and `expire` run and `send-reminders` correctly waiting (it was 08:00 app time); a second page view inside the minute did not tick; `/queue-work` processed a pending job and reported `{"queue":"processed (pending before: 1, left now: 0)", ...}`; `/schedule-work` returned in 0.03 s; 0 Inverite calls. `enabled()`: local + unset → false, `WEB_RUNNER=true` → true, production + unset → true. `php -l` on all changed PHP; `route:list` shows both URLs.

| File | Change |
|---|---|
| [app/Support/BackgroundRunner.php](app/Support/BackgroundRunner.php) | New — the runner |
| [app/Http/Middleware/RunBackgroundTasks.php](app/Http/Middleware/RunBackgroundTasks.php) | New — triggers it after the response, max once a minute |
| [bootstrap/app.php](bootstrap/app.php) | Middleware appended to `web` |
| [routes/web.php](routes/web.php) | `/queue-work`, `/schedule-work` run the runner (no more endless `schedule:work`) |
| [config/app.php](config/app.php), [.env.example](.env.example) | `web_runner` / `WEB_RUNNER` |
| [app/Http/Controllers/Landlord/IncomeVerificationPaymentController.php](app/Http/Controllers/Landlord/IncomeVerificationPaymentController.php) | Invoice emails `sendNow`; admin emails from settings |

### 2026-10-24 — Profile dropdown in the top bar: dead zone under the check-mark fixed

Reported as "landlord dashboard top-bar profile dropdown not working". Clicking the name, the avatar or the right side of the toggle worked, but the green **check-mark badge** (`<sup>` in `layouts/partials/navbar.blade.php`, `position:absolute; left:-5px; z-index:1`) sits on top of the toggle's left edge, so any click there landed on the icon and nothing opened. Measured at 1440px for landlord 1142: toggle x 1179–1399, badge x 1174–1192. Same on every role whose badge shows (landlords, approved tenants). The badge now has `pointer-events: none` when it is the decorative check; the tenant's ⚠ KYC warning is a link and stays clickable.

Also: `public/admin/dist/js/script.js` (loaded on every `layouts.admin` page) initialised a colour picker on `#cp2` / `#cp3` unconditionally and threw `$picker_el.colorpicker is not a function` on every page that lacks the plugin. `init_colorpicker_fn()` now returns early when the element or the plugin is missing, and the script tag carries `?v=<filemtime>` so browsers pick up the fix.

Tested in headless Chrome against the real rendered pages, dispatching mousedown/mouseup/click on whatever element is under five points of the toggle (avatar, check-mark, left edge, name, right edge): before — check-mark and left edge did not open; after — all five open, for landlords 1142 and 1130, tenant 1137 and admin. The page now raises no error from our scripts (only the opaque cross-origin "Script error." from a CDN script). Same result at 800px. `node --check` on `script.js`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/layouts/partials/navbar.blade.php](resources/views/layouts/partials/navbar.blade.php) | Check-mark badge `pointer-events: none` |
| [public/admin/dist/js/script.js](public/admin/dist/js/script.js) | Colour-picker init guarded |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | `script.js?v=<filemtime>` |

### 2026-10-27 — Admin dashboard: "Property Approval – Pending" card

The **Admin – Landlord Dashboard** row on `admin/dashboard` starts with a new purple card, **Property Approval – Pending**, before "Background – Pending". It counts properties with `property_status = 'pending'` (new landlord properties waiting for admin approval) from the existing `$pendingProperties`. The number sits in the red `stat-pill-alert` chip while it is above 0 and is plain at 0. The card links to `admin/properties?status=pending`, the Pending tab of the admin property list, which uses the same rule.

Tested through the HTTP kernel as admin: 200, the card is first in the row, the count is 6 (= DB) in red, and it links to `?status=pending`. With every pending property set to approved inside a rolled-back transaction it reads 0 and plain; the count was 6 again after rollback. `php artisan view:cache`. Not screenshotted in a browser.

| File | Change |
|---|---|
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | New first card in the Admin – Landlord Dashboard row |

**Follow-up (same day):** the **Background – Pending** and **Income Verification – Pending** cards were removed from the Admin – Landlord Dashboard row, which now reads Property Approval – Pending, Active Landlords, Properties Listed, Landlord with more than 1 properties, Landlord Rating Pending. The same two counts are still on the tenant section's yellow cards. The markup is kept in place inside `@if (false)` (it contains Blade comments, so a `{{-- --}}` wrapper would break); change it to `true` to restore. Checked through the HTTP kernel: 200, the landlord row lists exactly those five cards, the tenant section's two cards are still present, and no comment text leaked. `php artisan view:cache`.

### 2026-10-27 — Blue banner header on the two landlord property emails

The "Your newly created property is currently under review" email (`emails/landlords/properties/created`) and the "Property Status Updated on AssuredRent" email (`emails/landlords/properties/status_updated`) now open their white card with the layout's existing blue banner (`@section('banner')`, `#1f4b99`, white title): **Property Under Review** and **Property Status Updated**. The layout hides its plain heading whenever a banner is set, so the "Hello {name}," greeting moved into the top of each email's content as an `<h2>`; the rest of the body is unchanged.

Tested by rendering both views with sample data: each has exactly one banner with the right title, the greeting appears once in the body (the other match is the `<title>` tag), and no leftover plain `<h1 class="h1">` heading. Screenshotted both in headless Chrome. Not sent through SMTP.

| File | Change |
|---|---|
| [resources/views/emails/landlords/properties/created.blade.php](resources/views/emails/landlords/properties/created.blade.php), [status_updated.blade.php](resources/views/emails/landlords/properties/status_updated.blade.php) | `banner` section + greeting moved into the content |

### 2026-10-27 — `register/details`: address autocomplete opens "N Addresses" rows like the landlord form

Canada Post returns two kinds of suggestion rows. A real address (`Next: Retrieve`, e.g. "350 36 St NE / Calgary AB T2A 5W8") was already filled correctly. A street or building group (`Next: Find`, e.g. "36 St NE / Calgary AB T2A - 177 Addresses") was not: `register-details` parsed the row's text, so picking it filled House No "36", Street "St NE", City "Calgary AB T2A - 177 Addresses", and no province or postal code. The landlord property form doesn't fill anything from such a row; it drills down so the user picks a real address.

The register page now does the same. Picking a group row leaves the fields untouched and opens the group in the same dropdown (new `openGroup()`), listing the addresses inside it; picking one of those retrieves and fills all six fields. Unlike the landlord form's drill-down, which re-searches the text and often gets more group rows back, this uses Canada Post's **`LastId`**: `api/address/find` accepts an optional `last_id`, passed through `CanadaPostService::findAddresses()` as `LastId` (capped at 200 characters). Without `last_id` the API behaves exactly as before, so the landlord form is unchanged. The old `parseFromTextAndDescription()` is left in the file but no longer called.

Tested against the real Canada Post API. Find with `last_id` for the "T2A - 177 Addresses" group returns retrievable rows (333, 343, 350 36 St NE…). The real view was rendered into a temporary file under `public/` (the route needs a verified-email session) and driven in headless Chrome over the DevTools protocol:
- typing "36 St NE Calgary" lists 4 groups;
- clicking the T2A group lists its addresses, with the fields still empty;
- clicking "350 36 St NE" fills 350 / 36 St NE / Calgary / Alberta / T2A 5W8 / Canada and closes the list;
- a direct full-address search ("333 36 St NE") still fills 333 / 36 St NE / Calgary / Alberta / T2A 7R4.

Screenshotted the filled form. The temp file was deleted. `php -l` on both PHP files; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Services/CanadaPostService.php](app/Services/CanadaPostService.php) | `findAddresses()` takes an optional `$lastId` → `LastId` |
| [app/Http/Controllers/AddressAutocompleteController.php](app/Http/Controllers/AddressAutocompleteController.php) | `find()` passes `last_id` through |
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | Group rows open via `openGroup()` instead of being parsed; fields cleared only when a real address is picked |

**Follow-up (same day): the unit list could vanish with a real mouse click.** Reported with "567 Appleby D" → "567 Appleby Dr / Saskatoon SK S7M 4B7 - 2 Addresses": the console logged the selection but no field filled. Pressing a suggestion with the mouse blurred the search box, and `onBlur()`'s 200 ms hide timer could fire right after `openGroup()` had drawn the group's address list. When Canada Post answers quickly, the list disappeared before the user could pick a unit. Fixes:
- `mousedown` on the suggestion list is `preventDefault()`ed, so the search box never blurs and the timer never starts. Clicks still fire.
- A group's address list now has a heading row, "Select your exact address at 567 Appleby Dr (2)" (`.suggestion-group-head`, built with `textContent`). It is kept on the instance (`groupLabel`), so arrow-key re-renders keep it, and a new search clears it.
- A group that holds exactly one address fills it straight away.

Tested with **real mouse events** (`Input.dispatchMouseEvent`) in headless Chrome against the real view and the real API: after the group press, focus stays on `#user_address`; the heading shows; A-567 / B-567 are listed with the fields still empty; pressing A-567 fills A-567 / Appleby Dr / Saskatoon / Saskatchewan / S7M 4B7 / Canada. Screenshotted the unit list. Temp probe file deleted. `php artisan view:cache`.

**Follow-up 2 (same day): fields now fill as soon as a group is picked.** It was still reported as broken: after picking "567 Appleby Dr - 2 Addresses" every field stayed empty. The search box in the screenshot had lost focus, which points to clicking into DevTools. That blur still ran the 200 ms hide timer, so the unit list closed before a unit was chosen, and fields only filled after that choice. Changes:
- **`prefillFromGroup()`** fills what the group row already says, the moment it is picked:
  - **Building group** (full postal code in the description, e.g. "Saskatoon SK S7M 4B7 - 2 Addresses"): house no + street from the text ("567" / "Appleby Dr"), plus city, province (full name, from a code map), postal code and Canada.
  - **Street group** (only the 3-character area, e.g. "Calgary AB T2A - 177 Addresses"): street, city, province and Canada. House no and postal code are left empty, because the leading number there ("36 St NE") is part of the street name.
  - Picking an exact unit afterwards overwrites everything (e.g. house "B-567").
- **The unit list ignores blur** while a group is open (`groupLabel` is now set before the fetch). Clicking outside it on the page or pressing Escape still closes it. Picking an address clears `groupLabel`, so normal blur behaviour returns.
- `openGroup()` logs "Opening address group: …" to the console.

Tested on the **live URL** in headless **Edge** (the reporter's browser), with a real verified-email session cookie, real mouse events and the real Canada Post API:
- Typing "567" and picking the Saskatoon group fills 567 / Appleby Dr / Saskatoon / Saskatchewan / S7M 4B7 / Canada immediately.
- After a `blur()` the unit list is still open.
- Picking B-567 gives B-567 with the rest unchanged and closes the list; a normal blur after that hides the list again.
- "36 St NE Calgary" → T2A group prefills "" / 36 St NE / Calgary / Alberta / "" / Canada; picking 350 completes it with T2A 5W8.

Also confirmed: Apache serves the new code (OPcache is off), and the probe sessions were deleted afterwards. Screenshotted the prefilled state.

### 2026-10-27 — `register/details`: reference photo format link + popup next to "Choose Profile Picture"

The profile-picture label on `register/details` now has a **View reference photo format** link on its right. It opens a popup, "Profile Photo Reference", with a short instruction (front-facing, neutral expression, head straight, plain light background, face and shoulders in frame) and the reference image: one accepted example marked ✓ and three rejected ones marked ✗. The image is `public/images/profile-photo-reference.jpg` (copied in, 35 KB) with a descriptive `alt`. The link's `href` is the image itself, so without JS (or with Ctrl/middle-click) it still opens the image.

The popup reuses the guest layout's terms-modal classes (`.modal-overlay` / `.modal-content` / `.modal-header-top` / `.modal-close` / `.modal-actions` / `.btn.btn-outline`). It closes via the **Close** button, the ×, a click on the backdrop or **Escape**. Focus moves to Close on open, stays inside the popup on Tab, and returns to the link on close.

Two layout traps found and handled:
- **`position: fixed` inside the form card:** the card (`custom-guest`, line ~135) has `backdrop-filter`, which makes it the containing block for fixed children, so the overlay was sized to the card instead of the screen (the popup started 196px above the top at 375px). The script moves the popup to `<body>` on load, where the terms modal already lives. **Any future modal in a `custom-guest` form needs the same move.**
- **Style order:** this page's `<style>` block is outside every Blade section, so it is printed before the layout's styles, and equal-specificity rules lose to the layout's `.modal-body { max-height: 55vh }`. The popup rules are scoped under `.modal-overlay`. The image is height-capped (`min(48vh, 400px)`) so header, text, image and Close all fit without scrolling.

Tested on the **live URL** in headless Edge with a real verified-email session and real mouse/keyboard events, at 1440×900 and 375×740:
- Clicking the link opens the popup without navigating, the image loads (413px natural width), and focus lands on Close.
- The Close button, the × and Escape each close it and return focus to the link.
- The popup is fully on screen with no inner scroll at both sizes (1440: 118–782 of 900; 375: 77–663 of 740), and the page doesn't overflow horizontally.
- The image URL returns 200 `image/jpeg` over Apache.

Screenshotted the label row and the popup at both sizes; probe sessions deleted; `php artisan view:cache`.

| File | Change |
|---|---|
| [public/images/profile-photo-reference.jpg](public/images/profile-photo-reference.jpg) | New — the reference image |
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | Label row with the link; `#photoReferenceModal`; scoped styles; open/close/Escape/focus JS that moves the popup to `<body>` |

### 2026-10-27 — Blue banner on the "User Registration Status on AssuredRent" welcome email

`emails/welcome-registered-user` (sent by `WelcomeRegisteredUser` to new tenants and landlords) now opens its card with the same blue banner as the landlord property emails. The banner shows the existing heading, "Welcome, {first name}!", and the layout's subheading ("Your Tenant account has been created successfully.") follows directly under it. That is the same pattern as `background_check/completed`, and the heading doesn't move into the body this time because the subheading is printed before the content.

Fixed in the same view: the greeting read **"Hello Welcome"** — it took the part of "Welcome, Tanmay!" *before* the comma. It now takes the part after it, so it reads "Hello Tanmay,".

Tested by rendering the real mailable for the latest tenant and landlord: the banner reads "Welcome, Tanmay!", the greeting "Hello Tanmay,", there is no leftover plain heading, and the subheading appears once. Screenshotted. Not sent through SMTP. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/emails/welcome-registered-user.blade.php](resources/views/emails/welcome-registered-user.blade.php) | `banner` section = `$heading`; greeting takes the name after the comma |

### 2026-10-27 — `register/details`: browser autocomplete off on the "Enter Permanent Address" box

Only the **browser's own** suggestions are switched off (the user chose this). The Canada Post address dropdown keeps working. The box already had `autocomplete="off"`, but Edge/Chrome ignore `off` on address-like fields (its id, name and placeholder all say "address"). Two separate mechanisms, so two fixes:
- **Saved-address Autofill:** `autocomplete="address-search-no-autofill"`, a token the browser doesn't recognise, which Chromium does honour as "don't autofill". Also `autocorrect/autocapitalize/spellcheck` off and the LastPass / 1Password / Dashlane ignore hints.
- **Typed-entry history:** this is keyed by the field's `name`, so the visible box now gets a random name on each load (`address_search_<8 chars>`) and old entries never match. The server still receives **`user_address`** through a new hidden input (`#user_address_value`). It is synced on `input`/`change` and, in a **`window` capture-phase** submit listener, on submit too. The window phase matters: the layout's terms check stops the submit event at `document` level, and a form-level listener never ran (caught in testing). The controller, validation and `old('user_address')` prefill are unchanged; the random-named field is simply ignored by the server.

Tested on the live URL in headless Edge with a real verified-email session:
- The visible box's name differs on two loads; there is exactly one `name="user_address"` field; `autocomplete` is the custom token.
- After picking "333 36 St NE" with the finder, `FormData` posts `user_address = "333 36 St NE"` (+ house 333, city Calgary).
- A value set by code with no input event ("A-567 Appleby Dr") is still what gets posted.

Not verifiable headlessly: whether a given user's existing saved Edge/Chrome addresses stop appearing (that needs their browser profile). Probe sessions deleted; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | Address box: unrecognised `autocomplete` token, random `name`, password-manager ignore hints; hidden `user_address` + sync JS |

### 2026-10-27 — `tenant/application/step1`: same address-search fixes as `register/details`

Step 1's three Canada Post search boxes (**Permanent**, **Current** and **Landlord** address) share one `AddressFinder` class in `tenant/partials/present-info-fields`, which had the same problems as the register page. All three are fixed in the class:
- **"N Addresses" group rows** (`Next: Find`) were guessed into the fields by `parseSuggestion()` (city "Saskatoon SK S7M 4B7 - 2 Addresses", no postal code). Now `prefillFromGroup()` fills what the row really says (building group: house no / street / city / province / postal; street group: street / city / province only) and fires `address:filled`. Then `openGroup()` lists the addresses inside the group via `last_id`, under a "Select your exact address at … (N)" heading; a one-address group fills straight away. `parseSuggestion()` is no longer called.
- **Blur race:** `mousedown` on the list is `preventDefault()`ed, and the list ignores blur while a group is open (`groupLabel`).
- **Browser suggestions off:** `disableBrowserSuggestions()` runs per instance in JS, so the markup and the "same as permanent" mirroring (which works by id) are unchanged. It sets the unrecognised `autocomplete` token plus password-manager ignore hints, gives the visible box a random name, and inserts a hidden input with the original name (`permanent_address` / `tenant_address` / `landlord_address`). The hidden input is synced on input/change/`address:filled` and in a `window` capture-phase submit listener. `TenantProfileRequest` and the controller are unchanged.

Tested on the **live URL** in headless Edge as tenant 1137 (real session cookie, real mouse events, real Canada Post API):
- All three boxes have random names, the custom token and exactly one hidden field each.
- **Permanent**, "567" → Saskatoon group: prefilled 567 / Appleby Dr / Saskatoon / Saskatchewan / S7M 4B7 / Canada, and with "same as permanent" ticked the Current fields mirror it. The heading shows, the list survives a blur, and picking B-567 updates both.
- **Current**, unticked, "333 36 St NE" fills 333 / 36 St NE / Calgary / Alberta / T2A 7R4.
- **Landlord**, rented = Yes, "36 St NE Calgary" → T2A street group: prefill "" / 36 St NE / Calgary / Alberta / "" / Canada, then 350 completes it with T2A 5W8.
- `FormData` posts `permanent_address = "B-567 Appleby Dr"`, `tenant_address = "333 36 St NE"`, `landlord_address = "350 36 St NE"`, one value each.

Probe session deleted; `php artisan view:cache`.

**Pre-existing, not caused by this:** every `layouts.admin` page (seen on step 1 and the tenant dashboard) throws `Uncaught TypeError: Cannot set properties of undefined (setting 'innerHTML')` from jQuery 3.6.0 at load. It comes from the layout, not this partial.

| File | Change |
|---|---|
| [resources/views/tenant/partials/present-info-fields.blade.php](resources/views/tenant/partials/present-info-fields.blade.php) | `AddressFinder`: `disableBrowserSuggestions()`, `prefillFromGroup()`, `openGroup()`, group heading + style, mousedown/blur fixes |

### 2026-10-27 — Every remaining Canada Post address search fixed through one shared helper

Project-wide sweep after the register and step 1 fixes. **Live** address searches found and fixed:
- landlord **Create / Edit Property** (`landlord/properties/partials/_address-autocomplete-js`)
- admin **Add / Edit Sponsor** (inline in `admin/sponsors/create` + `edit`)
- **My Profile** (inline in `profile/edit`, all roles)
- tenant wizard **step 2 references** (inline in `tenant/partials/reference-form`)

Not loaded by any page, so left alone: `admin/partials/_address-autocomplete-js` and `public/js/{address,profile-address,sponsor-address}-autocomplete.js` (the first is commented out in `layouts.admin`). `test-address` and `api-debug` are dev debug pages.

Each of the four was its own class with the same bugs, so instead of patching four copies, **`public/js/address-search-helpers.js`** (loaded by `layouts.admin`, cache-busted) exposes `AddressSearch.enhance(finder, { fields, baseUrl, suggestionsEl })`. It wraps an already-built instance's `selectSuggestion` / `renderSuggestions` / `fetchSuggestions` / `fillFormFields`, so every class's own code is unchanged apart from one `enhance(new …())` line:
1. **"N Addresses" group rows:** prefill what the row says (building group: house / street / city / province / postal; street group: street / city / province), then open the addresses inside via `last_id` under a "Select your exact address at … (N)" heading (`.suggestion-group-head` in `custom-style.css`); a one-address group fills directly. Before, sponsors / profile / references guessed from the row, and the property form re-searched the text and usually got groups back.
2. **Blur race:** `mousedown` on the list is `preventDefault()`ed.
3. **Doubled street — a real data bug.** `api/address/retrieve`'s `street` field is doubled ("455 Abbott St 558-455 Abbott St"); the clean values are lowercase `line1` / `building_number` / `street_name`. Profile, references and the property form read `Line1 || Line || street` (uppercase `Line1` doesn't exist), so they took the doubled string. On top of that, `/^(\d+[A-Za-z]?)\s+/` dropped unit numbers like "102-428". The wrapper now re-sets house/street from `line1` (split at the first space, keeping "102-428" / "B-567") after the class's own fill. Register, step 1 and sponsors already read `line1` and were fine.
4. **Browser suggestions off:** unrecognised `autocomplete` token, password-manager ignore hints, random visible name + hidden copy under the real name (`property_address` / `sponsor_address` / `user_address`). The hidden copy mirrors **every write to the box's `value` property**, so code-set values reach the server even through `form.submit()`, which fires no submit event. The references box has no `name` (it isn't posted), so it only gets the attributes.

Tested on the live URLs in headless Edge as the right role (tenant 1137, landlord 1142, admin 1; real session cookies, real mouse events, real Canada Post API), each with the same script:
- "567" → Saskatoon group prefills 567 / Appleby Dr / Saskatoon / Saskatchewan / S7M 4B7 / Canada, focus stays in the box, and the heading shows.
- B-567 → house "B-567".
- "36 St NE Calgary" → T2A group prefills street / city / province only.
- 102-428 → house "102-428", street "36 St NE", postal T2A 5W8.
- `FormData` holds exactly one value under the real name, with no submit event fired.

**All six pages passed** (profile, sponsor create, sponsor edit, property create — after accepting its consent popup — property edit, step 2). Property 2054 was set to `pending` only for the edit run (approved properties can't be edited) and restored to `approved`. Probe sessions deleted; `node --check`; `php artisan view:cache`.

**Existing bad data (not changed yet):** 23 of 25 `tenant_references` rows have the doubled street, e.g. #72 house "455" / street "Abbott St 558-455 Abbott St" → should be "558-455" / "Abbott St"; sponsor #2 too ("1920 Alberni St 708-1920 Alberni St", empty house). Users, other sponsors and tenant profiles are clean.

| File | Change |
|---|---|
| [public/js/address-search-helpers.js](public/js/address-search-helpers.js) | New — `AddressSearch.enhance()` + helpers |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Loads the helper |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.suggestion-group-head` |
| [landlord/properties/partials/_address-autocomplete-js.blade.php](resources/views/landlord/properties/partials/_address-autocomplete-js.blade.php), [profile/edit.blade.php](resources/views/profile/edit.blade.php), [admin/sponsors/create.blade.php](resources/views/admin/sponsors/create.blade.php), [admin/sponsors/edit.blade.php](resources/views/admin/sponsors/edit.blade.php), [tenant/partials/reference-form.blade.php](resources/views/tenant/partials/reference-form.blade.php) | Instance wrapped with `AddressSearch.enhance(...)` |

### 2026-10-27 — Every date field gets a month/year-dropdown date picker

All `<input type="date">` fields on `layouts.admin` pages (all three panels; the guest pages and the public homepage have none) now open a custom picker, **`public/admin/js/modern-datepicker.js`**, loaded once in `layouts.admin` (cache-busted), with styles in `custom-style.css` (`.mdp*`). It has separate **Month** and **Year** dropdowns plus ‹ › arrows, a day grid (Sunday first), and Today / Clear / Close. **Picking a month or a year changes the date immediately** (same day, clamped to the month's length and to min/max — 31 Mar → Feb gives the 28th); picking a day sets it and closes.

The field **stays `type="date"`**, so the posted `YYYY-MM-DD`, `required`, the browser's min/max validation, keyboard typing and every existing `change` listener (e.g. Sign-by's `max` following Move-in on the Finalize popup) are unchanged. The script uses event delegation, so date fields inside modals or added later work too, and it reads `min`/`max` each time it opens, because some pages set them in JS.

**Year list** (newest first):
- **Past dates** (no min/max, e.g. Living From and the admin Payments / Property Applications filters): the current year back 20 years — 2026…2006, as asked.
- **Fields with a min/max** (future dates: Available From, requested / proposed / final move-in, agreement date, Finalize meeting / move-in / sign-by): from the min year to the max year, or 5 years ahead. A fixed "last 20 years" would have left nothing valid to pick there.
- **`data-year-range="past|future|both"`** overrides the default per field. The admin **Ads** from/to dates are marked `both` (2006…2031), since they have no min but are scheduled ahead.

A saved value outside the list always has its year added. Days outside min/max are disabled, as are months entirely outside the range and the arrows at the ends; **Today** is disabled when today isn't allowed (Living From has max = yesterday).

Behaviour:
- **Opening and closing:** a click opens it instead of the browser's own picker. **Alt+↓ / F4 / Space** open it from the keyboard; arrow keys move between days; Enter/Space pick; Escape closes and returns focus. Digits still edit the date directly.
- **Positioning:** fixed, flipping above the field when there's no room below, kept inside the viewport (z-index 1100, above modals and the notifications panel).
- **Modals:** inside a Bootstrap modal it is attached to the `.modal` element, so the modal's focus trap doesn't pull focus out of the dropdowns. It closes when the modal hides.

Tested on the live URLs in headless Edge with real sessions for each role (tenant 1137, landlord 1142, admin 1) and real mouse/keyboard events:
- **Living From:** the popup opens with years 2026…2006. The month dropdown and year dropdown both change the value. Clicking 31 Mar closes the popup and returns focus to the field; switching that date to February clamps it to the 28th. Today is disabled. Clear empties the field and `required` still blocks the form. Alt+↓, then arrows, then Enter picks; Escape returns focus. `FormData` posts `living_from` as `YYYY-MM-DD`.
- **Finalize Tenant modal:**
  - The popup is attached to the modal, and the year dropdown keeps focus.
  - Move-in offers 2026…2031; picking year 2027 sets 2027-10-27, and Sign-by's `max` follows to 2027-10-27, so Sign-by offers only 2026…2027.
  - The meeting date's day before the application date is disabled, and the previous arrow is disabled at the min month.
- **Every other field opened** with the right range and stayed on screen: admin Payments and Property Applications filters 2026…2006; admin Ads create/edit 2031…2006; Available From on property create 2031…2026; requested move-in on the apply page 2031…2026; the tenant's change-move-in modal 2031…2026.
- **375px:** the popup sits fully on screen with no page overflow.

Screenshotted (desktop, modal, 375px). `node --check`; `php artisan view:cache`; probe sessions deleted.

Not checked: whether the browser's own picker is fully suppressed when the small calendar icon itself is clicked in every browser (headless screenshots can't show native pickers); the click is `preventDefault()`ed in the capture phase. `landlord/applications/show` has four date inputs, but they are inside the disabled Communication section and don't render.

| File | Change |
|---|---|
| [public/admin/js/modern-datepicker.js](public/admin/js/modern-datepicker.js) | New — the picker |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | `.mdp*` styles |
| [resources/views/layouts/admin.blade.php](resources/views/layouts/admin.blade.php) | Loads the picker |
| [resources/views/admin/ads/create.blade.php](resources/views/admin/ads/create.blade.php), [admin/ads/edit.blade.php](resources/views/admin/ads/edit.blade.php) | `data-year-range="both"` on from/to |

### 2026-10-27 — Admin dashboard: "Tenant Profile Approval Pending" card

The **Admin – Tenant Dashboard** row on `admin/dashboard` now starts with a yellow **Tenant Profile Approval Pending** card, before "Background Check Approval Pending". It counts tenant profiles that were submitted and wait for admin approval (`tenant_profiles.status = 'Pending'`, the existing `$pendingTenantProfiles`), shown in the red `stat-pill-alert` chip while above 0 and plain at 0, and links to `admin/tenant-applications?tab=pending`, whose Pending tab counts the same rows. View-only change; no controller edit.

Tested through the HTTP kernel as admin: the card is first in the row, before Background Check; it reads 4 (= DB) in red; with every Pending profile set to Approved inside a rolled-back transaction it reads 0, plain (4 again after rollback); the link returns 200 with the Pending tab active ("Pending 4"). `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | New first card in the Admin – Tenant Dashboard row |

### 2026-10-27 — Tenant profile list shows date + time in the tenant's zone; registrations and profile submissions record their zone

**Display — `admin/tenant-applications` Date column.** It was a bare `d M Y` of `created_at`. It now shows the short form **"27 Oct 2026"** with **"8:12 AM CST"** under it, in a `<time>` with an ISO `datetime` and a full-form tooltip. The zone is the one the tenant **submitted from** when recorded (see below), otherwise their province's zone (`User::display_timezone`). The time is `submitted_at` when recorded, otherwise `created_at`. Timestamps are stored in the app zone (EST), so the conversion is a plain `setTimezone`. Note that this can move a date: the Alberta profile stored 20 Mar 00:26 EST now correctly reads 19 Mar, 11:26 PM MDT.

**Recording the zone at entry** (the user's follow-ups: "the entry should be by time zone too", then "same for landlord profile creation"). This is the same idea `properties.submission_timezone` and `tenant_applications.submission_timezone` already use:
- **Tenant profile submission** (wizard step 4, `storeStep4()`): new `tenant_profiles.submitted_at` + `submission_timezone`. The step 4 form posts the browser's IANA zone in a hidden `submission_tz`, filled by `Intl.DateTimeFormat`.
- **Registration, landlord and tenant** (`register/details` → `storeDetails()`): new `users.registration_timezone` (in `$fillable`, beside `registration_ip` / `_user_agent`), from the same kind of hidden field. `User::created_at_display` — "Created At" in the admin Users popup and "Registered On" on tenant profile pages — now uses it when set, with the zone's city as the label (e.g. "11:23 A.M. Tuesday, October 27, 2026 (ADT), Time in Halifax"). Older accounts keep their province zone.
- New **`TimezoneService::postedTimezone()`** returns the posted zone, or **null** when it is missing or invalid. `resolveRequestTimezone()` would store the app's fixed "EST" instead, which would then override the better province fallback. Existing rows stay NULL for the same reason.
- The site-wide `client_timezone` cookie is not relied on: it is written by JS but Laravel encrypts cookies, so it reads back empty. Every form that records a zone posts its own hidden field.

Tested through the HTTP kernel, each case in a rolled-back transaction with `Mail::fake()`:
- **Step 4 page:** renders the hidden field.
- **Real step 4 submission:** with `America/Vancouver` it stores that zone and the admin list row reads "27 Oct 2026 / 7:23 AM PDT", equal to the current time in Vancouver. A missing or invalid zone stores NULL.
- **Real `register/details` POST** (verified-email session, correct CAPTCHA): a landlord from `America/Halifax` stored that zone and shows ADT on the admin Users page; a tenant from Vancouver shows PDT; a missing or invalid zone stores NULL and displays in the province's zone ("Calgary, AB", MDT). No probe users left.
- **Existing list rows:** each converted correctly (Saskatchewan CST all year, Québec EDT, Alberta MDT), and all three tabs return 200.
- **`DB/deploy_2026_10_27.sql`:** run twice on a scratch copy with the new columns dropped — 0 errors, columns identical to local; the scratch database was dropped.

Screenshotted the list at 1440px (no overflow). `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_10_27_000000_add_submission_timezone_to_tenant_profiles_table.php](database/migrations/2026_10_27_000000_add_submission_timezone_to_tenant_profiles_table.php) | New — `submitted_at`, `submission_timezone` |
| [database/migrations/2026_10_27_000001_add_registration_timezone_to_users_table.php](database/migrations/2026_10_27_000001_add_registration_timezone_to_users_table.php) | New — `registration_timezone` |
| [app/Services/TimezoneService.php](app/Services/TimezoneService.php) | `postedTimezone()` |
| [app/Http/Controllers/Tenant/TenantApplicationController.php](app/Http/Controllers/Tenant/TenantApplicationController.php) | `storeStep4()` records both |
| [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php) | `storeDetails()` records `registration_timezone` |
| [app/Models/User.php](app/Models/User.php), [app/Models/TenantProfile.php](app/Models/TenantProfile.php) | `$fillable` / `submitted_at` cast; `created_at_display` uses the registration zone |
| [resources/views/tenant/application/step4.blade.php](resources/views/tenant/application/step4.blade.php), [auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | Hidden `submission_tz` |
| [resources/views/admin/tenant_applications/index.blade.php](resources/views/admin/tenant_applications/index.blade.php) | Date column: date + time + zone |
| [DB/deploy_2026_10_27.sql](DB/deploy_2026_10_27.sql) | New — both ALTERs for the live server; run before uploading the PHP/Blade files |

### 2026-10-27 — Site-wide button colours: primary = theme navy, secondary = #d6d6d4

User rule: **secondary** buttons (Close, Back, Cancel …) use **`#d6d6d4`**; **primary** buttons (Approve, Submit, Save …) use the theme's dark blue, **`#1C2E4A`** (`--brand-navy`). Primary buttons were teal before this.

- **`layouts.admin` pages** (all three panels): one block at the end of `custom-style.css` (so it wins over the earlier teal rules), driven by `--btn-primary-bg` / `--btn-secondary-bg`.
  - **Primary** = `.btn-primary` **and `.btn-success`** — Save / Submit / Update are `btn-primary`, but Approve / Generate / Accept / Send / Upload are `btn-success` in the views. Navy with white text (~14:1), `--brand-navy-light` on hover/focus.
  - **Secondary** = `.btn-secondary`, `.btn-light`, `.btn-default`, `.btn-outline-secondary`. `#d6d6d4` with navy text (~9:1), `#c6c6c3` on hover.
  - `.btn-danger` (Reject / Delete) is deliberately left red. `.btn-outline-primary` (View / Download) keeps its outline but now fills navy on hover. Both groups get a teal `:focus-visible` ring.
  - **SweetAlert2:** confirm is navy and cancel `#d6d6d4`, **except** popups that pass their own `confirmButtonColor` (e.g. red "Yes, delete"). Swal writes that as an inline style, and the rule is `:not([style*="background-color"])`.
- **`layouts.custom-guest`** (login / register / OTP): the full-width `.btn` (Send OTP, Login, Complete Registration, Accept Terms) is now navy with white text, and `.btn.btn-outline` (terms / photo-popup Cancel and Close) is `#d6d6d4`.
- **`partials.required-documents-modal`:** its Google-blue `.btn-gstyle-primary` Accept is now navy and its `.btn-gstyle-text` Cancel `#d6d6d4`. The disabled Accept keeps its grey until every box is ticked.
- Not changed: the public homepage (Bootstrap 5, separate system) and the emails.

**Line endings:** `layouts/custom-guest.blade.php` is CRLF, and this session's `sed -i` on it converted the whole file to LF. It was converted back (exactly the 9 intended lines differ from the backup, same line count). Every other file edited with `sed -i` today was checked and still matches its committed CRLF.

Tested in headless Edge with real sessions, reading **computed** colours of every matching button (including ones in closed modals):

| Page | Primary | Secondary | Danger |
|---|---|---|---|
| Admin tenant profile | navy / white ×1 | `#d6d6d4` / navy ×11 | red ×2 (Reject) |
| Landlord applicants (Finalize, consent, rate modals) | navy / white ×7 | `#d6d6d4` / navy ×8 | — |
| Landlord property create (consent popup) | navy / white | — | — |
| Tenant step 4 / tickets | navy / white | `#d6d6d4` / navy | — |

The only other values were the consent popup's Accept in its **disabled** grey. SweetAlert: plain popup confirm navy, cancel `#d6d6d4` / navy; a popup with `confirmButtonColor: '#d33'` stayed red. Guest `register/details`: Complete Registration and Accept Terms navy / white; terms Cancel and photo-popup Close `#d6d6d4` / navy. Screenshotted the terms popup. `php artisan view:cache`; probe sessions deleted.

| File | Change |
|---|---|
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | Button colour block (primary / secondary / outline hover / focus / SweetAlert) |
| [resources/views/layouts/custom-guest.blade.php](resources/views/layouts/custom-guest.blade.php) | `.btn` navy, `.btn.btn-outline` `#d6d6d4` |
| [resources/views/partials/required-documents-modal.blade.php](resources/views/partials/required-documents-modal.blade.php) | Accept navy, Cancel `#d6d6d4` |

### 2026-10-27 — Blue banner on the tenant "profile submitted" and "profile status" emails

Same pattern as the landlord property emails earlier today: the layout's blue `banner` section opens the card, and the "Hello {name}," greeting moves into the body as an `<h2>` (the layout hides its plain heading when a banner is set).
- **`emails/tenants/profile_submitted`** ("✅ Your Application Has Been Successfully Submitted"): banner **"Application Submitted"**.
- **`emails/tenants/profile_status_updated`** (sent by the admin's Approve / Reject on a tenant profile): the banner names the outcome — **"Application Approved"**, **"Application Rejected"**, otherwise "Application Status Updated".

Tested by rendering the real mailables (`TenantProfileSubmittedMail`; `TenantProfileStatusUpdatedMail` for Approved / Rejected / Pending): one banner with the right title, the greeting once as `<h2>`, and no leftover plain heading. Screenshotted the submitted and approved emails. Not sent through SMTP.

| File | Change |
|---|---|
| [resources/views/emails/tenants/profile_submitted.blade.php](resources/views/emails/tenants/profile_submitted.blade.php) | `banner` + greeting in the body |
| [resources/views/emails/tenants/profile_status_updated.blade.php](resources/views/emails/tenants/profile_status_updated.blade.php) | Outcome-specific `banner` + greeting in the body |

### 2026-10-28 — Blue banner on the landlord "Tenant reference request" email

`emails/landlords/tenant_feedback_request` (sent by `LandlordTenantFeedbackRequestMail` to the tenant's current landlord after step 4) now opens its card with the layout's blue `banner` — **"Tenant Reference Request"** — like the other emails; the "Hello {landlord}," greeting moved into the body as an `<h2>`. Questions, Reply button and plain-text version unchanged.

Tested by rendering the real mailable for the latest `landlord_references` row: one banner, greeting once as `<h2>`, no leftover plain heading; screenshotted in headless Edge. Not sent through SMTP. Added to `assuredrent-23-10-26-to-28-10-26-v1` (now 95 files).

| File | Change |
|---|---|
| [resources/views/emails/landlords/tenant_feedback_request.blade.php](resources/views/emails/landlords/tenant_feedback_request.blade.php) | `banner` section + greeting in the body |

### 2026-10-28 — Tenant name + login email locked once admin approves the profile

The `/profile` lock from 2026-10-14 (First/Middle/Last Name + Email `disabled`, and never written by `update()`) applied only after **KYC approval**. It now also applies as soon as **admin approves the tenant profile** (`tenant_profiles.status = 'Approved'`), even before KYC. `ProfileController::identityLockReason()` returns `'profile'` / `'kyc'` / null; `identityLocked()` uses it. The note on the page follows the reason: "Your profile has been approved by AssuredRent, so your name and login email can no longer be changed." (profile) or the existing KYC wording. Mobile, address, photo and password stay editable; landlords, admins and Pending/Rejected/Incomplete tenants without approved KYC are unaffected.

Tested (rolled-back transaction, real `GET /profile` through the HTTP kernel + a real `update()` posting a changed name and email): profile Approved / no KYC (1126) → inputs disabled, profile note, name/email unchanged after PATCH; Approved + KYC (1136) → same; Pending + KYC (1131) → locked with the KYC note; Pending / no KYC (1144) → editable, no note, change saved. `php -l`.

| File | Change |
|---|---|
| [app/Http/Controllers/ProfileController.php](app/Http/Controllers/ProfileController.php) | `identityLockReason()`; lock also on approved tenant profile; `edit()` passes the reason |
| [resources/views/profile/edit.blade.php](resources/views/profile/edit.blade.php) | Lock note worded by reason |

### 2026-10-28 — Didit KYC is approved / rejected automatically on an exact first + last name match

When Didit approves a tenant's ID, the webhook used to set `pending_review` and leave the decision to the admin (auto-rejecting only when no part of the name matched, `autoRejectIfDifferentPerson()`, added 12-10). Now, right after `KycNameMatcher::check()`, **`KycNameMatcher::autoDecide()`** decides:

- **First AND last name on the ID exactly equal the registered name** → `approved`, `KycAdminApprovedMail` sent (same as the admin's Approve).
- **Anything else** (different first or last name, nickname/short form, only part of a double surname, first/last swapped) → `rejected` with a tenant-facing reason that quotes both names, `KycAdminRejectedMail` sent (same as the admin's Reject).
- **Didit returned no name, or its API could not be reached** (`name_match_status = unavailable`) → nothing decided; it stays `pending_review` for the admin as before. A failure on Didit's side never rejects a tenant.

"Exact" (`exactMatch()`) ignores only case, accents, apostrophes, hyphens/dots and extra spaces (`Josée`=`JOSEE`, `Jean-Luc`=`JEAN LUC`, `O'Brien`=`OBRIEN`). Middle name is not required, but when Didit puts it in the first-name field (`TANMAY KUMAR`) that counts as a match only if the tenant registered that middle name. With no separate first/last on the ID, the full name must be "first last" or "first middle last". The registered name is `users.first_name` / `middle_name` / `last_name` (what `/profile` edits).

The rejection email's label "Reason provided by admin:" → "Reason:" since it now also goes out for automatic rejections. `autoRejectIfDifferentPerson()` is no longer called (kept in the file). Admin's manual Approve/Reject and "Check name again" are unchanged; the 5 KYC rows already in `pending_review` are not re-processed.

Tested: `exactMatch()` against 16 cases (exact, case, accent, hyphen, apostrophe, middle in first field with/without registered middle, nickname, different first, different last, partial double surname, swapped, full-name-only match/with middle/different, empty registered last) — 16/16. End to end through the real `POST api/kyc/webhook` for KYC #70 (user "Tanmay Ghosh") with the Didit decision API faked and `Mail::fake()`, each in a rolled-back transaction: exact name → `approved` + approved mail; different last name → `rejected` + rejected mail + reason; different first name → `rejected`; Didit API down → stays `pending_review`, no mail. #70 back to `pending` after rollback. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Services/KycNameMatcher.php](app/Services/KycNameMatcher.php) | New `autoDecide()`, `exactMatch()`, `normalized()` |
| [app/Http/Controllers/Tenant/KycController.php](app/Http/Controllers/Tenant/KycController.php) | Webhook calls `autoDecide()` instead of `autoRejectIfDifferentPerson()` |
| [resources/views/emails/kyc_admin_rejected.blade.php](resources/views/emails/kyc_admin_rejected.blade.php) | "Reason provided by admin:" → "Reason:" |

### 2026-10-28 — Blue banner on the landlord "New Tenant Application Received" email

`emails/property_applications/tenant_new_application` (sent by `TenantNewApplicationMail` to the landlord when a tenant applies) now opens its card with the layout's blue `banner` — **"New Tenant Application"** — like the other emails; the "Hello {landlord}," greeting moved into the body as an `<h2>`. Details table, Next Steps, link and plain-text version unchanged.

Tested by rendering the real mailable for application 65: banner shown, greeting once as `<h2>`, no leftover plain heading; screenshotted in headless Edge. Not sent through SMTP; not added to any deploy package.

| File | Change |
|---|---|
| [resources/views/emails/property_applications/tenant_new_application.blade.php](resources/views/emails/property_applications/tenant_new_application.blade.php) | `banner` section + greeting in the body |

### 2026-10-28 — Income-verification request: landlord gets a confirmation email; tenant notification names the property + application

When a landlord sends an income-verification request (applicants card or Tenant Profile → Income Verification; both post to `landlord.income-verification.send` → `IncomeVerificationController::send()`):

- **Tenant** — unchanged: `IncomeVerificationMail` (blue header, property + application reference, secure link), the dashboard's "Income Verification Requested" card, and the bell notification.
- **Landlord — new:** `LandlordIncomeVerificationRequestedMail` (`emails.bank_verification.landlord_requested`, same blue look as the tenant's), subject "Income Verification Request Sent - {application no.}": tenant name + Tenant ID, property name + property ID + address, application reference, sent-on time, link expiry, and a **View Application** button → `landlord/applications/{id}?tab=tenant-profile&sub=income`. Sent with `sendNow()` (no `ShouldQueue` — no queue worker on live) inside the same `DB::afterCommit` as the tenant email, in its own try/catch, so a failure is logged and never affects the request. The flash now says "...A confirmation has been emailed to you." when it went out.
- **Tenant bell notification** now reads e.g. "Tamal Das asked you to verify your income for New Property 281026 (ASR-281026-000028) - Application ASR-PA-281026-000039" (`NotificationFeed::tenant()` joins `tenant_applications`).
- **Tenant dashboard card** shows the property ID badge (`badge-dark` + `fa-hashtag`) next to the property name; it already showed the application number.

Tested with a committed run of the real `send()` for application 65 as its landlord (1142), Inverite replaced by a fake subclass and `Mail::fake()`: 1 `IncomeVerificationMail` to the tenant, 1 `LandlordIncomeVerificationRequestedMail` to the landlord containing the application no., property title, property ID, Tenant ID and the View Application link (no raw Blade), new flash. Tenant side: the bell item carries the property ID and application no.; `tenant/dashboard` (200) shows the card with property, property ID and application no. The probe's `income_verifications` rows (#40 from a failed first attempt, #41) and its acknowledgment rows (#190, #191) were deleted and application 65's `income_verification_acknowledgment_id` restored to NULL — app 65 has no income verification, as before. Landlord email screenshotted. Not sent through SMTP. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Mail/LandlordIncomeVerificationRequestedMail.php](app/Mail/LandlordIncomeVerificationRequestedMail.php) | New — landlord confirmation |
| [resources/views/emails/bank_verification/landlord_requested.blade.php](resources/views/emails/bank_verification/landlord_requested.blade.php) | New — its view |
| [app/Http/Controllers/Landlord/IncomeVerificationController.php](app/Http/Controllers/Landlord/IncomeVerificationController.php) | `send()` also emails the landlord; flash wording |
| [app/Services/NotificationFeed.php](app/Services/NotificationFeed.php) | Tenant "Income verification requested" message adds property ID + application no. |
| [app/Http/Controllers/Tenant/TenantDashboardController.php](app/Http/Controllers/Tenant/TenantDashboardController.php), [resources/views/tenant/dashboard.blade.php](resources/views/tenant/dashboard.blade.php) | Property ID badge on the income-verification card |

### 2026-10-28 — Applicants cards: "Next step" guide for the landlord

Landlords didn't know what to do after the screening tiles. Each card on `landlord/properties/{property}/applicants` now has a **Next step** box at the top of its footer (above Profile / Finalize), and the button it points at is highlighted (dark-teal fill + soft amber pulsing ring; pulse off under `prefers-reduced-motion`). The flow it walks through, 5 steps:

| State (checked furthest stage first) | Box | Highlighted |
|---|---|---|
| no contact request | amber **Next step (1 of 5): Request contact info** — "Click "Request for Contact info" below… Optional: run a Background Check or Income Verification above first." | Request for Contact info |
| contact requested, not finalized | amber **Next step (2 of 5): Talk to the tenant, then Finalize** | Finalize |
| finalized, no signed copy | grey **Waiting on tenant (3 of 5): Waiting for the signed agreement** (+ "by {sign-by date}") | — |
| signed copy in, no agreement no. | amber **Next step (4 of 5): Review and generate the agreement number** | Generate |
| agreement no. issued, no inspection report | grey **Waiting on tenant (5 of 5): Waiting for the move-in inspection report** | — |
| inspection report in | green **Done: All steps complete** | — |
| another tenant chosen (Finalize locked) | muted **Status: Another tenant has been chosen** | — |
| Rejected | no box | — |

States are checked from the furthest stage back, so applications approved under the older flow (e.g. application 31: finalized + agreement no. but no contact request) show where they really are instead of "Request contact info" — caught in testing. Display only; no controller, route or rule change. Styles are scoped in the page's `@push('styles')`, not the shared `partials.applicant-card-styles` (the admin cards don't get it).

Tested through the HTTP kernel as the owning landlord: property 2055 / application 65 walked through every state inside a rolled-back transaction (steps 1→5, Done, Rejected = no box), with exactly one highlighted button on steps 1 and 2; application 64 / property 2054 (which has a real agreement-send record) set to "signed" → step 4 with **Generate** highlighted; property 2031 → its approved tenant shows step 5 and the other applicant "Another tenant has been chosen". 65 verified back to Pending / no contact / not finalized after rollback. Headless Edge: screenshotted at 1440px; at a true 375px (iframe) `scrollWidth 375` = viewport, 0 box elements past the edge. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | `$nextStep` per card; Next step box in the footer; `is-next` on Request for Contact info / Finalize / Generate; `.next-step*` + `.is-next` styles |

### 2026-10-28 — Blue banner on the landlord "Contact info request sent" email

`emails/landlords/contact_request_confirmation` (sent by `LandlordContactRequestConfirmationMail` after the landlord accepts the "Request for Contact info" consent) now opens its card with the layout's blue `banner` — **"Contact Info Request Sent"** — like the other emails; the "Hello {landlord}," greeting moved into the body as an `<h2>`. Details table and the agreed terms list unchanged.

Tested by rendering the real mailable for application 65 with the 3 active consent points: banner shown, greeting once as `<h2>`, no leftover plain heading; screenshotted in headless Edge. Not sent through SMTP.

The tenant's matching email (`emails/tenants/contact_info_requested`) still has no banner.

| File | Change |
|---|---|
| [resources/views/emails/landlords/contact_request_confirmation.blade.php](resources/views/emails/landlords/contact_request_confirmation.blade.php) | `banner` section + greeting in the body |

### 2026-10-28 — Blue banner on the tenant "A landlord has requested your contact info" email

`emails/tenants/contact_info_requested` (sent by `TenantContactInfoRequestedMail` when a landlord uses "Request for Contact info") now opens its card with the layout's blue `banner` — **"Contact Info Requested"** — matching the landlord's copy changed the same day; the "Hello {tenant}," greeting moved into the body as an `<h2>`. Body unchanged (still landlord name only, no landlord contact details).

Tested by rendering the real mailable for application 65: banner shown, greeting once as `<h2>`, no leftover plain heading, landlord's email not in the body; screenshotted in headless Edge. Not sent through SMTP.

| File | Change |
|---|---|
| [resources/views/emails/tenants/contact_info_requested.blade.php](resources/views/emails/tenants/contact_info_requested.blade.php) | `banner` section + greeting in the body |

### 2026-10-28 — Applicants cards: the "Next step" box became a 7-step guide popover (screening added)

**Supersedes the "Next step" box from earlier the same day.** On `landlord/properties/{property}/applicants` each card's footer now has a one-line **Next step** button (e.g. "👉 Next step (2 of 7): Run a Background Check — Guide"). Clicking it opens a **guide box** — like a tooltip but larger (420px, arrow pointing at the button) — listing all steps one after another, each with who does it and what happens:

1. Request contact info — You
2. Run a Background Check — You (recommended)
3. Request Income Verification — You (recommended)
4. Talk to the tenant, then Finalize — You
5. Tenant signs the agreement — Tenant (with the sign-by date)
6. Generate the agreement number — You
7. Tenant uploads the move-in inspection — Tenant

Each step shows **Done** (green tick; for 2/3 the real status, e.g. "Completed" / "Waiting for tenant"), **Skipped** (passed without being done), **Now** (amber, with a **Do this now** button), **Waiting** (grey, tenant's turn) or upcoming. Steps 2–3 are **guidance only — Finalize is not blocked by them** (user decision); their "Now" step says "Optional: you can go straight to Finalize." The current step is worked out from the furthest stage back (same reason as before: older approved applications). Button colour follows the state (amber = your turn, grey = waiting, green = all done, muted = another tenant chosen); rejected applications show nothing.

"Do this now" closes the box and clicks the card's **real** button for that step (`data-guide-target` = contact / bg / iv / finalize / generate), so every existing consent modal, payment link and form is reused unchanged; the same real button keeps its highlight (`is-next`). The box opens above the button when it fits, otherwise on the side with more room, capped to that space and scrolling inside — it never covers its button; re-placed on scroll/resize. Accessibility: `aria-expanded`/`aria-controls`, `role="dialog"`, focus moves to "Do this now" (or the box), Esc / × / outside click close it and Esc returns focus to the button. Display only — no controller, route or rule change.

Tested through the HTTP kernel (states in rolled-back transactions; app 65 verified unchanged afterwards): no contact → step 1 (contact highlighted); contact done → step 2 (bg); BG pending → step 3 (iv); income verification `email_sent` → step 4 (finalize); finalized → step 5 waiting; finalized without screening → 2 and 3 "Skipped"; all done → green "All steps complete"; Rejected → no guide; property 2031 → approved tenant at step 7 (with step 1 "Skipped" — contact info was never requested on that old application) and the other applicant "Another tenant has been chosen". In headless Edge on the real page: opens on click, stays inside the viewport and off its button at 1440×1100, 1440×700 and 482×900, focus on "Do this now", which clicks the real Background Check button and closes the box; Esc closes and returns focus, outside click and × close; no page overflow. Screenshotted. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | 7-step `$guideSteps` per card; Next step button + guide box; `data-guide-target` + `is-next` on the contact / BG / IV / Finalize / Generate buttons; `.guide-*` styles; open/close/position JS |

### 2026-10-28 — Blue header on the landlord "Tenant Income Verification Completed" email

`emails/bank_verification/landlord_success` (sent by `LandlordIncomeVerificationCompletedMail` when a tenant finishes income verification) had a green `#28a745` header and a green left border on the details box. Both are now AssuredRent blue `#1f4b99`, matching the other emails. The light-green "Status" box stays green (it is the success message). Wording unchanged.

Tested by rendering the real mailable for verified income verification #46 (application 65): header and details border blue, no `#28a745` left; screenshotted in headless Edge. Not sent through SMTP.

The tenant's own completion email (`emails/bank_verification/tenant_success`) still has the green header.

| File | Change |
|---|---|
| [resources/views/emails/bank_verification/landlord_success.blade.php](resources/views/emails/bank_verification/landlord_success.blade.php) | Header + details border `#28a745` → `#1f4b99` |

### 2026-10-28 — Finalize modal: upload is the default, one "Upload Signed Final Agreement" label, eye-only View

In the Finalize Tenant modal on `landlord/properties/{property}/applicants` (agreement group):
- **Default choice is now "Upload Signed Final Agreement"** in every case (`selectSource('upload')`), so the file box is shown and required when the modal opens. Before, it defaulted to the agreement already sent to this tenant, else the property's own agreement. The other options are still there to pick, and after a failed submit the posted choice (`old('agreement_source')`) is still restored. The unused `hasPropertyAgreement` variable was removed.
- **Upload label** is always "Upload Signed Final Agreement" (was "Change: upload a different agreement" / "Upload Final Agreement Copy").
- **View** next to "Agreement uploaded on this property" and "Agreement already sent to this tenant" is now an **eye icon only** (38×34 `.btn-icon-only`), with a `title` and the existing `aria-label`.
Server-side rules (`finalizeTenant()`) unchanged.

Tested on property 2038 (agreement file on disk), with application 43 given a contact request inside a rolled-back transaction so the Finalize button renders, driving the page's own JS in headless Edge: upload selected by default, property option present and unselected, label text exact, file box shown and required, View is the eye icon only (no text, aria-label + title, 38px), choosing the property option hides the file box and drops `required`, switching back restores it. Screenshotted. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Default `upload`; upload label; icon-only View on both agreement options; `.agreement-option .btn-icon-only` style |

### 2026-10-28 — Tenant dashboard "Agreement to Sign" card; sharper "Agreement ready to sign" notification; two more blue email headers

**Tenant side of Finalize.** Finalize already emailed the tenant (`TenantAgreementSentMail`, agreement + inspection form attached) and the bell already had an "Agreement ready to sign" item. Now:
- **`tenant/dashboard` has an "Agreement to Sign" card** (`#agreement-to-sign`, amber outline, count badge), above the income-verification card: per agreement the property + property ID badge, "Sent by {landlord} · Application {no.}", sent date, **"Sign & upload by {date}"** (red "Sign-by date passed ({date})" once it has passed), move-in date, and a **Sign & Upload Agreement** button → `tenant/applications/{id}?tab=agreement`. Built in `TenantDashboardController` as `$agreementsToSign`.
- **Bell notification** (`NotificationFeed::tenant()`, key `agr:{id}` unchanged so dismissals stay) now reads e.g. "Tamal Das sent the agreement for New Property 281026 (ASR-281026-000028) - Application ASR-PA-281026-000039. Sign it and upload the signed copy by 30 Oct 2026.", dated by `agreement_sent_at`, linking to `?tab=agreement`.
- **Both use the same rule:** agreement on file, no signed copy, `finalized_at` set and status not Rejected. The finalized/not-rejected part is new: before it, a tenant whose selection the landlord moved to someone else (they keep the old file on record) would have been told to sign.

**Blue headers:** `emails/tenants/agreement_sent` ("Your rental agreement is ready to sign") gets the layout's blue `banner` — **"Rental Agreement Ready to Sign"** — with the greeting moved into the body as `<h2>`. `emails/bank_verification/tenant_success` ("Income Verification Completed Successfully") header + details border `#28a745` → `#1f4b99`, like the landlord copy changed earlier today.

Tested through the HTTP kernel as tenant 1158 / application 65 (finalized, agreement sent, not signed): dashboard 200 with the card (property ID, application no., sign-by 30 Oct 2026, `tab=agreement` link) and the bell item; inside rolled-back transactions — sign-by in the past → "Sign-by date passed"; signed copy uploaded, `finalized_at` cleared (moved to another tenant), or Rejected → no card and no bell item. 65 verified unchanged afterwards. Both emails rendered from real data (agreement-sent: banner, greeting as `<h2>`, no landlord email; tenant-success for IV #46: blue header, no green header). Screenshotted the dashboard at 1440px and both emails; at 482px the dashboard doesn't overflow. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantDashboardController.php](app/Http/Controllers/Tenant/TenantDashboardController.php) | `$agreementsToSign` |
| [resources/views/tenant/dashboard.blade.php](resources/views/tenant/dashboard.blade.php) | "Agreement to Sign" card |
| [app/Services/NotificationFeed.php](app/Services/NotificationFeed.php) | Tenant "Agreement ready to sign": finalized + not-rejected rule, property ID / application no. / sign-by, `?tab=agreement` |
| [resources/views/emails/tenants/agreement_sent.blade.php](resources/views/emails/tenants/agreement_sent.blade.php) | `banner` + greeting in the body |
| [resources/views/emails/bank_verification/tenant_success.blade.php](resources/views/emails/bank_verification/tenant_success.blade.php) | Header + details border green → blue |

### 2026-10-28 — Tenant Agreement / Move-in tabs: Save buttons removed; the upload itself saves and emails the landlord

**Reverses the 2026-10-14 "Save" step.** On `tenant/applications/{id}` the Agreement tab and the Move-in tab no longer have a **Save** button or the "Saved {date}" / "Not saved yet" badge. The checklist lines above them stay as the status ("Signed agreement not uploaded (required)", "Move-in inspection report …", "Move-in date …").

- **Upload Signed Copy** (`uploadSignedAgreement()`, in the landlord controller) now sets `agreement_submitted_at = now()` and emails the landlord `LandlordSignedAgreementReceivedMail` (signed copy attached) right away; flash "Signed agreement uploaded and sent to your landlord.".
- **Upload Inspection Report** (`uploadInspectionReport()`) now sets `movein_submitted_at = now()` and emails the landlord `LandlordInspectionReportReceivedMail` (report attached, quoting the consent wording ticked with this upload); flash "Inspection report uploaded and sent to your landlord.".
- Both sends are try/catch: the upload is already stored, so a mail failure is logged and the tenant is told "...Your landlord can see it on the application." instead.
- The **"Please save first" leave-page guard** is switched off (`if (false && ...)`, kept in place in case Save comes back) — nothing is ever "unsaved" now, and leaving it on would have trapped the tenant.
- `submitAgreement()` and its route `tenant.applications.submit-agreement` are left in place but nothing links to them. The re-upload / delete / change-move-in paths still clear the saved timestamps as before (harmless: nothing reads them for display any more).

Tested through the HTTP kernel as tenant 1158 / application 65 with `Mail::fake()` inside a rolled-back transaction: the page renders with no Save button and no "Not saved yet" / leave guard, checklist still shown; uploading a signed PDF stored it, set `agreement_submitted_at`, sent exactly one signed-agreement mail to the landlord and flashed the new message; uploading the inspection report with the consent ticked stored it, set `movein_submitted_at`, sent exactly one inspection mail; the page afterwards still has no guard. (The only remaining "Save" on the page is inside the hidden Change Move-in Date modal, whose trigger has been commented out since 07-10.) Both probe files deleted — `tenants/1158/AGREEMENT/` identical to before — and app 65 back to no uploads. `php -l` on both controllers; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Save forms + saved badges removed from both tab footers; leave guard switched off |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `uploadSignedAgreement()` marks it submitted and emails the landlord |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `uploadInspectionReport()` marks it submitted and emails the landlord |

### 2026-10-28 — Tenant Agreement tab: "Signed & Uploaded Date & Time", recorded in the tenant's time zone

On `tenant/applications/{id}?tab=agreement` the **"Sign & Upload By"** row (the landlord's deadline) is now **"Signed & Uploaded Date & Time"**: once the tenant has uploaded the signed agreement it shows when, in full local form in the zone they uploaded from, e.g. "7:35 A.M. Wednesday, October 28, 2026 (PDT), Time in Vancouver" (`TimezoneService::formatLocalDateTime`, same format as the property pages). Before the upload it reads "Not uploaded yet · due by {sign-by date}" (+ red **Overdue** once passed), so the deadline isn't lost.

- **Stored per upload:** new `tenant_applications.signed_agreement_uploaded_at` (timestamp) + `signed_agreement_timezone` (varchar 64), after `signed_agreement_file`. `uploadSignedAgreement()` sets both; the zone comes from a hidden `upload_tz` in the Upload Signed Agreement modal, filled by the browser (`Intl…resolvedOptions().timeZone`), via `TimezoneService::postedTimezone()` — **NULL when missing or invalid**, never the app's fixed "EST".
- **Display:** `TenantApplication::signed_agreement_uploaded_display` — the recorded zone (label = its city); otherwise the tenant's province zone with "City, PR" (new public `User::formatInOwnTimezone()` wrapping the existing private formatter).
- **Existing rows:** the migration backfills `signed_agreement_uploaded_at` from the stored file name (`signed_agreement_YYYYmmdd_His.pdf`, written in the app zone `EST`): applications 54, 60, 64. Their zone stays NULL (never recorded), so they show in the tenant's province zone — e.g. app 54: 07:48 EST → "9:48 A.M. Saturday, August 29, 2026 (ADT), Time in Red Bank Reserve, NB".

Tested: migration run, both columns confirmed and the 3 rows backfilled. Real `uploadSignedAgreement()` for application 65 in rolled-back transactions with `Mail::fake()`: `upload_tz=America/Vancouver` → stored and shown in PDT "Time in Vancouver", matching the current Vancouver time; `Mars/Base` and empty → stored NULL with the time set, shown in the tenant's province zone ("Time in North York, ON"). Before upload the row reads "Not uploaded yet · due by 30 Oct 2026"; old label gone; hidden `upload_tz` present and filled by the browser on the real rendered page (headless Edge reported this machine's zone). Probe files deleted — tenant folder identical to before — and app 65 back to no upload. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_10_28_000000_add_signed_agreement_upload_time_to_tenant_applications_table.php](database/migrations/2026_10_28_000000_add_signed_agreement_upload_time_to_tenant_applications_table.php) | New — two columns + backfill from the file name |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | Cast; `signed_agreement_uploaded_display` accessor |
| [app/Models/User.php](app/Models/User.php) | Public `formatInOwnTimezone()` |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `uploadSignedAgreement()` records time + posted zone |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Row relabelled and rebuilt; hidden `upload_tz` + its script in the upload modal |

**Deploy:** this adds a migration — the deploy SQL needs `ALTER TABLE tenant_applications ADD COLUMN signed_agreement_uploaded_at TIMESTAMP NULL AFTER signed_agreement_file, ADD COLUMN signed_agreement_timezone VARCHAR(64) NULL AFTER signed_agreement_uploaded_at;` plus the backfill (or run the migration).

### 2026-10-28 — "Agreement Date" is the date + time + zone the agreement number was generated

The **Agreement Date** row (tenant `tenant/applications/{id}` Agreement tab, landlord `landlord/applications/{id}` Agreement tab, both places on `admin/applications/{id}`) showed a bare `d M Y`. It now shows when the agreement number was generated, in the zone the **landlord** generated it from, e.g. "11:39 A.M. Wednesday, October 28, 2026 (ADT), Time in Halifax" — same format as "Signed & Uploaded Date & Time".

- **Stored:** new `tenant_applications.agreement_generated_timezone` (varchar 64, after `agreement_generated_by`); the moment itself was already in `agreement_generated_at`. `issueAgreementNumber()` (used by both the applicants-page **Generate** and the older `generateAgreement()`) records `TimezoneService::postedTimezone(request(), 'agreement_tz')` — NULL when missing/invalid.
- **Forms:** every form posting to `generate-agreement-id` / `generate-agreement` (1 on the applicants page, 5 on the landlord application page — 3 of them inside the disabled Communication section) carries a hidden `agreement_tz` filled by the browser.
- **Display:** `TenantApplication::agreement_date_display` — the recorded zone (label = its city); generated before the zone existed → the generating landlord's province zone ("City, PR", via `User::formatInOwnTimezone()`); older applications with only `agreement_date` → that date. No backfill needed.

Tested: migration run. Legacy application 54 (generated 13:11:31 EST, no zone) shows "2:11 P.M. Saturday, August 29, 2026 (EDT), Time in Montréal, QC" identically on the tenant, landlord and admin pages (all 200). The real `generateAgreementId()` for application 64 (number/date cleared and a temporary signed copy on the public disk, inside rolled-back transactions, `mail.default = array`): `agreement_tz=America/Halifax` → zone stored, row shows ADT "Time in Halifax" matching the current Halifax time; an invalid zone → stored NULL, shown in the landlord's province zone ("Time in Whitby, ON"). The applicants page's Generate form renders the hidden field. Temp file removed; application 64 back to `AGR-VDT9-261024-64` / Approved, property 2054 still `rented-out`. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_10_28_000001_add_agreement_generated_timezone_to_tenant_applications_table.php](database/migrations/2026_10_28_000001_add_agreement_generated_timezone_to_tenant_applications_table.php) | New — `agreement_generated_timezone` |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `issueAgreementNumber()` records the posted zone |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `agreement_date_display` accessor |
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php), [landlord/applications/show.blade.php](resources/views/landlord/applications/show.blade.php) | Hidden `agreement_tz` in the generate forms; landlord Agreement Date row |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php), [admin/applications/show.blade.php](resources/views/admin/applications/show.blade.php) | Agreement Date rows use the accessor |

**Deploy:** another migration — `ALTER TABLE tenant_applications ADD COLUMN agreement_generated_timezone VARCHAR(64) NULL AFTER agreement_generated_by;`.

### 2026-10-28 — Tenant Move-in tab shows the admin's blank Move-in Inspection Form

The Move-in tab on `tenant/applications/{id}` now has a **Move-in Inspection Form** row (above "Move-in Inspection Report") with **View** (opens in the in-page document viewer; plain href opens a new tab) and **Download** (`download` attribute, original file name), and the note "Blank form from AssuredRent. Fill it in with your landlord on move-in day, then upload it below." It is the file admin uploaded on admin/acknowledgement-details → Move-in Inspection Form (`MOVE_IN_INSPECTION_FILE`, URL via `Province::leaseFormUrl()`), resolved in `PropertyApplyController::show()` as `$inspectionFormUrl` / `$inspectionFormName`, **only when `Settings::moveInInspectionPath()` finds the file on disk** — otherwise the row is not rendered. (The copy attached to the tenant's agreement email is unchanged.)

Tested: `tenant/applications/65?tab=movein` as its tenant → 200, the row present and placed before the report row, URL `…/leasing_forms/test_doc.pdf`, which returns 200 `application/pdf` over XAMPP; in headless Edge, View opens the document viewer titled "Move-in Inspection Form". Screenshotted. The missing-file branch was not re-exercised here (it reuses `Settings::moveInInspectionPath()`, already tested on 14-10). `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | `show()` passes `$inspectionFormUrl`, `$inspectionFormName` |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Move-in Inspection Form row with View + Download |

### 2026-10-28 — Move-in inspection report upload time shown in the tenant's time zone

On the Move-in tab of `tenant/applications/{id}`, once the move-in inspection report is uploaded, its row now shows **"Uploaded: 10:44 A.M. Wednesday, October 28, 2026 (EDT), Time in Toronto"** (full local form, same as "Signed & Uploaded Date & Time"), under the View button.

- **Stored:** new `tenant_applications.inspection_report_timezone` (varchar 64, after `inspection_report_uploaded_at`, which already held the moment). `uploadInspectionReport()` records `TimezoneService::postedTimezone($request, 'upload_tz')` — NULL when missing/invalid. The Upload Inspection Report modal posts a hidden `upload_tz` filled by the browser. `deleteUpload()` now clears the zone together with the file/name/time.
- **Display:** `TenantApplication::inspection_report_uploaded_display` — recorded zone (label = its city), else the tenant's province zone ("City, PR"). No backfill needed (applications 60 and 64 already had `inspection_report_uploaded_at`).

Tested: migration run. Legacy application 60 shows "6:31 P.M. Wednesday, October 14, 2026 (EDT), Time in Kitchener, ON". Real `uploadInspectionReport()` for application 65 (consent ticked, rolled back, `Mail::fake()`): `upload_tz=America/Toronto` → zone stored, row shows the current Toronto time "Time in Toronto"; invalid zone → NULL, shown in the tenant's province zone ("Time in North York, ON"); `deleteUpload(…, 'inspection')` clears the file and the zone. Before upload no "Uploaded" line, and the modal carries `upload_tz`. One probe file left on disk by an aborted first run was deleted; `tenants/1158/AGREEMENT/` identical to before and app 65 has no inspection report. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_10_28_000002_add_inspection_report_timezone_to_tenant_applications_table.php](database/migrations/2026_10_28_000002_add_inspection_report_timezone_to_tenant_applications_table.php) | New — `inspection_report_timezone` |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | Upload records the zone; delete clears it |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `inspection_report_uploaded_display` accessor |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | "Uploaded:" line in the report row; hidden `upload_tz` in the upload modal |

**Deploy:** third migration of the day — `ALTER TABLE tenant_applications ADD COLUMN inspection_report_timezone VARCHAR(64) NULL AFTER inspection_report_uploaded_at;`.

### 2026-10-28 — Inspection report upload time as its own row

Follow-up to the entry above: the upload time moved out of the "Move-in Inspection Report" row into its **own row directly below it**, **"Inspection Report Uploaded Date & Time"** (matching the Agreement tab's "Signed & Uploaded Date & Time"). It shows the full local form in the zone the tenant uploaded from (else their province zone), "Uploaded" if the time is unknown, or "Not uploaded yet" before an upload. The inline "Uploaded:" line was removed so the time isn't shown twice.

Tested through the HTTP kernel: application 65 → "Not uploaded yet"; legacy 60 → "6:31 P.M. Wednesday, October 14, 2026 (EDT), Time in Kitchener, ON"; 65 with an upload recorded from `America/Edmonton` (rolled back) → "8:46 A.M. Wednesday, October 28, 2026 (MDT), Time in Edmonton". Row order on the Move-in tab: Meeting with Landlord > Final Move-in > Move-in Inspection Form > Move-in Inspection Report > Inspection Report Uploaded Date & Time. No old inline line left. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | New row under the report row; inline "Uploaded:" line removed |

### 2026-10-28 — Blue banner on the landlord "Signed agreement received" email; its upload time in the tenant's zone

`emails/landlords/signed_agreement_received` (sent by `LandlordSignedAgreementReceivedMail` when the tenant uploads the signed agreement) now opens its card with the layout's blue `banner` — **"Signed Agreement Received"** — and the "Hello {landlord}," greeting moved into the body as `<h2>`. Its **Uploaded** row was the server's `now()` in the app zone ("28 Oct 2026, 9:48 AM"); it now uses `TenantApplication::signed_agreement_uploaded_display`, the same full local time as the tenant's Agreement tab (falls back to the old format only if there is no recorded upload time). The mail is built after `uploadSignedAgreement()` saves the time and zone, so the value is always available.

Tested by rendering the real mailable for application 65: banner, greeting as `<h2>`, no plain heading, no tenant email in the body; screenshotted. With an upload recorded from `America/Vancouver` (rolled back) the row reads "7:49 A.M. Wednesday, October 28, 2026 (PDT), Time in Vancouver"; with no zone, the tenant's province zone ("Time in North York, ON"). Not sent through SMTP. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/emails/landlords/signed_agreement_received.blade.php](resources/views/emails/landlords/signed_agreement_received.blade.php) | `banner` + greeting in the body |
| [app/Mail/LandlordSignedAgreementReceivedMail.php](app/Mail/LandlordSignedAgreementReceivedMail.php) | `uploadedAt` from `signed_agreement_uploaded_display` |

### 2026-10-28 — No signed-agreement re-upload once the agreement number is issued

On `tenant/applications/{id}?tab=agreement` the **Upload / Re-upload Signed Copy** button is hidden once the application has an `agreement_id` (the landlord reviewed that copy and generated the number), and `uploadSignedAgreement()` refuses it server-side **before** validation or storage: redirect to `?tab=agreement` with "Your agreement number has already been issued, so the signed copy can no longer be changed. Please contact support if it needs correcting." — nothing is written and no landlord email is sent. View / Download Signed Agreement stay. (Deleting the signed copy was already blocked after the number: `deleteUpload()` checks `agreement_id`, and its button has been commented out since 07-10.) The move-in inspection report upload is not affected — it comes after the agreement number.

Tested through the HTTP kernel: application 54 (number issued) renders no upload/re-upload button; application 65 (no number) still does. A direct `uploadSignedAgreement()` call for 54 with a real PDF (rolled back, `Mail::fake()`) left the row's signed file / upload time / submitted time unchanged, flashed the message, redirected to the Agreement tab, sent no mail, and wrote no file to `tenants/1137/AGREEMENT/`. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Upload/Re-upload button only while `!agreement_id` |
| [app/Http/Controllers/Landlord/PropertyApplicationReviewController.php](app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) | `uploadSignedAgreement()` refuses once `agreement_id` is set |

### 2026-10-28 — Tenant dashboard "Agreement & Move-in" card; accepted notification names the agreement number

After the tenant uploads the signed agreement, `tenant/dashboard` now shows an **"Agreement & Move-in"** card (`#agreement-progress`, green outline, count badge), above "Agreement to Sign". Per application (signed copy uploaded, still finalized, not Rejected, **no inspection report yet**): property + property ID badge, landlord, application no., move-in date, and then either
- **number not issued yet:** "Signed agreement uploaded · {upload time in the tenant's zone}" + "Your landlord will review it and issue the agreement number. You will get an email when it is issued." + **View Agreement** (`?tab=agreement`), or
- **number issued:** "Agreement number issued: AGR-…" + "Issued {`agreement_date_display`, the landlord's zone}" + an amber **Next:** "fill in the move-in inspection form with your landlord on move-in day and upload it." + **Upload Move-in Inspection Report** (`?tab=movein`).

The card drops off once the inspection report is uploaded. Built with Eloquent in `TenantDashboardController` (`$agreementProgress`) so the time-zone display accessors can be used.

**Bell:** the tenant's accepted-application notification (`NotificationFeed::tenant()`, key unchanged) now reads e.g. "Your application for Nabapally (ASR-290826-000022) - Application ASR-PA-290826-000028 was accepted. Agreement number: AGR-KPKK-260829-54 — upload your move-in inspection report", linking to `?tab=movein` (was `#movein`) while the report is missing. It still only covers decisions in the last 30 days (unchanged); the dashboard card has no window.

Tested through the HTTP kernel: tenant 1137 / app 54 (number issued, no inspection) → card with the number, "Issued 2:11 P.M. Saturday, August 29, 2026 (EDT), Time in Montréal, QC", the Next step and the upload button; tenant 1150 / app 60 (inspection uploaded) → no card; app 65 with its number cleared (rolled back) → the "waiting for the agreement number" state with the signed-upload time. App 65 itself had just been numbered for real through the browser (AGR-H8HR-261028-65, `agreement_generated_timezone` / `signed_agreement_timezone` = `Asia/Kolkata`), which shows the earlier time-zone work recording live; its card reads "Issued 8:21 P.M. Wednesday, October 28, 2026 (IST), Time in Kolkata". Bell text for app 54 checked with its `updated_at` moved into the window (rolled back). Screenshotted at 1440px. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantDashboardController.php](app/Http/Controllers/Tenant/TenantDashboardController.php) | `$agreementProgress` |
| [resources/views/tenant/dashboard.blade.php](resources/views/tenant/dashboard.blade.php) | "Agreement & Move-in" card |
| [app/Services/NotificationFeed.php](app/Services/NotificationFeed.php) | Accepted message adds property ID, application no., agreement number; `?tab=movein` link |

### 2026-10-28 — Tenant can close an income-verification request on the dashboard (hide only)

Each request in the "Income Verification Requested" card on `tenant/dashboard` has a **Close** button (`btn-outline-secondary`, `aria-label` naming the property). It asks first (SweetAlert: "Close this request?" — "It will be removed from your dashboard. Your landlord's request stays open, so you can still verify later using the link in your email."; buttons **Keep it** (focused) / **Yes, close it**).

Per the user's decision this **only hides it for the tenant** — the `income_verifications` row, its link and the landlord's view are untouched; the landlord is not told. On confirm the page posts the request's `ivreq:{id}` key to the existing `notifications.dismiss` endpoint (stored in `notification_dismissals`), so the matching bell item disappears too; the item is removed in place, the count badge updates, and the card goes when it was the last one. `TenantDashboardController` excludes requests whose `ivreq:{id}` key the tenant has dismissed. Failure → error popup, button re-enabled.

Tested: tenant 1158's dashboard shows IV #38 with Close; the real `NotificationController::dismiss()` for `ivreq:38` (rolled back) → the card item and the bell item are gone, the income-verification row is unchanged (`email_sent`, same link/expiry) and the landlord's Income Verification sub-tab still shows the open request; dismissal removed by the rollback. In headless Edge on the real page (fetch stubbed): Close opens the confirmation with focus on **Keep it**; Keep it posts nothing and the item stays; Yes posts `ivreq:38` and removes the item and the now-empty card. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantDashboardController.php](app/Http/Controllers/Tenant/TenantDashboardController.php) | Excludes requests the tenant closed (`ivreq:%` dismissals) |
| [resources/views/tenant/dashboard.blade.php](resources/views/tenant/dashboard.blade.php) | Close button + `data-iv-key` per request; confirm + dismiss JS |

### 2026-10-28 — Move-in inspection report: re-upload only within 3 days of the first upload

On the tenant's Move-in tab, the **Upload / Re-upload Inspection Report** button is shown only before the first upload and for **3 days after the first upload** (`TenantApplication::INSPECTION_REUPLOAD_DAYS`). While the window is open the row says "You can re-upload until {deadline in full local form, the zone the report was uploaded from}"; after it, the button (and the inspection Delete button) is hidden and the row says "This report is final: re-upload was open for 3 days after the first upload."

- **Window start never moves:** new `tenant_applications.inspection_report_first_uploaded_at` (timestamp, after `inspection_report_uploaded_at`), set once by `uploadInspectionReport()` (`?: now()`), not changed by re-uploads or by `deleteUpload()` — otherwise each re-upload (which updates `inspection_report_uploaded_at`) would extend the window. Backfilled from `inspection_report_uploaded_at` for existing reports (apps 60 and 64, whose earliest upload was never recorded).
- **Server-side:** `uploadInspectionReport()` refuses outside the window **before** validation/storage (redirect to `?tab=movein`, "The inspection report can only be re-uploaded within 3 days of the first upload, so it can no longer be changed. Please contact support if it needs correcting.") — nothing stored, no landlord email. `deleteUpload(…, 'inspection')` refuses too.
- Model helpers: `inspectionReuploadDeadline()`, `canUploadInspectionReport()`, `inspection_reupload_deadline_display`.

Tested: migration run, 60/64 backfilled. App 64 (first upload 24 Oct) → no button, "final" note; app 65 (none) → "Upload Inspection Report". On app 65 with the real `uploadInspectionReport()` (rolled back, `Mail::fake()`): first upload sets `first_uploaded_at` and the page shows "Re-upload Inspection Report" + "You can re-upload until 11:03 A.M. Saturday, October 31, 2026 (EDT), Time in Toronto"; a re-upload with the start moved to 2 days ago is accepted and the start isn't moved; with the start 3 days + 1 minute ago the upload is refused with the message, the stored file unchanged and no landlord mail; the page then hides the button and shows the final note. Probe files deleted; tenant folder and app 65 unchanged. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_10_28_000003_add_inspection_report_first_uploaded_at_to_tenant_applications_table.php](database/migrations/2026_10_28_000003_add_inspection_report_first_uploaded_at_to_tenant_applications_table.php) | New — column + backfill |
| [app/Models/TenantApplication.php](app/Models/TenantApplication.php) | `INSPECTION_REUPLOAD_DAYS`, cast, `inspectionReuploadDeadline()`, `canUploadInspectionReport()`, deadline display accessor |
| [app/Http/Controllers/Tenant/PropertyApplyController.php](app/Http/Controllers/Tenant/PropertyApplyController.php) | Upload / delete refused outside the window; first-upload time set once |
| [resources/views/tenant/property_applications/show.blade.php](resources/views/tenant/property_applications/show.blade.php) | Button + Delete only inside the window; deadline / final note |

**Deploy:** fourth migration of the day — `ALTER TABLE tenant_applications ADD COLUMN inspection_report_first_uploaded_at TIMESTAMP NULL AFTER inspection_report_uploaded_at; UPDATE tenant_applications SET inspection_report_first_uploaded_at = inspection_report_uploaded_at WHERE inspection_report_uploaded_at IS NOT NULL AND inspection_report_first_uploaded_at IS NULL;`.

### 2026-10-28 — admin/users: no delete for a tenant or landlord with an agreement number

On `admin/users`, a user who has an **agreement number on any application** — as the tenant (`tenant_applications.tenant_id`), or as the landlord who owns the property — no longer gets the red delete (trash) button. A disabled grey **lock** button sits in its place, with the title "Has a rental agreement (agreement number issued) - cannot be deleted" and an `aria-label`. For an already-deleted (trashed) user in that position, Restore stays but **Permanent delete** is hidden.

Server-side, `UserController::destroy()` and `forceDelete()` return **403** with "This user has a rental agreement (agreement number issued), so the account cannot be deleted." (new private `denyAgreementUser()`, next to the existing `denySystemUser()`). The ids are worked out once per page by the new public static `agreementLockedIds(array $ids)` (two queries: tenants, and landlords via `properties.user_id`). The page's delete / force-delete AJAX error popups now show the server's message instead of the generic "Failed to delete user.".

Tested through the HTTP kernel as admin over every page of the Tenants & Landlords tab: the 17 users shown with the lock are exactly the users with an agreement number in the DB (as tenant or landlord); none of them has a delete button; 22 others still do. Inside a rolled-back transaction: `destroy()` on locked user 1126 → 403 with the message, user untouched; `forceDelete()` → 403; `destroy()` on unlocked user 1164 → 200 and soft-deleted (rolled back afterwards). `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/UserController.php](app/Http/Controllers/Admin/UserController.php) | `agreementLockedIds()`, `denyAgreementUser()`; `has_agreement` per row; destroy / forceDelete refuse |
| [resources/views/admin/users/index.blade.php](resources/views/admin/users/index.blade.php) | Lock instead of delete; permanent delete hidden; error popups show the server message |

### 2026-10-28 — Blue banner on the landlord "Move-in inspection report received" email; its upload time in the tenant's zone

`emails/landlords/inspection_report_received` (sent by `LandlordInspectionReportReceivedMail` when the tenant uploads the move-in inspection report) now opens its card with the layout's blue `banner` — **"Move-in Inspection Report Received"** — with the greeting moved into the body as `<h2>`. Its **Uploaded** row was the server's `now()` in the app zone; it now uses `TenantApplication::inspection_report_uploaded_display` (the zone the tenant uploaded from, else their province zone), the same value as the tenant's Move-in tab. The mail is built after `uploadInspectionReport()` saves the time and zone.

Tested by rendering the real mailable for application 65 with an upload recorded from `America/Winnipeg` (rolled back): banner, greeting as `<h2>`, no plain heading, Uploaded "10:07 A.M. Wednesday, October 28, 2026 (CDT), Time in Winnipeg"; screenshotted. (App 65 also has a real inspection report the user uploaded through the browser, recorded as `Asia/Kolkata`.) Not sent through SMTP. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/emails/landlords/inspection_report_received.blade.php](resources/views/emails/landlords/inspection_report_received.blade.php) | `banner` + greeting in the body |
| [app/Mail/LandlordInspectionReportReceivedMail.php](app/Mail/LandlordInspectionReportReceivedMail.php) | `uploadedAt` from `inspection_report_uploaded_display` |

### 2026-10-28 — Blue banner on the landlord "Final agreement" email, with the Agreement Date

`emails/landlords/agreement_finalized` (sent by `LandlordAgreementFinalizedMail` when the landlord generates the agreement number) now opens its card with the layout's blue `banner` — **"Final Agreement Confirmed"** — with the greeting moved into the body as `<h2>`. It also gained an **Agreement Date** row under Agreement ID: `TenantApplication::agreement_date_display`, the generation time in the zone the landlord generated it from (same as the application pages' Agreement Date). `issueAgreementNumber()` saves that time/zone before the mail is sent.

Tested by rendering the real mailable for application 65 (numbered for real today from `Asia/Kolkata`): banner, greeting as `<h2>`, no plain heading, Agreement Date "8:21 P.M. Wednesday, October 28, 2026 (IST), Time in Kolkata"; screenshotted. Not sent through SMTP. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/emails/landlords/agreement_finalized.blade.php](resources/views/emails/landlords/agreement_finalized.blade.php) | `banner`, greeting in the body, Agreement Date row |
| [app/Mail/LandlordAgreementFinalizedMail.php](app/Mail/LandlordAgreementFinalizedMail.php) | `agreementDate` from `agreement_date_display` |

### 2026-10-28 — Applicants cards: agreement number shown in the header

On `landlord/properties/{property}/applicants`, once an application has an agreement number it is shown in the **card header**, as a green pill (`.applicant-agr-no`, `fa-file-contract`, `sr-only` "Agreement number:") under the status badge ("Accepted"). It was removed from the agreement meta line in the body (which keeps the move-in date / sign-by). The tracker's "Agreement — Issued" step is unchanged.

Tested through the HTTP kernel as the owning landlords: property 2055 → header shows AGR-H8HR-261028-65, property 2054 → AGR-VDT9-261024-64 (only the numbered application), and no agreement number left in the body meta line on either. Screenshotted at 1440px; at 482px no header element passes the card edge. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Agreement number pill in `.applicant-appno`; removed from `.agr-meta`; `.applicant-agr-no` style |

### 2026-10-28 — Applicants cards: agreement number + move-in date as a key-facts strip (supersedes the header pill)

**Supersedes "agreement number shown in the header" above.** On `landlord/properties/{property}/applicants` the agreement number **and the move-in date** now sit in a full-width **key-facts strip** directly under the card header (a `<dl class="applicant-keyfacts">`), instead of pills squeezed into the column beside the avatar (which wrapped onto separate lines at every width — the column is only ~380px).

- Two equal columns with a divider; each fact is a small uppercase label above a bold 15px value — **AGREEMENT NO.** (green accent bar + tint, `fa-file-contract`) and **MOVE-IN DATE** (blue accent bar + tint, `fa-truck-moving`). With only one fact (e.g. move-in before the number is issued) it takes the full width.
- "Changed by tenant" is a small amber chip under the date, with the previous date in its tooltip.
- Move-in shows once the agreement has been sent (same condition as before); the body's agreement line now only carries "Sign by …" while the tenant still has to sign, and isn't rendered otherwise.
- Header is back to name / IDs / application no. / status only.

Tested: property 2055 (numbered) and 2054 rendered through the HTTP kernel; app 65 set to "sent, not signed, date changed by tenant" in a rolled-back transaction. Measured in headless Edge at 1440 / 1024 / 482px: both columns exactly half the card (e.g. 262 + 262 of 527px), a single fact spans the card, 0 elements past the card edge, no page overflow. Screenshotted at 1440 and 482px. `<div>` count balanced (92/92) after removing two lines left behind by the first edit. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Key-facts `<dl>` under the header; pills removed from the header and move-in from the body line; `.applicant-keyfacts` / `.keyfact*` styles |

### 2026-10-28 — Applicants cards: agreement number + move-in date moved into the header's right side

**Supersedes the key-facts strip above.** The empty right side of the card header is now used: **Agreement No.** and **Move-in Date** sit there as two stacked blocks (190px, small uppercase label above a bold value, green / blue accent bar and tint), between the identity column and the **#1** badge. "Changed by tenant" is an amber chip on its own line under the date, so the block keeps its width.

- **Responsive by card width, not viewport** — the card is a CSS size container (`container-type: inline-size`): card ≤ 500px (two cards per row at ~1024px, phones) → the facts drop under the identity as two equal columns; ≤ 380px → one under the other (the agreement number never breaks mid-number).
- **#1** is pinned to the header's top-right corner (absolute), so it never takes its own row; the identity keeps right padding for it whenever it shares the line.
- Markup: the `<dl class="applicant-keyfacts">` moved inside `.applicant-head` (before the Sl. No.); nothing else changed. Container queries / `:has()` need a 2023+ browser.

Tested with property 2055's real card (numbered) and app 65 set to "sent, not signed, date changed by tenant" (rolled back), in headless Edge at 1440 / 1200 / 1024 / 768 / 482px: wide cards (527 / 646px) put both blocks at the right (x 278 / 397, 190px each) with no overlap with the identity or #1; the 407px and 400px cards show two equal columns; the 319px card stacks them full width; no element past the card edge at any width. Screenshotted 1440 (both cases), 1024 and 482. (The automated overlap check reported the identity's padded box touching #1 on narrow cards — the text itself doesn't, as the screenshots show.) `<div>` count still balanced. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Key facts inside the header; container-query layout; #1 pinned top-right |

### 2026-10-28 — Header key facts only once the agreement number is issued

Follow-up: the Agreement No. / Move-in Date blocks in the applicants card header now render **only when the application has an agreement number**. Before that (agreement sent, number not yet issued) the move-in date — with the "Changed by tenant" badge — is back on the agreement line in the body, next to "Sign by" while the tenant still has to sign; that line isn't rendered when it would be empty.

Tested through the HTTP kernel: property 2055 / 2054 (numbered) → header shows both facts, body line empty; app 65 set (rolled back) to sent + unsigned + date changed → no header facts, body "Move-in 05 Nov 2026 Changed by tenant · Sign by 30 Oct 2026"; signed but not numbered → no header facts, body "Move-in 05 Nov 2026 Changed by tenant". `<div>` count balanced; `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/landlord/applications/applicants.blade.php](resources/views/landlord/applications/applicants.blade.php) | Header facts gated on `agreement_id`; move-in back on the body line before the number |

### 2026-11-01 — Mobile responsiveness sweep: every page measured at 375px and 768px

All GET pages for the three roles plus the guest pages (108 URLs, incl. tab / sub-tab variants, invoices, edit and apply forms) were loaded over XAMPP in headless Edge with real session cookies, at 375px and 768px, with every tab pane and collapse forced open, and checked for anything wider than the screen outside a horizontal scroll container. Before: 22 pages failed at 375px (page up to 717px wide, or table content clipped). After: **0**, at both widths.

**Root cause (almost every failure):** `custom-style.css` gave **every** `.table` a `min-width: 600px` (650px under 576px) on mobile. That is right inside a `.table-responsive` (it scrolls sideways) but pushed every other table — the two-column key/value tables on the property, ticket, KYC-review and financial-check pages — 650px wide, so the whole page zoomed out on phones (the reported `landlord/properties/{id}` bug). Inside `.table-kv` (tenant profile, agreement, move-in, background/income sub-tabs) the rows were wider than the table's `overflow:hidden` box, so values were cut off.

| File | Change |
|---|---|
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css) | Mobile `min-width` now only on `.table-responsive .table:not(.table-kv)`; tables that don't scroll wrap long values (`td` `overflow-wrap:anywhere`, `th` `break-word` — `anywhere` on labels shrank them to one letter) and let badges wrap (a nowrap date badge widened the tenant property table); long top-bar user name truncated with an ellipsis under 576px (`.nav-user-name`) |
| [resources/views/layouts/partials/navbar.blade.php](resources/views/layouts/partials/navbar.blade.php) | `nav-user-name` class + `title` on both name spans |
| [resources/views/tenant/application/step2.blade.php](resources/views/tenant/application/step2.blade.php) | `#refsTable` gets `table-responsive` (8-column references table) |
| [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php) | ≤768px: `.row.g-5` gutter 3rem → 1.5rem; `main > section { overflow-x: clip }` so AOS fade-left/right (starts 100px off-side) can't widen the page |

Not changed: `tenant/kyc/status` measured 981px only because it is a JSON endpoint. The floating notifications panel opens over content on phones (closable) — unchanged.

**Testing note:** in Chrome mobile emulation (`Emulation.setDeviceMetricsOverride`, `mobile:true`) `window.innerWidth` grows to the content width when a page overflows — compare against `document.documentElement.clientWidth` instead, or an overflowing page reports as fitting.

### 2026-11-01 — Homepage "Latest Properties" section, managed by admin with an order number

The public homepage (`frontend/index.blade.php`) has a **Latest Properties** section (`#properties`) directly above "Why Choose Us": up to **6** property cards, **3 per row** on desktop (`col-lg-4`), 2 on tablet, 1 on phones, styled like the tenant property cards (cover photo or home-icon placeholder, "Available {date}" chip, hover "View Property" bar, title, rent, address, property ID, type, bd / ba / Pets Ok / Parking). Bootstrap 5 + Bootstrap Icons, styles in the page's own `<style>` block. Cards link to `tenant.properties.show`; a guest is sent to login first. The section is not rendered when no property is marked.

**Admin decides what shows:** new page **admin → Homepage Properties** (`admin/homepage-properties`, `Admin\HomepagePropertyController`, sidebar item after Landlord Properties, permission group "Landlord Properties"). It lists every **approved, not-rented** property (same rule as the tenant property list: no application that is Approved with an agreement number) with a **Show on Homepage** checkbox and an **Order No.** (1–999; 1 shows first, blanks come after the numbered ones, newest first). One Save for the whole list; once 6 are ticked the rest are disabled in JS, and the server refuses more than 6, an ineligible property, or an order outside 1–999. A marked property drops off the homepage by itself when it is rented. There is deliberately no search box — Save sends the whole list.

New columns `properties.show_on_home` (bool, default 0) and `home_display_order` (unsigned smallint, nullable). `HomepagePropertyController::forHomepage()` is the single query the homepage uses.

Tested through the HTTP kernel in a rolled-back transaction (13/13): nothing marked → no section; admin page lists all 19 eligible; tenant 403; save 3 with orders 3 / 1 / blank → homepage order 1, 3, blank, rendered above Why Choose Us; 7 ticked, an unapproved property and order 0 each rejected with nothing changed; untick works; a rented property drops off. Screenshotted the homepage at 1440px and 500px and the admin page. `php -l`; `php artisan view:cache`; `permissions:sync` (2 added).

| File | Change |
|---|---|
| [database/migrations/2026_11_01_000000_add_homepage_display_to_properties_table.php](database/migrations/2026_11_01_000000_add_homepage_display_to_properties_table.php) | New — `show_on_home`, `home_display_order` |
| [app/Http/Controllers/Admin/HomepagePropertyController.php](app/Http/Controllers/Admin/HomepagePropertyController.php) | New — `eligible()`, `forHomepage()`, `index()`, `update()` |
| [resources/views/admin/homepage_properties/index.blade.php](resources/views/admin/homepage_properties/index.blade.php) | New — the admin page |
| [app/Http/Controllers/Frontend/HomeController.php](app/Http/Controllers/Frontend/HomeController.php) | Passes `$featuredProperties` |
| [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php) | Latest Properties section + card styles |
| [routes/web.php](routes/web.php), [app/Support/AdminAccess.php](app/Support/AdminAccess.php), [layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php), [app/Models/Property.php](app/Models/Property.php) | Routes, permission group, sidebar link, `show_on_home` cast |

**Deploy:** `ALTER TABLE properties ADD COLUMN show_on_home TINYINT(1) NOT NULL DEFAULT 0 AFTER property_status, ADD COLUMN home_display_order SMALLINT UNSIGNED NULL AFTER show_on_home;` before uploading, then `php artisan permissions:sync` (or open admin/roles as Super Admin).

**Follow-up (same day): homepage switch on the admin property list.** `admin/properties` has a **Homepage** column (after Status). Only rows that are approved and not rented out get a switch and an Order No. box; every other row shows a dash, so the Pending / Rejected / Rented-out tabs have no switch. A change saves immediately by AJAX (`PATCH admin/properties/{property}/homepage` -> `HomepagePropertyController@toggle`, route `admin.properties.homepage`): it refuses a property that isn't approved / is rented, refuses a 7th (re-ordering one already shown is fine), and validates the order (1-999). On failure the switch/box goes back to what it was and an error popup explains why. A "Shown on homepage: N of 6" counter sits under the tabs. Changing a property's status away from Approved (`updateStatus`) also takes it off the homepage. Tested through the HTTP kernel in a rolled-back transaction, 15/15 (approved tab shows 10 switches, pending/rented tabs none, pending property refused, order applied to the homepage, order 0 and a 7th refused, unmark, tenant 403, status->pending un-marks, counter). Screenshotted the approved tab.

### 2026-11-01 — Public property details page from the homepage (basic info only)

The homepage Latest Properties cards now open **`/properties/{id}`** (`frontend.properties.show`, `Frontend\PropertyController@show`, view `frontend/property-show`, standalone Bootstrap 5 like the homepage), viewable without login. It shows only basic listing information: photo gallery (cover first, thumbnails switch the main photo; only files on disk), property ID, title, address / city / province, monthly rent, available-from date, the property features (bedrooms, washrooms, house / property type, parking, pets, smoking, Wi-Fi, utilities, washing machine, separate entrance, basement) and the description. **Not shown:** the lease agreement / any document, and anything about the landlord (name, email, mobile). A note says those are shared only with verified tenants through their account.

Access: only properties admin has put on the homepage that are still approved and not rented (`HomepagePropertyController::eligible()` + `show_on_home`); anything else, including a pending/rented property with the flag set or a non-numeric id, is 404, so guests can't browse other listings by changing the id. Call to action: guest -> **Login to Apply** (goes to the tenant property page, so login redirects there) + **Create an Account**; logged-in tenant -> **View & Apply**; other roles see a short note. On phones the title/price/apply box comes before the photos and the header buttons shorten to icons.

Tested through the HTTP kernel in a rolled-back transaction, 13/13: guest 200 with title, ID and rent; no landlord name/email/mobile and no agreement path; guest CTA; homepage card links to the page; unmarked approved, pending-with-flag, rented-out and non-numeric ids are 404; tenant sees View & Apply linking to `tenant.properties.show`. Screenshotted at 1440px (no photos) and 500px (5 photos). The thumbnail click was not exercised in a browser.

| File | Change |
|---|---|
| [app/Http/Controllers/Frontend/PropertyController.php](app/Http/Controllers/Frontend/PropertyController.php) | New |
| [resources/views/frontend/property-show.blade.php](resources/views/frontend/property-show.blade.php) | New |
| [routes/web.php](routes/web.php) | `GET /properties/{id}` (numeric) |
| [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php) | Cards link to the public page |

### 2026-11-01 — admin/settings: Logo & Favicon tab (site-wide)

`admin/settings` has a **Logo & Favicon** tab (before Manage FAQs). An earlier, unfinished version of it was in the view wrapped in an HTML comment and never shown; its upload code saved `Storage::disk('public')->url()` (`/storage/branding/...`), which this install doesn't serve. Now:

- **Storage:** uploads go to `public/upload/branding/` (`logo_<stamp>_<rand>.<ext>`, extension from the file's real type) and `SITE_LOGO_URL` / `SITE_FAVICON_URL` hold the public-relative path. Replacing or removing deletes the previous file. Rules: logo PNG/JPG/WEBP up to 2 MB (**SVG dropped** - it can carry script), favicon PNG/ICO up to 512 KB. Each has a live preview and a "Remove ... use the default" checkbox (only while a custom file is set). A logo/favicon change, or a failed upload, returns to this tab.
- **Helpers:** `Settings::brandingPath($key)` (only accepts `upload/branding/...` paths that exist on disk), `Settings::logoUrl()` / `Settings::faviconUrl()` - fall back to `public/images/logo.png` / `favicon.png`.
- **Used everywhere the logo/favicon was hard-coded:** `layouts.admin` favicon (replaced `config('assured.brand.favicon_url')`), `layouts.custom-guest`, the sidebar, all auth pages, the public homepage (header + footer), property details, contact thank-you, landlord reference, maintenance page, the landlord invoice. Three frontend pages had the favicon pointing at `https://assuredrent.com/...` - now local. `emails/layouts/base` sets `$logoUrl` from the helper too, but **that layout never renders a logo** (the variable is unused), so emails are unaffected.

Tested with a real form POST (every field of the settings form re-posted) in a rolled-back transaction, 22/22: tab visible with the default previews; SVG logo and a text file named .png rejected with the error on the tab; valid upload stored both files and redirected to `?tab=branding`; `/`, `/login`, `/register/email`, `/secret-admin/login` and `/admin/dashboard` all render the new logo and favicon with no old `images/logo.png` left; replacing the logo deletes the old file and leaves the favicon alone; removing both falls back to the defaults and deletes the files; tenant 403. Probe files removed. Screenshotted the tab. No migration (settings rows). On the live server the folder `public/upload/branding` is created on first upload.

**Follow-up (same day): Properties menu item.** The homepage header menu gets **Properties** (between How It Works and FAQ, linking to `#properties`) and the footer Quick Links get the same entry - both only while the Latest Properties section is rendered (`$featuredProperties->isNotEmpty()`). Checked: live page has the two links + the section; with nothing marked (rolled-back transaction) there are no links and no section. The extra item made the labels wrap at ~1024px, so menu links and the Login button are `white-space: nowrap` and slightly tighter between 992 and 1199px; screenshotted at 992 / 1024 / 1200 / 1440, one line each.

### 2026-11-01 — Banners: optional advertiser website URL

Banners are client advertisements, so `admin/banners/create` and `admin/banners/{id}/edit` have an optional **Website URL** field (new `banners.link_url`, varchar 500). Validated `url:http,https` (so `javascript:`, `ftp:` and a bare `example.com` are refused, with "Enter a full website address starting with http:// or https://"); empty clears it. The banner list shows the link. On the homepage hero slider a banner with a URL becomes a link that opens the site in a new tab (`rel="noopener noreferrer sponsored"`, accessible label "... visit website (opens in a new tab)") and shows a small "Visit website" chip; banners without one stay plain. `HomeController` selects `link_url`; its cache key went `front.banners` -> `front.banners.v2` so a cached copy without the column isn't reused.

Tested through the HTTP kernel in a rolled-back transaction, 13/13: both forms render the field; the three bad values rejected with the message; a URL with a query string saved; the image untouched; list shows it; the homepage renders exactly one linked slide with the chip; clearing removes the link. Screenshotted the edit page.

| File | Change |
|---|---|
| [database/migrations/2026_11_01_000001_add_link_url_to_banners_table.php](database/migrations/2026_11_01_000001_add_link_url_to_banners_table.php) | New |
| [app/Models/Banner.php](app/Models/Banner.php), [app/Http/Controllers/Admin/BannerController.php](app/Http/Controllers/Admin/BannerController.php) | `link_url` fillable, validated, saved in store/update |
| [resources/views/admin/banners/create.blade.php](resources/views/admin/banners/create.blade.php), [edit.blade.php](resources/views/admin/banners/edit.blade.php), [index.blade.php](resources/views/admin/banners/index.blade.php) | Field; link in the list |
| [app/Http/Controllers/Frontend/HomeController.php](app/Http/Controllers/Frontend/HomeController.php), [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php) | Slide links to the site |

**Deploy:** `ALTER TABLE banners ADD COLUMN link_url VARCHAR(500) NULL AFTER description;` before uploading.

**Follow-up (same day): banner size changed to 1280 x 1000.** The required banner size was 1600 x 600 (8:3), but the homepage hero slider shows each slide at **636 x 500** on desktop (500px tall, `object-fit: cover`; measured 546 x 500 at 1280px, 456 x 500 at 1024px, 696 x 500 at 992px, 516 x 350 at 768px), so a 1600 x 600 image lost most of its width. The rule is now `dimensions:width=1280,height=1000` (2x the desktop slot, about the same shape) in both `store()` and `update()`, with the message "Banner must be exactly 1280x1000 pixels (the homepage slider size)." The create/edit pages say so, plus a note to keep text and logos near the centre because tablets/phones crop the edges. Existing banners are not changed - they keep their 1600 x 600 images until replaced. Tested in a rolled-back transaction, 5/5: both pages show the new size and no 1600; a 1600 x 600 upload is refused with the new message; 1280 x 1000 is accepted on edit and create. Probe files removed.

**Follow-up (same day): live homepage preview on the banner forms.** `admin/banners/create` and `/{id}/edit` show a **Homepage preview** under the upload box (new partial `admin/banners/partials/slider-preview`): a desktop frame at the slider's real shape (636 x 500) and a phone frame (336 x 350), rounded, `object-fit: cover`, with the same dark gradient, title and description overlay as the homepage and a "Visit website" chip when a valid URL is typed. The edit page starts with the saved image (only if the file exists); choosing or dropping a file swaps it in straight away (`blob:` URL, hooked into the page's existing `previewBanner()`), and title / description / URL update the overlay as you type (blank falls back to the homepage's own default wording). It also checks the picked file's pixel size: green "correct" for 1280 x 1000, amber "This image is W x H px. It must be exactly 1280 x 1000 px, otherwise it will not be saved." otherwise. The upload box's old full-size preview is hidden and the edit page's current image is now a 320px thumbnail. Tested in headless Edge driving the page's own JS: saved image shown on load, desktop frame 636 x 500, a 1600 x 600 file gives the amber message, 1280 x 1000 the green one, both frames switch to the new image, title and Visit website chip update. Screenshotted; create/edit/list return 200.

**Follow-up (same day): any banner size, saved after a confirmation.** Supersedes the exact-size rule above. The `dimensions` rule was removed from `store()`/`update()` (still image, jpg/jpeg/png/webp, max 4 MB); 1280 x 1000 is now the *recommended* size (`BannerController::BANNER_W/H`). If the picked file isn't 1280 x 1000, clicking Save/Update opens a SweetAlert "Save this image size?" ("This image is W x H px, not the recommended 1280 x 1000. It will appear on the homepage cropped exactly as in the preview." - **Yes, save it** / **Go back**, Go back focused); Yes sets the hidden `confirm_size=1` and submits. The server enforces it too (`requireSizeConfirmation()`, via `getimagesize`): an off-size upload without `confirm_size` returns to the form with "This image is W x H px, not the recommended 1280x1000. Check the homepage preview and confirm to save it as it is." The image is saved as uploaded (not resized) - the slider crops it with `object-fit: cover`, exactly as the preview shows. Picking a new file resets the confirmation. Page text changed from "Required"/"Exactly" to "Recommended". Tested through the kernel in a rolled-back transaction (1600 x 600 refused without confirmation and saved as-is with it; 1280 x 1000 needs none; a text-only edit unaffected; create 900 x 900 refused/accepted the same way; probe files removed) and in headless Edge with the page's JS (off-size submit blocked and popup shown; Go back submits nothing; Yes submits with confirm_size=1; a correct-size file submits straight away). Screenshotted the popup.

**Follow-up (same day): linked banners are clearly marked on the homepage.** The faint translucent "Visit website" chip was easy to miss. A banner with a `link_url` now shows a white **"Visit website"** badge (link + external-link icons) in the slide's top-right corner, and the chip under the description became a solid white button reading **"Visit <domain> ->"** (host from the URL, `www.` dropped, e.g. "Visit google.com"). Hovering zooms the photo slightly and nudges the button (no motion under `prefers-reduced-motion`). Banners without a URL are unchanged. Of the current banners only "House Three" has a URL; "One" and "Two" have none, so they show no badge. Screenshotted at 1440px and 500px.

**Follow-up (same day): Banners menu moved under Dashboard.** In the admin sidebar the **Banners** item now comes right after **Dashboard** (was between Complaints and Support Tickets); same permission gate (`admin.banners.index`) and active state. `AdminAccess::MENU_ORDER` was updated to match, so the role editor lists the Banners group second too. Checked by rendering `admin/banners`: sidebar reads Dashboard | Banners | Sponsors & Ads | ... and Banners is highlighted.

### 2026-11-01 — Deploy package `assuredrent-01-11-26-v2` + `DB/deploy_2026_11_01.sql`

`assuredrent-01-11-26-v2/` (and its zip) holds every file changed on 01-11-26 at its original path - 41 files, which include the 4 files of the morning's `-v1` package, so v2 replaces v1 - plus `DB/deploy_2026_11_01.sql` and `DEPLOY_NOTES.txt` (order, file list, post-upload checks). The SQL adds `properties.show_on_home` / `home_display_order` and `banners.link_url` (`ADD COLUMN IF NOT EXISTS`, re-runnable, no data changed); run it before uploading. After upload, open `admin/roles` once as the Super Admin so the 3 new admin routes reach the role editor (no SSH on live). Local test data was deliberately left out: the favicon set in admin/settings and the banner 10 image / link.

Tested: the SQL ran twice on a scratch database holding copies of `properties` and `banners` with the new columns dropped - 0 errors both runs, columns identical to local (name, type, nullability, default, position), row counts preserved; scratch dropped. Every packaged file compared byte-for-byte with the project (0 differences); zip has 43 entries. `php -l` on all changed PHP, `view:cache` and `route:list` pass.

### 2026-11-05 — Landlord dashboard: "Finalized Tenant" column on the Rented Out tab

The **Rented Out** tab of Applications Received on `landlord/dashboard` has a new **Finalized Tenant** column between Property Rental Status and Applicants: the tenant's name as a link, a green **Finalized** tag and the Tenant ID badge. The name opens that tenant's details, `landlord/applications/{id}?tab=tenant-profile`. The Available tab is unchanged.

The tenant comes from the same rule as "rented" (application `Approved` with an `agreement_id`), loaded in one query for the page's properties. **Two older properties hold two such applications:** 2032 (`BENS BASEMENT`, apps 34 and 35, the same tenant) and 2046 (`My Basement For Rent`, apps 52 Peter Wang and 53 Preyansh Dutta, different tenants). The most recently finalized one is shown, so 2046 shows Peter Wang. A deleted tenant account shows "Tenant account not available" with no link.

Tested through the HTTP kernel as landlords 1142, 1139 and 1130 on `?app_tab=rented`: 200, 5 column headers, one link and tag per row, every name and Tenant ID equal to the DB, the column absent from the Available tab, and every link target 200 with the right tenant. Soft-deleting the tenant in a rolled-back transaction gives the "not available" text and no link. Screenshotted at 1440px; at a true 375px (iframe) the page doesn't overflow and the table scrolls inside `.table-responsive`. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Landlord/LandlordDashboardController.php](app/Http/Controllers/Landlord/LandlordDashboardController.php) | `$finalizedTenants`, keyed by property |
| [resources/views/landlord/dashboard.blade.php](resources/views/landlord/dashboard.blade.php) | Finalized Tenant column, Rented Out tab only |

### 2026-11-05 — Tenant dashboard: "Finalized" tag on Applied Properties

On `tenant/dashboard`, an application the landlord has finalized for this tenant now shows a green **Finalized** tag beside the property name in the Applied Properties card, the same tag as the landlord dashboard's Finalized Tenant column. The rule is `finalized_at` set and status not Rejected, so the tag appears as soon as the landlord finalizes (before the agreement number), and goes away if the landlord moves the selection to another tenant. `finalized_at` was added to the card's select, so there is no extra query.

Tested through the HTTP kernel as tenant 1158 (3 applications): only `New Property 281026` (application 65) has the tag. In a rolled-back transaction: 65 Rejected → no tag; 65 with `finalized_at` cleared → no tag; Pending application 63 finalized → tag on that row only. Both rows verified restored. Screenshotted at 1440px; at a true 375px (iframe) no page overflow and the tag stays inside its row. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Tenant/TenantDashboardController.php](app/Http/Controllers/Tenant/TenantDashboardController.php) | `ta.finalized_at` in the `$applied` select |
| [resources/views/tenant/dashboard.blade.php](resources/views/tenant/dashboard.blade.php) | Finalized tag beside the property name |

### 2026-11-05 — Ads use the banner page's image preview and size rule

`admin/ads/create` and `admin/ads/{id}/edit` now work like the banner pages for the image. Ads and banners share the homepage slider, so the slot is the same. The exact 1600×600 rule is gone: **1280×1000 is recommended, any size can be uploaded**, and an off-size file is saved only after the "Save this image size?" popup, as uploaded and not resized. The server checks this too (`confirm_size`). Both pages show the live desktop + phone homepage preview, and the edit page's current image is now a 320px thumbnail. Existing ads keep their images (ad 1 is 1600×600, so its preview shows how the slider crops it) and can be edited without re-uploading.

`requireSizeConfirmation()` moved from `BannerController` to the trait `Admin\Concerns\ConfirmsSliderImageSize`, used by both controllers. `partials/slider-preview` gained optional `$inputId` and `$previewFn`, which default to the banner page's values. The ad pages' date check changed from jQuery on every `form` to a capture-phase listener on this form, so a wrong date range stops the save before the size popup opens.

Tested with `AdController` / `BannerController` called directly on a temporary ad in a rolled-back transaction, because `update()` unlinks the replaced image and the real ad must not be used: off-size refused without confirmation and nothing replaced, saved with it, 1280×1000 and no-file saves need no confirmation, a non-image still rejected, same on create, banner rule unchanged. Ad 1's image verified unchanged by md5 and probe files removed. Ran the rendered edit and create pages' own JS in headless Edge: saved image shown on edit, desktop frame 636×500, warning for 1600×600 and success for 1280×1000, popup on save, Go back submits nothing, Yes submits with `confirm_size=1`, a new file resets it, and a wrong date range shows the date error instead. Edit page screenshotted at 1440px. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/Concerns/ConfirmsSliderImageSize.php](app/Http/Controllers/Admin/Concerns/ConfirmsSliderImageSize.php) | New — the shared size check |
| [app/Http/Controllers/Admin/AdController.php](app/Http/Controllers/Admin/AdController.php) | `dimensions` rule removed; uses the trait in `store()` / `update()` |
| [app/Http/Controllers/Admin/BannerController.php](app/Http/Controllers/Admin/BannerController.php) | Uses the trait |
| [resources/views/admin/banners/partials/slider-preview.blade.php](resources/views/admin/banners/partials/slider-preview.blade.php) | Optional `$inputId`, `$previewFn` |
| [resources/views/admin/ads/create.blade.php](resources/views/admin/ads/create.blade.php), [edit.blade.php](resources/views/admin/ads/edit.blade.php) | Recommended-size text, preview, capture-phase date check; thumbnail on edit |

### 2026-11-05 — Ads list thumbnail uses the homepage slider's shape

The thumbnail on `admin/ads` was 200px wide at the image's own shape (200×75 for a 1600×600 ad). It now has the slider's 636:500 shape with `object-fit: cover`, so it crops the same way as the homepage and the edit page's preview, and the `alt` uses the ad's title. The `admin/banners` list is unchanged.

Tested through the HTTP kernel as admin (200) and measured in headless Edge at 1440px and a true 375px (iframe). Screenshotted. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/admin/ads/index.blade.php](resources/views/admin/ads/index.blade.php) | Thumbnail shape + `alt` |

### 2026-11-05 — Ad types from a table, ad URLs, and a scrolling logo strip below the homepage hero

`admin/ads/create` and `/{id}/edit` have a **Website URL** input and an **Ad Type** dropdown. The dropdown comes from the new **`ad_types`** table (`id`, `name`, `placement`, `sort_order`, `is_active`) and ads link to it through `ads.ad_type_id`, so **a type is added or renamed in the table alone, with no code**. `name` is the dropdown label. `placement` says where its ads show: `slider` or `logo_strip`; a value other than those two shows nowhere, and a brand-new location would need code. Seeded rows: 1 Banner (`slider`), 2 Company / Brand Logo (`logo_strip`). `is_active = 0` hides a row from new choices, while an ad already on it keeps it. A row in use can't be deleted (FK restrict). Every existing ad became type 1.

- **Rules by placement:** `slider` keeps the banner size rule and preview, URL optional. `logo_strip` has no size rule or popup, shows a logo preview instead, and **requires a URL**, because clicking the logo opens it. URLs must be `http`/`https`.
- **Homepage:** `frontend/partials/logo-strip`, directly below the hero, shows active `logo_strip` ads in date range with a file on disk, in `display_order`. Boxes are a fixed 90px high (64px under 768px) with the logo centred both ways; width follows the logo, capped at 320px (200px on phones). Logos are gray until hover or keyboard focus, and the strip pauses on hover. A click opens the URL in a new tab, as linked banners do. It is CSS only: two identical groups, the second hidden from keyboard and screen readers. Under `prefers-reduced-motion` there is no movement and only one group, wrapped. No logos, no section. A slider ad's URL now also makes its slide clickable.
- `admin/ads` shows the type name and URL, and logo thumbnails aren't cropped.

Tested with temporary ads in rolled-back transactions: type and URL rules, bad URLs, inactive and unknown types, a new table row appearing in the dropdown and driving the strip with no code, moving an ad to a slider row, renaming, FK protection, status/date/missing-file hiding the strip, and slider ads unaffected. Banner/ad size suite re-run 22/22. Real mouse events in headless Edge: gray then color on hover, pause, click opens the URL, centring, phone height, reduced motion, form switching between types, no size popup for logos. `php -l`; `php artisan view:cache`.

**Local only:** seven dummy logos (`invoice_no = 'DUMMY-LOGO'`, files `public/upload/ads/ad_dummy_logo_*`) were added for preview. They must not go to the live server.

**Pre-existing, not changed:** the homepage is 60px wider than the viewport at 1440px, before and without the strip. The About section's AOS `fade-up-left` starts off to the side, and the `overflow-x: clip` guard is only active up to 768px.

| File | Change |
|---|---|
| [database/migrations/2026_11_05_000000_create_ad_types_table.php](database/migrations/2026_11_05_000000_create_ad_types_table.php) | New — `ad_types` + seed; `ads.ad_type_id` (FK), `ads.link_url` |
| [app/Models/AdType.php](app/Models/AdType.php), [app/Models/Ad.php](app/Models/Ad.php) | New model; `adType()` relation and fillable |
| [app/Http/Controllers/Admin/AdController.php](app/Http/Controllers/Admin/AdController.php) | Type and URL rules, size check only for non-logo placement |
| [app/Http/Controllers/Frontend/HomeController.php](app/Http/Controllers/Frontend/HomeController.php) | Ads split by placement; `$logoAds`; slide `link_url` |
| [resources/views/admin/ads/partials/type-and-link.blade.php](resources/views/admin/ads/partials/type-and-link.blade.php), [logo-preview.blade.php](resources/views/admin/ads/partials/logo-preview.blade.php) | New — the fields, logo preview, form switching |
| [resources/views/admin/ads/create.blade.php](resources/views/admin/ads/create.blade.php), [edit.blade.php](resources/views/admin/ads/edit.blade.php), [index.blade.php](resources/views/admin/ads/index.blade.php) | Include the partials; type and URL on the list |
| [resources/views/admin/banners/partials/slider-preview.blade.php](resources/views/admin/banners/partials/slider-preview.blade.php) | Size popup skipped while the preview is hidden |
| [resources/views/frontend/partials/logo-strip.blade.php](resources/views/frontend/partials/logo-strip.blade.php), [frontend/index.blade.php](resources/views/frontend/index.blade.php) | New strip, included after the hero |

**Deploy:** run the migration, or create `ad_types` with the two rows and add `ad_type_id BIGINT UNSIGNED NOT NULL DEFAULT 1` (FK) and `link_url VARCHAR(500) NULL` to `ads`, before uploading the files.

### 2026-11-05 — Homepage logo strip restyled

Supersedes the sizes in the entry above. Each logo now sits in a white rounded card with a soft shadow, fixed 88px high (68px under 768px), at least 170px wide (120px on phones), with padding, so logos of different shapes get the same visual weight. Logo width follows the logo inside the card, capped at 200px (130px on phones). The strip has a soft gradient background, a small "Our Partners & Sponsors" heading, and fades out at both edges. On hover the card lifts with a stronger shadow as the logo turns to color. The admin logo preview uses the same card, and the local dummy logos were redrawn (still `DUMMY-LOGO`, local only).

Tested on the real homepage over Apache in headless Edge: 7 logos, cards 88px at 1440px and 68px at 375px, logos centred, hover gives color + pause and links to the logo's URL, no overflow at 375px. Screenshotted at 1440px (normal and hover) and 375px. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/frontend/partials/logo-strip.blade.php](resources/views/frontend/partials/logo-strip.blade.php) | Card style, heading, background, edge fade |
| [resources/views/admin/ads/partials/logo-preview.blade.php](resources/views/admin/ads/partials/logo-preview.blade.php) | Same card in the admin preview |

### 2026-11-05 — Ad form in two steps; logos auto-fit their card; strip heading removed

`admin/ads/create` and `/{id}/edit` are now two steps on one page, sharing `admin/ads/partials/form` (one `<form>`, posted at the end). **Step 1, Ad Details:** Sponsor, Ad Type, Amount, From/To Date, Invoice, Website URL, Title, Status (edit), Description, Note, Remarks. **Step 2, Banner or Logo** (by the chosen type's placement): the upload with its preview; banner keeps the size text and confirmation, logo has neither.

Next checks the current step's required fields and date range, Previous never blocks, and the step circles can be clicked. On create a missing image shows an inline error. Enter on step 1 moves on instead of submitting. After a failed save, step 2 reopens only when the image is the sole error, otherwise step 1.

- **Buttons on the left** of the card footer: the floating notifications panel covers the bottom-right corner, and the first version's Next sat under it, so a click opened a notification instead.
- **Logo auto-fit:** logos use `height: 100%` + `object-fit: contain` in the card, so any upload fits: small ones grow (40×20 → 116×58), wide ones are capped at 200px (130px on phones) without stretching. The admin preview matches.
- **Heading removed:** "Our Partners & Sponsors" is gone from the strip; the section keeps it only as an `aria-label`.
- **Global loader fix (all `layouts.admin` pages):** the loader's submit listener runs first, so any form whose script stopped the submit stayed behind the loader for 10s. It now clears when the submit was prevented.

Tested with real mouse and keyboard in headless Edge on the rendered create and edit pages, plus the server suites (36/36, 22/22) on temporary ads, files removed. Banner and logo flows, required fields, wrong dates, missing image, size popup, logo sizes 40×20 / 600×80 / 500×500, Enter, step circles, Previous, reopen-on-error, 375px. `php artisan view:cache`.

| File | Change |
|---|---|
| [resources/views/admin/ads/partials/form.blade.php](resources/views/admin/ads/partials/form.blade.php) | New — the two-step form and its script |
| [resources/views/admin/ads/create.blade.php](resources/views/admin/ads/create.blade.php), [edit.blade.php](resources/views/admin/ads/edit.blade.php) | Now just the header + the partial |
| [resources/views/admin/ads/partials/logo-preview.blade.php](resources/views/admin/ads/partials/logo-preview.blade.php), [resources/views/frontend/partials/logo-strip.blade.php](resources/views/frontend/partials/logo-strip.blade.php) | Auto-fit; heading removed |
| [resources/views/layouts/partials/custom-script.blade.php](resources/views/layouts/partials/custom-script.blade.php) | Loader clears when a submit is prevented |

`admin/ads/partials/type-and-link` was removed; its fields are in `form`.

### 2026-11-05 — `admin/ads`: one tab per ad type, with a separate preview for each

The list now has a tab per `ad_types` row (`?type=<id>`), with a count badge, so a new table row gets its own tab with no code. An inactive row keeps a tab only while it still has ads; an unknown id opens the first tab. **Logo tab:** each logo previews in the homepage card (`.ad-logo-box`, moved to `custom-style.css`; gray until hovered). **Banner tab:** the image previews in the slider's 636:500 shape and crop. Add New preselects the open tab's type, and a save returns to the saved ad's type tab.

Found on the way: the list had `paginate(10)` with **no page links**, so an 11th ad could not be reached; links are added and keep the tab. `display_order` is a varchar, so the list sorted 10 before 2; it now sorts as a number. Dragging on page 2 restarted the order at 1 and collided with page 1; `reorder()` now takes the page's `offset`.

Tested with temporary data in rolled-back transactions: two tabs in table order, each listing only its type, counts equal to the DB, unknown tab, new and inactive rows, Add New preselect, 14 logos over two pages, numeric order, drag on page 2 leaving page 1 in place, redirect after save, each tab's preview. All other suites re-run (36/36, 22/22, browser 28/28). The tests set ad 1 up as a banner inside their own transaction, because it was saved as a logo through the browser. Screenshotted at 1440px; at 375px (iframe) the logo cards stay inside the page. `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/AdController.php](app/Http/Controllers/Admin/AdController.php) | `index()` tabs + numeric sort; `create()` default type; redirects keep the tab; `reorder()` offset |
| [resources/views/admin/ads/index.blade.php](resources/views/admin/ads/index.blade.php) | Tabs, separate previews, pagination links |
| [resources/views/admin/ads/partials/form.blade.php](resources/views/admin/ads/partials/form.blade.php) | Preselects `$defaultTypeId` |
| [public/admin/css/custom-style.css](public/admin/css/custom-style.css), [resources/views/admin/ads/partials/logo-preview.blade.php](resources/views/admin/ads/partials/logo-preview.blade.php) | `.ad-logo-box` moved to the shared stylesheet |

### 2026-11-05 — Homepage logo strip: 5px less gap between cards

`.logo-strip-item` padding: 10px → 7.5px each side (gap 20px → 15px), and 7px → 4.5px on phones (14px → 9px). Measured on the real homepage at 1920, 1440 and 375px.

### 2026-11-05 — Homepage logo strip: uniform cards, fixed gap

Supersedes the card sizes and gap above. Every card is now the same size, **196×84** (148×68 on phones), and the logo fits itself inside it (`width/height: 100%`, `object-fit: contain`), so uploads of any shape line up. The look is flatter: hairline border, 10px radius, no resting shadow, on white with thin top and bottom rules; hover lifts 2px with a light shadow as the logo turns to color.

**The gap is now the same at every width:** 15px (9px on phones). Before, `justify-content: space-around` spread leftover width into the gaps, so it was 76px at 1920px and the padding change had no effect there. Logos now repeat until a group is wider than any screen (at least 24 cards per group) and sit at `flex-start`. Only the first copy of each logo is reachable by keyboard and screen readers, and only that copy shows under `prefers-reduced-motion`. Speed stays constant however many logos there are.

The admin form and list previews use the same card (`.ad-logo-box` in `custom-style.css`).

Measured on the real homepage in headless Edge at 1920, 1440 and 375px: one card size, one gap, logos centred, the two groups join exactly, each group wider than the screen; hover gives color, lift and pause. Screenshotted.

### 2026-11-05 — Logo strip on a light tint of the theme's blue

The homepage logo strip's background is now `#dce8f4`, a light tint of the theme's deep blue (`#0d3b66`, tried first and lightened on request), with white cards on it, replacing the white strip and its top and bottom lines. On hover a card gets the `--accent-color` green border and a soft blue shadow as the logo turns to color. Measured and screenshotted on the real homepage at 1920, 1440 and 375px.

The strip also has a 20px `margin-top`, separating it from the hero.

The mouse-scroll indicator at the bottom of the homepage hero is hidden (commented out in `frontend/index.blade.php`).

### 2026-11-05 — Homepage content comes from `resources/content/homepage.json`

All the **text** on the public homepage now comes from one JSON file (text only, by request): page title, menu labels, hero text, stats and button labels, About, How It Works, Why Choose Us, FAQ, contact cards and form wording, footer text, legal popups, the fallback slider text, plus card labels and accessibility text. FAQ items, stats, steps' points and similar lists loop over the JSON, so adding one adds it on the page; a new About feature or How It Works step gets a generic check icon until one is added in the Blade.

**Not in the JSON:** images, links, icons and popup ids stay in the Blade. Banners and ads, logos, Latest Properties, site logo and favicon, WhatsApp number and social URLs stay admin-managed. The chatbot is separate, and server validation messages stay in `ContactController`.

- `App\Support\HomepageContent` reads the file. View: `$c('hero.subtitle')`, `$c->list('faq.items')`. A missing key renders empty, never a 500.
- **A broken file can't take the site down:** a valid file is copied to `storage/app/homepage-content.last-good.json`; a broken or missing file falls back to that copy and logs the error. **The site then keeps showing the old text, so if an edit doesn't appear, check `laravel.log`.**
- All values are escaped, so HTML in the JSON shows as text; formatting like bold needs a code change.

Tested: the rendered page before and after compared tag by tag, 1273 tags each, and the only differences are `&` correctly written as `&amp;` and one script string's quotes. With temporary JSON and storage paths (the real file untouched): JSON holds no URLs, icons or ids, changed values, added FAQ and stat, changed menu label, `{year}`, HTML escaped including in the script, broken file, missing file, nothing readable, empty and wrong-shaped JSON, fallback slides. In headless Edge on the real page: title, menu, accordion, both legal popups, mobile message, menu scroll; no JS errors; no overflow at 375px.

| File | Change |
|---|---|
| [resources/content/homepage.json](resources/content/homepage.json) | New — the content |
| [app/Support/HomepageContent.php](app/Support/HomepageContent.php) | New — reader with last-good fallback |
| [app/Http/Controllers/Frontend/HomeController.php](app/Http/Controllers/Frontend/HomeController.php) | Injects it as `$c` |
| [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php), [frontend/partials/logo-strip.blade.php](resources/views/frontend/partials/logo-strip.blade.php) | Read from `$c`, lists loop over the JSON |

**Deploy:** upload `resources/content/homepage.json` with the code, or the homepage renders with empty text.

**Security, open, not changed:** with the project root as the served folder, `.env`, `composer.json`, `routes/web.php` and `storage/logs/laravel.log` all return 200 over HTTP on local Apache. If the live server is set up the same way, secrets are downloadable. Checked on local only, by status code.

### 2026-11-05 — New homepage hero wording

Hero title is now "Verify. Connect. Rent with Confidence." ("with Confidence." takes the green highlight, on its own line), with a new bold line under it (`hero.tagline`, `.hero-tagline`, 1.6rem / 1.25rem on phones) and a new subtitle, all in `homepage.json`. The title's weight is set to 800. Measured at 1440, 1024 and 375px on the real homepage. The highlight sits on its own line through `.hero-title span { display: block }`.

### 2026-11-05 — New homepage About wording

The About section's title and text were replaced in `homepage.json`, with a new `about.intro` lead line. The "Alternative marketing version" line in the supplied copy was treated as a note and not published. The four feature items are unchanged. The About text sizes were then evened out: title 32px (26px on phones), intro 18px medium, text 16px. The intro line is gray (`--text-muted`), like the paragraph under it.

### 2026-11-05 — `landlord/properties`: first tab renamed Available

The "My Properties" tab is now labelled "Available"; the page heading stays "My Properties". The tab still lists every property that is not rented, in any status (pending and rejected included).

### 2026-11-05 — Landlord dashboard: three cards hidden, My Rating moved to the profile dropdown

`landlord/dashboard` no longer shows My Properties, My Rating or Current Tenant; they are kept in `@if (false)`. **My Rating** now sits at the top of the top-bar profile dropdown on every landlord page: stars, average and count linking to `landlord.ratings.index`, or "No ratings yet." without a link. It runs one small query per landlord page. Tenant and admin dropdowns are unchanged. `LandlordDashboardController` still builds the hidden cards' data.

### 2026-11-05 — Tenant dashboard: My Rating moved to the profile dropdown too

The My Rating card on `tenant/dashboard` is hidden (`@if (false)`) and the same dropdown block now serves tenants, reading `tenant_ratings` and linking to `tenant.ratings.index`. With no agreement or income-verification card left for the right column, the left column takes the full width. Tested with tenants holding real ratings, a tenant with none, a landlord regression run and both dashboards at 1440 and 375px.

### 2026-11-05 — Landlord dashboard cards; Applications list on its own page

`landlord/dashboard` now has admin-style overview cards and a **Create New Property** button. Cards: Applications Received, **New Applications** (not opened yet, count in the red chip while above 0), Total Tenants, Properties Listed, Available, Rented Out. The card styles moved from the admin dashboard to `partials/stat-pill-styles`, shared by both.

The Applications Received list moved unchanged to `landlord/applications` (`landlord.applications.received`, `LandlordDashboardController@applications`), reached from a new **Applications** sidebar item with a red count of new applications. That item stays highlighted on the applicants, application, background and income pages; Dashboard no longer does. List rows show a red "N new" badge (the applicants cards deliberately have none), and the applicants page's back button returns to Applications.

- **"New" means** no `property_application_engagements` row, the record `show()` already writes the first time the landlord opens an application. Opening the applicants cards doesn't clear it; opening the application does. Rejected applications count too if never opened.
- **Total Tenants** = distinct tenants with an Approved application and an agreement number. **Available** = approved and not rented, so it can be lower than the Available tab on `landlord/properties`, which also lists pending and rejected properties.

All six landlord dashboard cards use the same olive style; the New Applications count stays in the red chip while above 0.

### 2026-11-05 — Logo at the bottom of every HTML email

All HTML emails now end with the centred logo: `emails/layouts/base` (44 views), the 10 standalone `bank_verification` views and `complaints/new_submitted`, through `emails/partials/footer-logo`. It is embedded in the message (`cid:`), so it shows where clients block remote images, and sits on a white chip for dark-mode clients; a render outside a real send uses the public URL. The image is `public/images/email-logo.png`, a 360px copy of `images/logo.png` (that file is 14474px wide and 500 KB, too heavy for email). **If `logo.png` changes, regenerate the copy.** Plain-text versions can't carry an image and are unchanged. **Deploy:** upload `public/images/email-logo.png`.

### 2026-11-05 — Opening a notification marks it read; the bell count stays live

For landlords and tenants, clicking a notification (navbar bell or floating panel) now dismisses it through the existing `notifications.dismiss` endpoint and then opens its page. The dismissal is awaited (up to 1.5s), so the next page can't render the old count. The bell also re-renders on every dismissal and on the panel's 20-second poll; before, it only updated on a page load.

**Deliberately not marked read by a click:** admin rows, which are open work that clears itself when handled, and a tenant's income verification request (`ivreq:`), because its dismissal also hides the dashboard card holding the verify link. A dismissal is per user and permanent.

**3-day limit:** landlord and tenant notifications leave the bell and the panel 3 days after they were raised, read or not (`NotificationFeed::VISIBLE_DAYS`). Admin rows are exempt, because they are open work that clears itself when handled. The dashboard cards, Applications badges and agreement cards are separate from this feed, so pending work stays visible there.

### 2026-11-05 — File uploads: PDF or image only

Audited every file input and its server rule. **Word (.doc/.docx) removed everywhere:** property agreement, Finalize Tenant agreement, province leasing forms and the move-in inspection form are now **PDF only**; the tenant's move-in inspection report is **PDF or JPG/PNG**. Each changed in the picker, the help text, the server rule and the error message. The background-check documents and property image pickers now list exactly the types the server takes.

Already correct and unchanged: signed agreement, complaints, tenant documents, lease forms on the apply page, credit report (PDF only); ID proofs, insurance, tickets, references, background-check documents (PDF or image); banners, ads, property images, profile picture, logo, favicon (image only).

**Not documents, deliberately unchanged:** the database restore (`.sql`) and FAQ import (`.csv`/`.txt`) inputs on admin/settings.

No Word file is on record locally. The live server could hold some: they stay viewable and downloadable, and the document viewer's "can't be shown, please download" message stays for them.

### 2026-11-05 — Admin notifications follow the same read and 3-day rules

Supersedes the admin exemption above, which still left a read notification on screen for admins. For every role, opening a notification now marks it read for that user and opens the item itself, and the bell and panel show only the last 3 days. **Admin rows used to open `admin/notifications`; they now open the item**, because the list would no longer contain a row just read. Open on that page also marks read. `admin/notifications` keeps older unread items (`NotificationFeed::allFor()`), so pending work isn't lost; its dismissals are still per admin, so one admin reading a row doesn't clear it for another. Still not click-to-read: a tenant's income verification request (`ivreq:`).

### 2026-11-05 — Landlord dashboard: New Applications table under the cards

`landlord/dashboard` shows the Applications table again, under the overview cards, as **New Applications**: only properties with an application not opened yet (the same "new" rule as the card and sidebar badge), newest unread application first, at most **10 rows**, no tabs, search or paging. It has the same columns as the Applications page, with the Applicants button and the red "N new" badge; the header shows the total not viewed and a **View All Applications** link. A property leaves the table once all its applications are opened. **Rows are properties, not applications**, so a property with 3 unread applications is one row reading "3 new". Unread applications on a rented-out property are listed too. The full list stays on `landlord/applications`; both pages share the row partial `landlord/applications/partials/property-row`.

### 2026-11-05 — Email footer logo switched to WebP

The email footer logo (`emails/partials/footer-logo`) now uses `public/images/email-logo.webp`, generated from the 360px PNG at quality 90 with transparency kept. It is still embedded in the message (`cid:`). `email-logo.png` stays on disk so this can be reverted in one line. **Classic Outlook for Windows doesn't support WebP, so the logo can show as a broken image there.** **Deploy:** upload `public/images/email-logo.webp`.

### 2026-11-05 — Email footer logo follows the admin's logo

The footer logo in every HTML email now follows **admin/settings → Logo & Favicon**. `Settings::emailLogo()` returns a small WebP copy of the uploaded logo (`upload/branding/email_<logo name>.webp`, at most 360px wide, made at upload and otherwise on first use), or `images/email-logo.webp` when no logo is uploaded. Replacing or removing the logo deletes its copy. The size shown fits within 160×60, so a square logo isn't oversized. If a copy can't be made (GD can't read the file, or it needs over 1 GB to decode), the uploaded file itself is attached. The memory check allows about 10 bytes per pixel and raises `memory_limit` only for that step; `images/logo.png` (14474×3243) needs it, and a 5-byte estimate caused a fatal error in testing at a 128M limit.

### 2026-11-05 — Email header shows the logo instead of the app name

`emails/layouts/base` (44 email views) now shows the logo at the top left, where the "AssuredRent" heading was, using `Settings::emailLogo()`, so it follows the admin's logo. It is on a white chip for dark mode and links to the site. The footer logo was removed on request, from every email, and `emails/partials/footer-logo` deleted. **The 10 standalone `bank_verification` emails don't use this layout, so they now have no logo at all.**

### 2026-11-06 — Landlord dashboard: admin-style boxes and the full Applications table

Supersedes the 05-11-26 New Applications table and the olive cards.

- **Boxes:** the six overview numbers on `landlord/dashboard` now use the AdminLTE `small-box` style from the top row of the admin dashboard. Each box has a pastel background, a big number, the label and a short line, and a faded icon on the right, and the whole box links to its list. They sit 3 per row on wide screens and 2 on tablets, one per row on phones, where AdminLTE hides the icon. New Applications keeps its red number while above 0. Styles are `.landlord-dash-card` in `custom-style.css`.
- **Table:** below the boxes is the **full Applications Received card**, the same as on the Applications page: Available / Rented Out tabs, search, paging, Finalized Tenant and the "N new" badges. It is one partial, `landlord/applications/partials/received-card`, fed by `LandlordDashboardController::receivedData()`, so the two pages can't drift. On the dashboard, search submits to the dashboard. The latest-10 unread table and its query were removed.
- **Create New Property:** commented out on the dashboard; it is still in the Properties menu.

Tested: for landlords 1142, 1130 and 1139, with no query, `app_tab=rented`, a search and page 2, the dashboard table lists the same rows as the Applications page. Measured at 1440 / 768 / 375px: 6 boxes in 2 / 3 / 6 rows, no page overflow, icon hidden on phones.

### 2026-11-06 — Email logo back to PNG

The email logo showed with a black background in Gmail: its image proxy draws the transparent part of a WebP as black. `images/email-logo.webp` was deleted and the default is `images/email-logo.png` again; the copy made from the admin's logo is now a PNG too (`upload/branding/email_<logo name>.png`). PNG transparency works in Gmail and in classic Outlook, which can't show WebP at all. Copies already made as WebP on a server are no longer used; a new PNG copy is made on the next email.

### 2026-11-06 — Email logo is the admin's uploaded logo itself

Supersedes the email-logo copies from 05-11-26 and earlier today. There is no separate email logo file any more: `Settings::emailLogo()` returns the logo uploaded on **admin/settings → Logo & Favicon**, or the site default `images/logo.png` when none is uploaded, and only works out the size to show it at (fits 160×60, never enlarged). The file is embedded as uploaded, so its size is the email's size. **`images/logo.png` is 497 KB (14474×3243), so until the admin uploads a logo every email carries about 680 KB.** Uploading a logo of around 400px wide fixes that at once. `images/email-logo.png` / `.webp` and the copy code (`makeEmailLogo()`, `emailLogoCopyPath()`, the upload-time copy and its cleanup in `SettingsController`) were removed.

**Follow-up (same day): fixed logo container.** The header logo now sits in a fixed white box, the same size for every logo: an inner 160×60 cell inside 10/16px padding, so 192×80 overall. `Settings::emailLogo()` scales the logo to fit 160×60 and the cell centres it both ways. A first version put the padding on the sized cell, and Chrome counted padding in the height, so the box grew from 60 to 80px with taller logos; the padding now sits on an outer cell. Measured with five logo shapes (900×120, 400×100, 500×500, 120×400, 60×20): every box is 192×80, and every logo is exactly centred.

### 2026-11-06 — Homepage logo strip shows logos in their own colours

The partner logos below the homepage hero were gray (`grayscale` + 75% opacity) until hovered. They now always show in their real colours. The hover lift, the green border and the pause stay. Same for the logo previews on the admin ad pages (`.ad-logo-box`).

### 2026-11-06 — Property Tax upload beside the agreement on the landlord property form

On `landlord/properties/create` and `/{id}/edit` (shared `_form`), **Upload Agreement** and a new **Upload Property Tax** now sit side by side (`col-md-6` each; stacked below 768px), with the same drop tile.

- **File type:** PDF only, max 5 MB (`mimes:pdf`, checked on the file's content), with readable messages.
- **Required:** on create. On edit it is optional, so existing properties can still be saved. The edit form shows the current file with View and a "Remove existing file" box; uploading replaces it and deletes the old file.
- **Where it is stored:** `properties.property_tax_file_path` / `property_tax_original_name` (new migration). The file goes under `public/upload/properties/property_tax/`, named like the agreement, through a new `storePdf()` helper in `Landlord\PropertyController`.
- **Who sees it:** the landlord's, admin's and tenant's property pages show it as **Property Tax Document** (tenant access added the same day, below).
- **Label fix:** the agreement label showed two red asterisks (`.req` adds one, and there was also a `<span>`); the span was removed.

**Note:** like the agreement, the file sits in the public folder, so anyone with the exact link can open it. The name has a random part, but it is not access-controlled.

Tested: through the real `store()`/`update()` in rolled-back transactions, 13/13 checks.
- Create: refused without the file and refused for a Word file, each with the right message; saved with a PDF.
- Edit: replace (old file deleted), save with no file (kept), remove (file deleted).
- Pages: landlord, admin and edit pages show it; the tenant property page doesn't.
- Clean-up: every upload folder was compared before and after the test.
- Browser at 1440px: both halves are 553px on one row. At 375px they stack, with no page overflow. The tax input is `required` on create only.

**Deploy:** `ALTER TABLE properties ADD COLUMN property_tax_file_path VARCHAR(255) NULL AFTER agreement_original_name, ADD COLUMN property_tax_original_name VARCHAR(255) NULL AFTER property_tax_file_path;` before uploading the files.

**Follow-up (same day): tenants can view it too.** `tenant/properties/{id}` shows a **View Property Tax Document** button under the Lease Agreement, only when the file is on disk. On `landlord/properties/{id}` the row is now always shown: View, "File not available", or "Not uploaded yet" with a link to Edit Property while the property is Pending. Properties created before the field existed (e.g. 2056) have no file, and **approved properties can't be edited**, so they can't get one yet. The form hint now says tenants and AssuredRent can view it.

**Follow-up 2 (same day): the row is always shown on the tenant and admin pages too.** `tenant/properties/{id}` and `admin/properties/{id}` now always show the Property Tax Document row, as the landlord page does. It has the View button when the file is there, "File not available" when the file is missing from disk, and "Not uploaded yet" otherwise ("Not uploaded by the landlord yet" for tenants).

**Follow-up 3 (same day):** the View buttons no longer show the uploaded file name. On `landlord/properties/{id}` they read just **View Agreement** and **View Property Tax**, and admin's just **View Property Tax** (it was e.g. "View Agreement (test_doc.pdf)").

**Follow-up 4 (same day): one button style.** Every View button for a property's agreement or property tax now matches the landlord property page: a small outline button with a PDF icon reading **View Agreement** / **View Property Tax** (class `.doc-view-btn`, opens in a new tab). This applies on the admin, landlord and tenant property pages, the tenant apply page and the landlord edit form. It replaces "View Uploaded Agreement", the large navy "View Full Agreement Document" in its grey box, "View Property Tax Document", "View Lease Agreement" and the plain "View" links. `.doc-view-btn` also keeps the text readable inside an alert, where AdminLTE turns links white. The small icon-only button in the admin property list is unchanged.

### 2026-11-06 — Finalized Tenant column: eye button instead of the Finalized badge

In the Rented Out tab of Applications Received (landlord dashboard and `landlord/applications`, shared `partials/property-row`), the green **Finalized** badge beside the tenant name is replaced by a small eye button (tooltip "View Tenant Details") that opens the tenant's details, like the name link. The badge markup is commented out in place.

### 2026-11-06 — Applicants cards: two Coming Soon services

Each card on `landlord/properties/{property}/applicants` has two more Screening tiles after Contact Consent: **Rent Payment Reporting** and **Pull Current Credit Score**. Each shows an amber **Coming Soon** badge (`.badge-coming-soon`) and an eye button. The button opens a popup (`#comingSoon-rent-reporting`, `#comingSoon-credit-pull`) that says what the service will do and that it is not available yet. The tiles go in the same 2-column grid, so it now has 3 rows, and Applied On is still the last row. The wording lives in `$comingSoonServices` at the top of the view. Nothing is stored or sent; the admin applicant cards are unchanged.

**Follow-up (same day):** the Rent Payment Reporting eye button has the tooltip "Report On-Time Rent Payments and Missed Rent Payments to Tenants" (the `tip` key in `$comingSoonServices`, also its `aria-label`). The tooltip sits on a wrapper `<span>` because the button already uses `data-toggle="modal"`. Pull Current Credit Score keeps "About Pull Current Credit Score".

**Follow-up (same day): renamed to Property Tax Bill.** Every visible label now says **Property Tax Bill**:

- the form label "Upload Property Tax Bill" and "Current Property Tax Bill:" on edit;
- the row header on the landlord, admin and tenant property pages;
- the "View Property Tax Bill" buttons;
- the help text;
- the three validation messages.

Column, field and route names (`property_tax_*`) are unchanged.

### 2026-11-06 — Landlord dashboard: Applications table col-8, My Rating + Current Tenant col-4

On `landlord/dashboard` the Applications Received card now takes `col-lg-8`. Beside it, in `col-lg-4`, are the **My Rating** and **Current Tenant** cards that had been hidden on 05-11-26. My Rating is unchanged: stars and average linking to the ratings page, or "No ratings yet.". Current Tenant is now always shown, reading "No tenant yet." when there is none; it was skipped entirely before. Below 992px the two cards drop under the table. My Properties stays hidden (`@if (false)`).

Tested: the dashboard suite re-ran 19/19. Measured at 1440px, the table is 747px wide and the side cards 366px, side by side. At 768px and 375px the cards sit below the table, and the page doesn't overflow.

### 2026-11-06 — Landlord dashboard: My Rating only when rated; Current Tenant as a slider

- **My Rating:** shown only once the landlord has at least one rating; with none the card is not rendered. It now has a **View All Ratings** button to `landlord/ratings`, which lists every rating with the tenant's name and Tenant ID, the property, the stars and the date.
- **Current Tenant(s):** a Bootstrap 4 carousel with one slide per current tenant (`Approved` + agreement number, tenant not deleted), newest agreement first. Each slide shows the tenant's photo (`User::avatar_url`, with the dummy avatar as fallback), name, Tenant ID, property, move-in date and "View Profile". The whole slide links to `landlord/applications/{id}?tab=tenant-profile`.
  - Arrows and dots appear only with more than one tenant. It auto-advances every 5 s and pauses on hover.
  - With no tenant it reads "No tenant yet.".
  - One slide per tenant + property: property 2032 holds two such applications for the same tenant.
  - `$currentTenancy` is now a collection (was a single row). Styles are `.tenant-slider*` in `custom-style.css`.

Tested: landlords 1139 (3 tenants), 1142 and 1130 each have slides equal to the DB, with arrows only when there is more than one, and every slide link returns 200. Inside a rolled-back transaction, with a rating added the card and button show and the ratings page lists the tenant and "4/5"; with no agreements, "No tenant yet.". In a browser, next and prev change the slide, the photo loads at 72px, and clicking the slide opens the tenant profile.

**Follow-up (same day): slides are left-right.** Each Current Tenant slide now has the photo on the left and the details stacked on the right (name, Tenant ID, property, move-in, View Profile), wrapped in `.tenant-slide-body`; before, everything was stacked and centred. The layout is the same on phones. Measured at 1440px and 375px: photo left of the text on one row, inside the card, no page overflow.

### 2026-11-06 — My Rating removed from the profile dropdown

The My Rating block added to the top-bar profile dropdown on 05-11-26 is turned off for landlords and tenants (`@if(false && ...)` in `layouts/partials/navbar`, kept in place), so its rating query no longer runs on every page either. Landlords see their rating in the My Rating card on the dashboard, shown only once they have a rating. **Tenants now have no rating summary anywhere**: their dashboard card was hidden on 05-11-26. `tenant/ratings` itself still works.

### 2026-11-06 — "N new" badges and the sidebar count removed

The red "N new" badge beside the Applicants button (landlord dashboard and `landlord/applications`, shared `partials/property-row`) and the red count on the sidebar's **Applications** item are removed (commented out). The sidebar no longer runs `landlordNewApplicationsCount()` on every landlord page. The **New Applications** box on the dashboard, which uses the same count, is unchanged.

**Follow-up (same day):** the Applications table on the landlord dashboard pages **5 per page** (`receivedData($request, 5)`); the Applications page keeps 10.

**Follow-up (same day): Sl. No. column.** The Applications Received table (dashboard and `landlord/applications`) has a first column **Sl. No.**. It continues across pages (`firstItem() + $loop->index`), so dashboard page 2 starts at 6 and Applications page 2 at 11. The value is passed to `partials/property-row` as `$slNo`; the cell renders only when it is set. Checked on both pages and both tabs: header and cell counts match on every row.

### 2026-11-06 — Landlord Current Tenants page

New page **`landlord/current-tenants`** (`landlord.current-tenants.index`, `LandlordDashboardController@currentTenants`, view `landlord/current_tenants/index`). It is laid out like `admin/tenant-applications`: dark header, then **# | Photo | Name(ID) | Property | Status | Email | Phone No. | Move-in | eye**.

- **Rows:** current tenants, i.e. an Approved application with an agreement number and a tenant account that isn't deleted. Newest agreement first, 15 per page. One row per tenant + property.
- **Columns:** Status reads **Rented** with the agreement number. Email and phone show only once contact info was requested for that application, the same rule as the tenant profile; otherwise the row reads "Not shared" with a tooltip.
- **Links:** the eye opens the tenant's profile on the application page. The dashboard's **Total Tenants** box now opens this page (it opened the Applications page's Rented Out tab), and it has a sidebar item after Applications.
- **Shared query:** `currentTenantsQuery()` dedupes in SQL (`MAX(id)` per tenant + property). It is shared with the dashboard's Current Tenant slider, so the two always list the same tenants.

**Count note:** the Total Tenants number counts distinct tenants, and the page counts tenant + property pairs. They differ only if one tenant rents two of the landlord's properties.

**Follow-up (same day):** the Rent Payment Reporting button shows an **info icon** (`fa-info`) instead of the eye (`btnIcon` in `$comingSoonServices`). Its tooltip and popup are unchanged. Pull Current Credit Score keeps the eye.

### 2026-11-06 — Homepage logo strip: company name in a tooltip

Each logo in the strip below the hero now shows a Bootstrap 5 tooltip with the company name on hover or keyboard focus. The name is the ad's **Title** from admin/ads, or the sponsor's business name when the title is empty (the same `$logoName` already used for `alt` and `aria-label`). The tooltips are attached to `<body>` (`container: 'body'`), because the strip clips anything outside its cards, so the tooltip shows fully above the card. The strip already pauses on hover. Tested on the real homepage: 56/56 logos get a tooltip, hovering shows the right name above the card, and it hides on mouse-out.

### 2026-11-06 — Deploy package assuredrent-06-11-26-v1 + DB/deploy_2026_11_06.sql

`assuredrent-06-11-26-v1/` (and its zip) holds every file changed or created on 05-11-26 and 06-11-26 at its original path: 74 files, plus `DB/deploy_2026_11_06.sql` and `DEPLOY_NOTES.txt` (order, release summary, checks, file list). The files were found by modified date in the code folders, excluding `public/upload`.

**SQL:** the two migrations of the window. It creates `ad_types` with its 2 rows, adds `ads.ad_type_id` / `link_url` and the foreign key, and adds `properties.property_tax_file_path` / `property_tax_original_name`. MariaDB doesn't accept `ADD CONSTRAINT IF NOT EXISTS`, so the key uses `ADD CONSTRAINT ... FOREIGN KEY IF NOT EXISTS`. Run it before uploading the files. No permission sync is needed: the only new routes are landlord pages.

**Left out on purpose:** the local dummy partner logos and anything under `public/upload`.

Tested: the SQL ran twice on a scratch copy of `ads`, `properties`, `sponsors` and `users` in their pre-change shape, 6 statements and 0 errors each time. The result matched local in every column of the three tables, the foreign key was present, all 8 ads became type 1, and the scratch database was dropped. Every changed PHP file passes `php -l`, `view:cache` compiles, `homepage.json` is valid JSON, and the packaged files are byte-identical to the project.

### 2026-11-06 — Applications Received: tabs renamed Active / Finalized, Total removed; email logo box hugs the logo

- **Applications Received** (landlord dashboard and `landlord/applications`, shared `partials/received-card`): the tabs now read **Active** (was Available) and **Finalized** (was Rented Out). Labels only: the `app_tab=available|rented` params, the rule and the counts are unchanged. The "Total: N" badge after the card title is commented out. Checked as landlord 1142: both pages 200, tabs "Active 12 | Finalized 1", no Total badge.
- **Email logo** (`emails/layouts/base`): the white box now takes the logo's own size (`Settings::emailLogo()` width/height) with **2px padding**, instead of a fixed 160×60 cell inside 10/16px padding. Rendered the welcome email: box 164×40 for the default logo. Any white space still visible above/below the mark is inside the logo image itself.

### 2026-11-06 — Tenant sidebar: Dashboard first

In the tenant sidebar, **Dashboard** now comes first, above My Profile (was My Profile → Dashboard). Its lock (disabled until the profile is approved) is unchanged. Checked as tenant 1137: `tenant/dashboard` and `tenant/application/show` both 200, menu reads Dashboard | My Profile | View Properties | My Applications | Support Tickets, with the right item highlighted on each.

### 2026-11-06 — Tenant dashboard: Applied Properties col-8, Current Landlord col-4

Like the landlord dashboard: on `tenant/dashboard` the **Applied Properties** card takes `col-lg-8` and the **Current Landlord** card now sits at the top of the right `col-lg-4` (it was under Applied Properties, full width), above the agreement / income-verification cards. Its content is stacked to fit the narrow column. The left card takes full width only when there is no landlord card and no other side card. Below 992px the right column drops under the table. Checked through the HTTP kernel for all 23 approved tenants (all 200, left `col-lg-8`, landlord card in the right column); screenshotted at 1440px. Phone width not measured.

### 2026-11-06 — Tenant dashboard: Current Landlord card laid out like the landlord's Current Tenant card

The Current Landlord card on `tenant/dashboard` now uses the landlord dashboard's Current Tenant layout (`.tenant-slide*`): photo on the left (`User::avatar_url`, dummy avatar + `onerror` fallback), and on the right the name, Landlord ID badge, property, move-in date and "View Landlord". The whole card is a link.

- **Approved tenancy (landlord on AssuredRent):** opens `tenant/properties/{id}#landlord` (the property page's Landlord tab). Properties whose `property_status` isn't `approved` / `rented-out` can't be opened there (404), so for those the card opens the tenant's application (`tenant.applications.show`) instead. Today that is 2023, 2024 and 2031, whose `property_status` is **empty** in the DB (old data, not fixed here). The application page sits behind `tenant.kyc`, so a tenant without KYC is sent to KYC first (1126, 1128).
- **Landlord from the profile (step 1, not on AssuredRent):** dummy avatar, name and address; opens `tenant/application/show#previous-landlord`.
- **Neither:** "No landlord yet." (was "Landlord: —").

`TenantDashboardController` adds `landlord_avatar_url`, `landlord_code`, `property_identifier` and `landlord_url` to `$activeTenancy`. Tested for all 23 approved tenants: 7 open the Landlord tab, 11 the profile's Previous Landlord tab or the application, 5 show "No landlord yet."; every link returns 200 apart from the two KYC redirects. Screenshotted at 1440px.

### 2026-11-06 — Default "no profile picture" avatar embedded in the page (tenant + landlord + admin)

On the live site the Current Landlord card showed a broken image: `public/images/default-avatar.svg` returns **404 on assuredrent.com** (never uploaded). The default avatar is now embedded in the page as a `data:` URI by `App\Support\DefaultAvatar::url()` (same grey silhouette as the file), so it shows whether or not the file is on the server. Every place that used `asset('public/images/default-avatar.svg')` uses it now, for tenants, landlords and admin alike: tenant dashboard (Current Landlord), landlord dashboard (Current Tenant slider), `landlord/current-tenants`, the landlord and admin applicant cards, the landlord application header, `admin/tenant-applications`. The `.svg` file is no longer referenced.

Tested through the HTTP kernel on those 8 pages: all 200, each renders the embedded avatar and no `default-avatar.svg` link. Screenshotted the tenant dashboard for tenant 1151 (profile landlord, no photo): the grey avatar shows. Two CRLF files that `sed -i` turned into LF were converted back.

### 2026-11-06 — Tenant "Current Landlord" = landlord of a finalized application only

Supersedes the profile-landlord fallback in the Current Landlord entry above. The card on `tenant/dashboard` now shows only the landlord of the tenant's **finalized application**: status `Approved` **and** an agreement number (same rule as the landlord's Current Tenants), landlord account not deleted, latest agreement first. The previous landlord typed into the tenant's step 1 profile is no longer shown there (that branch is commented out in place; it is still on My Profile → Previous Landlord). An Approved application without an agreement number no longer counts. With none, the card stays and reads "No current landlord yet. Your landlord shows here once your application is finalized and the agreement number is issued."

Tested for all 23 approved tenants against a direct DB query: 9 show the right landlord, 14 show the empty message, none link to Previous Landlord, all 200 (e.g. 1151 "Subodh" from the profile → now the empty message; 1126, Approved with no agreement number → empty message).

### 2026-11-06 — Privacy / Terms / Cookie popups managed from admin → Legal Pages

New admin page **`admin/legal-pages`** (`Admin\LegalPageController`, sidebar item **Legal Pages** before Settings, permission group "Legal Pages"): one tab per page — **Privacy Policy**, **Terms & Conditions**, **Cookie Policy** — each with a **Heading** (link text in the homepage footer + popup title, max 120) and **Content** (max 60000), a live popup preview, and its own Save. Stored in `settings` as `LEGAL_<PAGE>_TITLE` / `_CONTENT` / `_UPDATED_AT` (date set only when heading or content actually changes). Validation errors go to a per-page error bag and reopen that tab.

Content is **plain text**, rendered escaped by `App\Support\LegalPages::render()`: blank line = new paragraph, `## ` = sub-heading, `- ` = bullet. No raw HTML is ever output. The homepage footer's three Legal Information links now loop over `LegalPages::all()` and open `#legalModal-{privacy|terms|cookie}` (Bootstrap 5, `modal-lg`, scrollable, "Last updated" under the title, Close button). Before this, the Cookie Policy link opened nothing and Privacy/Terms showed dummy text from `homepage.json` (those JSON keys are now unused). Until an admin saves a page it shows a "not published yet" default.

Tested through the HTTP kernel in a rolled-back transaction, 19/19: admin page + 3 tabs + sidebar link; homepage renders 3 modals and 3 links; saving the cookie page stores it, renames the link and popup title, renders paragraph/`<br>`/sub-heading/list, escapes `<script>` and `&`, shows "Last updated"; empty fields rejected in the right bag; unknown page 404; re-saving unchanged text keeps the date; tenant and landlord 403. `permissions:sync` (2 added); `php -l`; `view:cache`. **Not checked in a browser** (preview JS, modal opening, phone width).

| File | Change |
|---|---|
| [app/Support/LegalPages.php](app/Support/LegalPages.php) | New — defaults, getters, safe renderer |
| [app/Http/Controllers/Admin/LegalPageController.php](app/Http/Controllers/Admin/LegalPageController.php), [resources/views/admin/legal_pages/index.blade.php](resources/views/admin/legal_pages/index.blade.php) | New admin page |
| [routes/web.php](routes/web.php), [app/Support/AdminAccess.php](app/Support/AdminAccess.php), [layouts/partials/sidebar.blade.php](resources/views/layouts/partials/sidebar.blade.php) | Routes, permission group, sidebar link |
| [app/Http/Controllers/Frontend/HomeController.php](app/Http/Controllers/Frontend/HomeController.php), [resources/views/frontend/index.blade.php](resources/views/frontend/index.blade.php) | `$legalPages`; footer links + three popups + styles |

**Deploy:** no SQL. After upload open `admin/roles` once as Super Admin (permission sync).

### 2026-11-10 — Every email gets the blue header banner

`emails/layouts/base` now always draws the blue `#1f4b99` banner. Its text is the view's `banner` section, otherwise its `heading` (section or `$heading`), otherwise the subject / app name. The plain dark `<h1>` heading inside the card was removed, so the 25 layout emails that had no banner (admin notifications, KYC approved/rejected, tickets, ratings, contact form, application emails, OTP, etc.) now all get it with their existing heading as the title, and nothing shows twice. `$bannerColor` was dropped (nothing used it). The OTP email sets a short banner, "Your Login Code", instead of its long subject.

Standalone emails: `bank_verification/expired` and `landlord_expired` had a **red** header and red details border; both are now blue (the pink "Expired" note inside stays). The other standalone `bank_verification` emails were already blue. `complaints/new_submitted` is not used by any mailable and was left alone.

**Bug fixed on the way:** both "income verification expired" emails used `$expiresAt` (and `$landlordName`) that their mailables never passed, so they always threw and were never delivered (the expire command logs and continues). `IncomeVerificationExpiredMail` / `LandlordIncomeVerificationExpiredMail` now pass both.

Tested by rendering real mailables: OTP, KYC approved/rejected, ticket created, admin complaint, profile status, both expired emails — each has exactly one blue banner with the right title, no plain heading, no red header. Screenshotted OTP and landlord-expired. `php -l`; `view:cache`. Not sent through SMTP.

| File | Change |
|---|---|
| [resources/views/emails/layouts/base.blade.php](resources/views/emails/layouts/base.blade.php) | Banner always shown, with heading/subject fallback; plain heading removed |
| [resources/views/emails/auth/otp.blade.php](resources/views/emails/auth/otp.blade.php) | `banner` = "Your Login Code" |
| [resources/views/emails/bank_verification/expired.blade.php](resources/views/emails/bank_verification/expired.blade.php), [landlord_expired.blade.php](resources/views/emails/bank_verification/landlord_expired.blade.php) | Red header + border → blue |
| [app/Mail/IncomeVerificationExpiredMail.php](app/Mail/IncomeVerificationExpiredMail.php), [LandlordIncomeVerificationExpiredMail.php](app/Mail/LandlordIncomeVerificationExpiredMail.php) | Pass `expiresAt`, `landlordName` |

### 2026-11-10 — Deploy package assuredrent-10-11-26-v1

`assuredrent-10-11-26-v1/` (and its zip) holds the 23 code files changed or created after `assuredrent-06-11-26-v2` (built 06-11-26 17:22), found by modified time, plus `DEPLOY_NOTES.txt`. **No SQL:** no migration was added after `2026_11_06_000000` (shipped in 06-11-26 v1), and Legal Pages uses the existing `settings` table. After upload, open `admin/roles` once as the Super Admin to sync the 2 Legal Pages routes. `emails/complaints/new_submitted.blade.php` was left out: its timestamp changed but its content didn't. Checked: files byte-identical to the project, `php -l` clean, `view:cache` compiles, both `admin.legal-pages.*` routes registered.

### 2026-11-30 — `register/details`: profile picture must show one face

When a profile picture is chosen on `register/details`, the browser checks it for a face with **face-api.js** (`@vladmandic/face-api` 1.7.15, MIT, TinyFaceDetector). The library and its model are self-hosted in `public/vendor/face-api/` (`face-api.js` 1.3 MB + `model/tiny_face_detector_model*` 190 KB) and are loaded only when a file is picked, so the page itself doesn't get heavier.
- **No face** → alert "No face detected in this photo. Please upload a clear, front-facing photo of your face…", the file is cleared, the preview hidden and the message shown in red under the input.
- **More than one face** → same, with "More than one face was detected. Please upload a photo with only your own face."
- **One face** → green "Face detected. Photo looks good."
- **While checking**, a submit is blocked with "Please wait a moment, your profile picture is still being checked." (window capture listener, so the layout's "Processing..." doesn't start).
- **If the library can't load**, the photo is allowed (fail-open, `console.warn`), so registration is never blocked by a script failure.

**Browser-only check:** the server does not re-check, so someone who bypasses the page JS can still upload any image. The profile picture stays optional.

Tested on the real rendered view in headless Edge: a single-face photo (cropped from the reference image) → accepted in ~3.5 s (first load) with the green status; a poster image with no face and the site logo → rejected and cleared; the 4-person reference image → "more than one face"; submit during the check → blocked; after a pass → not blocked. All three library files return 200 over Apache. `php artisan view:cache`.

| File | Change |
|---|---|
| [public/vendor/face-api/](public/vendor/face-api/) | New — library, model, LICENSE |
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php) | `#faceCheckStatus`; face check on file change; submit guard; status styles |

**Deploy:** upload the whole `public/vendor/face-api/` folder with the view.

### 2026-11-30 — Face check on every profile picture upload (shared `public/js/face-check.js`)

The face check from the entry above moved into one shared script, **`public/js/face-check.js`** (`FaceCheck.attach({input, preview, status, libUrl, modelUrl, noFaceMessage?})`, cache-busted with `filemtime`). It is used on every page that uploads a profile picture:
- **`register/details`** — the inline code was replaced by `FaceCheck.attach(...)`, keeping its "(see "View reference photo format")" no-face text. The status styles moved into the script (injected once).
- **`/profile`** (`profile/edit`, all roles: tenant, landlord, admin/system users) — same check. Its old FileReader preview was replaced. A rejected photo puts the **current avatar** back in the preview, rather than hiding it. The hint now says the photo must show your face; the preview `alt` is now "Profile picture preview".

`auth/register.blade.php` also has a profile-picture input, but no route renders it (`/register` redirects to `register/email`), so it was left alone. No other page uploads a profile picture.

Tested in headless Edge on the rendered `register/details` and `/profile` for tenant 1137 (has an avatar) and landlord 1142 (none). On all three:
- **One face:** accepted.
- **Logo and 4-person image:** rejected, with the alert and the file cleared. The tenant's preview went back to the saved avatar; the others were hidden.
- **Submit during the check:** blocked.

`node --check`; `php artisan view:cache`.

**Deploy:** `public/js/face-check.js`, `public/vendor/face-api/` (whole folder), `auth/register-details.blade.php`, `profile/edit.blade.php`.

### 2026-11-30 — Face check messages in a modal instead of the browser alert

`public/js/face-check.js` no longer calls `alert()`. It shows its own modal: the theme's navy OK button, a red "!" icon for a rejected photo and a ⏳ icon for "still checking". It is built and styled inside the script, so `register/details` (guest layout, no SweetAlert) and `/profile` (`layouts.admin`) look the same.
- **Titles:** "Photo not accepted" (no face / more than one face / unreadable image) and "Checking your photo" (submit while the check runs). The message text is unchanged.
- **Accessibility:** `role="alertdialog"`, focus moves to OK, and Tab stays on it. Enter, Esc, OK or a backdrop click closes it; after a rejection, focus returns to the file input.
- **Placement:** appended to `<body>` at z-index 200000, above the guest card's `backdrop-filter`, Bootstrap modals and the notifications panel. The pop animation is off under `prefers-reduced-motion`.

Tested in headless Edge on `register/details` (1440px and 375px) and the tenant `/profile`:
- No native browser dialog appeared.
- The modal opened with the right title and text, focus on OK, fully on screen (395px wide at 1440, 322px at 375).
- Esc closed it and returned focus to the input. The "Checking your photo" modal closed on OK.
- Opacity measured 1 after the animation.

`node --check`. Only `public/js/face-check.js` changed.

### 2026-11-30 — Admin dashboard: "Landlord Profile Approval Pending" card

The **Admin – Landlord Dashboard** row on `admin/dashboard` now starts with a purple **Landlord Profile Approval Pending** card, before "Property Approval – Pending". It mirrors the tenant section's "Tenant Profile Approval Pending" card. The count is landlord profiles with `status = 'Pending'` whose user still exists — the same rule as the Pending tab of `admin/landlord-profiles`, which the card links to (`?tab=pending`). The number sits in the red `stat-pill-alert` chip while above 0 and is plain at 0.

Tested through the HTTP kernel as admin: the card is first in the row and reads 1 (= DB) in red. With the pending profile set to Approved inside a rolled-back transaction it reads 0, plain; after rollback the count is 1 again. The link returns 200 with the "Pending 1" tab active. `php -l`; `php artisan view:cache`. Not screenshotted.

| File | Change |
|---|---|
| [app/Http/Controllers/Admin/DashboardController.php](app/Http/Controllers/Admin/DashboardController.php) | `$pendingLandlordProfiles` |
| [resources/views/admin/dashboard.blade.php](resources/views/admin/dashboard.blade.php) | New first card in the Admin – Landlord Dashboard row |

### 2026-11-30 — Date of birth at registration, shown on every tenant / landlord profile

`register/details` has a required **Date of Birth** input (tenants and landlords), stored on a new `users.date_of_birth` (date, nullable, after `last_name`). The rules live on `User`, so registration and `/profile` can't drift:
- **Format and range:** `Y-m-d`, at least **18** (`User::MIN_AGE`, `before_or_equal` today − 18 years), not before 1900-01-01 (`User::dateOfBirthRules()` / `dateOfBirthMessages()`).
- **Messages:** "Please enter your date of birth." / "You must be at least 18 years old to register." / "Please enter a valid date of birth."
- **Browser side:** the input carries the same `min`/`max` and is `required`.

**`/profile`** shows Date of Birth between Email and Mobile, for tenants and landlords only (admins and system users don't get the field), with the same rules.
- **Locking:** it locks together with the name once the identity is locked (approved profile or approved KYC), **but only if a date is on file**. An older account that never entered one can still add it once, then it locks. Once locked, a posted value is ignored server-side.
- **Required:** for tenants and landlords whenever editable, so **existing users must add it the next time they save `/profile`**.

**Display** uses a shared cell, `partials/dob-cell`, backed by `User::dateOfBirthInfo($kyc, $landlordProfile)`.
- **Which date is shown:** the **KYC-verified** date ("From Verified ID": an approved Didit `id_date_of_birth`, or `landlord_profiles.date_of_birth`), otherwise the registration date ("As entered at registration"). Age is shown with it, or "Not provided" when there is neither.
- **When they differ:** a red line under the date reads "Entered at registration: … (differs from the ID)".
- **Where the cell is used:**
  - `partials/tenant-profile/personal-info`: the tenant's own profile, admin tenant-applications, and the landlord's and admin's application → Tenant Profile tab.
  - `partials/landlord-profile/personal-info`: `landlord/my-profile` and admin landlord-profiles. This replaced the partial's own KYC-only cell.
- **Also added:**
  - The `admin/users` details popup has a Date of Birth row (registration date + age).
  - `admin/kyc-reviews/{id}` has "Date of Birth (entered at registration)" under the ID's date, with a **Matches / Differs from the ID** badge.

Tested:
- **Registration** (real `storeDetails()`, rolled back): missing, 17 years old, `31-12-1990` and 1899 each rejected with the right message; exactly 18 and 1990-05-14 stored.
- **`/profile`** (16/16): an approved tenant with no DOB gets a required input; missing and under-18 rejected; a valid date saved, after which the field renders disabled and a posted change is ignored. An unlocked tenant can change it. Admin has no field and saves without it.
- **Display through the HTTP kernel:** the date shows on the tenant's own profile, admin tenant profile, admin application → Tenant Profile, landlord my-profile, admin landlord profile, admin users popup and KYC review. The landlord application → Tenant Profile tab was rendered via the controller, because the landlord KYC gate redirects.
- **Verified vs entered** (tenant 1137, ID 26 Dec 1986): no entry and a matching entry show "From Verified ID"; a different entry shows the red "differs" line.
- **Browser:** headless Edge at 1440 / 375px — the icon stays centred on the input and nothing overflows. Screenshotted.
- `php -l`; `php artisan view:cache`.

| File | Change |
|---|---|
| [database/migrations/2026_11_30_000002_add_date_of_birth_to_users_table.php](database/migrations/2026_11_30_000002_add_date_of_birth_to_users_table.php) | New — `users.date_of_birth` |
| [app/Models/User.php](app/Models/User.php) | Fillable + `date` cast; `MIN_AGE`, `dateOfBirthMax()`, `dateOfBirthRules()`, `dateOfBirthMessages()`, `dateOfBirthInfo()` |
| [app/Http/Controllers/Auth/RegisteredUserController.php](app/Http/Controllers/Auth/RegisteredUserController.php) | Rule + messages; saved on create |
| [app/Http/Controllers/ProfileController.php](app/Http/Controllers/ProfileController.php) | `showsDateOfBirth()`, `dateOfBirthEditable()`; validated and saved only while editable |
| [resources/views/auth/register-details.blade.php](resources/views/auth/register-details.blade.php), [profile/edit.blade.php](resources/views/profile/edit.blade.php) | The input |
| [resources/views/partials/dob-cell.blade.php](resources/views/partials/dob-cell.blade.php) | New — the shared value cell |
| [partials/tenant-profile/personal-info](resources/views/partials/tenant-profile/personal-info.blade.php), [partials/landlord-profile/personal-info](resources/views/partials/landlord-profile/personal-info.blade.php), [admin/users/index](resources/views/admin/users/index.blade.php), [admin/kyc_reviews/show](resources/views/admin/kyc_reviews/show.blade.php) | Date of Birth row |

**Deploy:** `ALTER TABLE users ADD COLUMN date_of_birth DATE NULL AFTER last_name;` before uploading the files.

### 2026-11-30 — Didit date of birth saved for every tenant KYC (and backfilled)

`tenant_kyc_verifications.id_date_of_birth` / `id_document_type` (added earlier the same day) were only filled by `KycNameMatcher::check()`, which runs when Didit **approves**. Declined verifications never got one, and no older row had one: 0 of 39 tenant rows. Didit's session API does return them; checked live, every tenant session had `date_of_birth` and `document_type` ("Identity Card").

- **`KycNameMatcher::storeIdMeta($kyc, $allowStoredFallback = true)`:** fetches the Didit session server-to-server, falls back to the saved webhook data, and fills only what is still empty. It never touches the name-check or status fields. A malformed date is ignored, because `extractIdMeta()` validates the calendar date.
- **Webhook (`Tenant\KycController::webhook`):** after any non-pending result, if the row still has no DOB, `storeIdMeta()` runs. It is wrapped in try/catch so it never fails the webhook. This covers declined verifications too; the approved path still gets the date through `check()`.
- **Landlords:** they go through the same code. The existing model hook still copies an approved landlord's DOB to `landlord_profiles`.
- **Backfill command `php artisan kyc:backfill-dob {--limit=25}` (new):**
  - It looks at finished rows that have a session and no DOB.
  - A row Didit has no DOB for isn't asked again for 30 days (`kyc-dob-tried:{id}` cache key).
  - It also runs **hourly from `BackgroundRunner`**, 10 rows per run, because live has no SSH. `BackgroundRunner::command()` gained an optional parameters array for this.
- **Local database backfill:** 34 of 35 finished rows now have a DOB — all 12 approved, all 5 pending review, and 17 of 18 rejected. The remaining row's Didit session returns "Not found" and its saved webhook data has no DOB. Pending rows are skipped until Didit finishes them.

Tested through the real `api/kyc/webhook` route with the Didit API faked, each case in a rolled-back transaction, 7/7:
- **Declined:** DOB and document type saved.
- **Approved:** DOB saved.
- **No DOB / malformed DOB from Didit:** nothing saved, webhook still 200.
- **API down:** falls back to the saved webhook data.
- **Landlord approved:** DOB copied to `landlord_profiles`.
- **Backfill:** fills every missing row.

`php -l` on all changed PHP.

| File | Change |
|---|---|
| [app/Services/KycNameMatcher.php](app/Services/KycNameMatcher.php) | New `storeIdMeta()` |
| [app/Http/Controllers/Tenant/KycController.php](app/Http/Controllers/Tenant/KycController.php) | Webhook calls it for every finished verification still missing a DOB |
| [app/Console/Commands/BackfillKycDateOfBirth.php](app/Console/Commands/BackfillKycDateOfBirth.php) | New — `kyc:backfill-dob` |
| [app/Support/BackgroundRunner.php](app/Support/BackgroundRunner.php) | Runs the backfill hourly; `command()` takes parameters |

**Deploy:** no SQL beyond `2026_11_30_000001` (the KYC DOB columns). After upload, open `/schedule-work` once (or let normal traffic trigger it) to run the first backfill batch.

### 2026-12-02 — `register/details`: date of birth uses the modern date picker, with a searchable year

The Date of Birth field on `register/details` now opens the dashboards' date picker (`modern-datepicker.js`) instead of the browser's own. It has a Month dropdown and a **type-to-search Year box** listing the current year back **90 years** (2026…1936). Years under 18 are shown greyed out, because registration is 18+. Typing "90" finds 1990; a full year is picked straight away; arrows, Enter and Escape work.

Two new opt-in attributes on a date input: `data-years-back="N"` and `data-year-search`. With `data-year-search`, month/year only move the calendar until a day is picked, so a date of birth is never saved with a day nobody chose. All other date fields behave as before. The `.mdp*` rules moved from `custom-style.css` to **`public/admin/css/modern-datepicker.css`** (loaded by `layouts.admin` and this page); the popup is 316px wide (was 296) so "September" fits.

An older year (before the list) can still be typed into the field; the server minimum is still 1900. `/profile`'s Date of Birth was not changed.

Tested in headless Edge on the rendered page with real mouse/keyboard events: 91 years with 18 greyed, search, no match, Enter/arrows/click/Escape, under-18 year refused, day pick, Clear + required, 375px with no overflow; an admin-layout date field still has its 21-year dropdown and sets the date. `node --check`; `view:cache`. Not tested on a real iPhone.

**Deploy:** upload `modern-datepicker.css`, `modern-datepicker.js`, `custom-style.css`, `layouts/admin.blade.php` and `auth/register-details.blade.php` together. No SQL.

### 2026-12-02 — `register/details`: names and date of birth in one aligned row

First Name, Middle Name, Last Name and Date of Birth are now four equal boxes in one row (`.identity-row`), each with a label above it. From 1100px down they are 2 x 2, and from 576px down one per row. The age note is shortened to "Minimum age: 18 years" so it fits on one line. Field names, rules and the date picker are unchanged.

Measured on the rendered view in headless Edge: 185x50 each on one line at 1440 and 1200px, 2 x 2 at 1024 and 768px, one per row at 500px, no page overflow. Screenshotted at 1440px (also with errors) and 375px (iframe). The form was not submitted.

### 2026-12-02 — `admin/landlord-profiles`: every tab newest first by the Date column

All four tabs were sorted by `updated_at`, which can differ from the Date shown. They now sort by `COALESCE(submitted_at, created_at) DESC`, then `id DESC` (`LandlordProfileApprovalController@index`), the same date the column shows. Checked by rendering all four tabs through the HTTP kernel as admin. No SQL.

### 2026-12-02 — `admin/landlord-profiles`: KYC Status column

A **KYC Status** column sits after Status on every tab. It shows the landlord's latest KYC: Verified, Pending Review, In Progress, Rejected, Expired or Not Started (same names as the profile page), with the date and time that KYC row was last updated (`updated_at`, landlord's time zone). `user.kycVerification` is eager-loaded. Empty row `colspan` 8 -> 9. No SQL.

Tested through the HTTP kernel as admin: all four tabs 200 with matching header/cell counts; In Progress, Pending Review, Rejected and Verified checked in a rolled-back transaction. Not screenshotted.

### 2026-12-02 — Landlord KYC Pending: Approved-tab corner count + admin dashboard card

`LandlordProfile::approvedWithoutKyc()` counts approved landlord profiles whose latest KYC isn't `approved` (including never started). Shown as a red badge on the top right corner of the Approved tab on `admin/landlord-profiles` (hidden at 0) and as a purple **Landlord KYC Pending** card on `admin/dashboard`, second in the landlord row (red number above 0), linking to that tab. No SQL.

Tested through the HTTP kernel with KYC statuses and the zero case in a rolled-back transaction. **Not changed:** "Tenant KYC Pending" counts every `pending_review` row, so landlords' rows are included in it.

### 2026-12-02 — `admin/landlord-profiles/{id}`: KYC Details tab

New read-only **KYC Details** tab after Documents (`partials/landlord-profile/kyc`): status, rejection reason, started / completed / last-updated times (landlord's time zone), document type, name on ID vs registered name with the name check, date of birth from the ID vs registration. A button opens the KYC review page when the role may open it; approving and rejecting stay there. With no KYC it says "not started". The admin tenant profile page has no such tab. No SQL.

Tested through the HTTP kernel as admin with no KYC and with every status in a rolled-back transaction.

**Follow-up (same day):** the page header shows a **KYC: {status}** badge beside the profile status, and the KYC Details tab is red (text, icon, border, with `sr-only` text) until the latest KYC is `approved`. Labels and badge colours come from the new `TenantKycVerification::statusBadge()`, also used by the list column and the tab.

### 2026-12-02 — KYC review page works for landlords; flash names the right role

`admin/kyc-reviews/{id}` already serves landlords (Role, Landlord ID, dates of birth, name check, approve / reject). Only the flash after approve / reject was wrong, always saying "Tenant"; it now says Landlord or Tenant. Tested approve and reject for both roles in rolled-back transactions with `Mail::fake()`. No SQL.

### 2026-12-03 — Date of birth only from Didit; deploy package assuredrent-03-12-26-v1

Supersedes the date of birth entries of 30-11-26 and 02-12-26. The Date of Birth input is removed from `register/details` and `/profile` (tenants, landlords), with its validation and saving. It no longer shows on Personal Info pages or the admin Users popup. Only Didit's date (`tenant_kyc_verifications.id_date_of_birth`) shows, in KYC details: `admin/kyc-reviews` (list and detail) and the landlord profile's KYC Details tab. `partials/dob-cell` deleted. The local `users.date_of_birth` column stays, unused, and is not in the live SQL. The date picker's year search stays in the code, unused.

**Package:** landlord approval + landlord KYC, found missing on assuredrent.com by a read-only admin check. 64 files + `DB/deploy_2026_12_03.sql`. It replaces the three 02-12-26 packages. Left out: the 15-11-26 banner/ad/homepage files (already live) and the date picker files.

Tested: real register and profile saves in a rolled-back transaction, 16 pages through the HTTP kernel, SQL run twice on a scratch database with the columns identical to local. Register page screenshotted at 1440px.

### 2026-12-03 — Landlord date of birth saved only when the KYC is approved

A landlord's date of birth is saved only after the KYC is approved (automatically or by admin), and only from the Didit API, not from saved webhook data. It goes to the KYC row and `landlord_profiles.date_of_birth`. A Didit failure never blocks the approval; the hourly `kyc:backfill-dob` tries again. Pending or rejected landlords get no saved date, so the review page shows "Not available" (Didit's raw data there still contains it). Tenants unchanged. Changed: `KycNameMatcher`, `TenantKycVerification`, `AdminKycReviewController`, `BackfillKycDateOfBirth`. Added to assuredrent-03-12-26-v1.

### 2026-12-04 — Income verification: Stripe webhook, duplicate requests, failure emails, logs, credentials

Fixes from a study of the whole income-verification flow (landlord request → Inverite → webhook/polling → Stripe payment → report).

- **Stripe webhooks were rejected with 419.** Laravel 11+ never uses `app/Http/Middleware/VerifyCsrfToken.php`, so its except list did nothing and every call to `stripe/webhook/background-check` failed CSRF. `bootstrap/app.php` now exempts `stripe/webhook/*` (the Stripe-Signature check stays). From now on Stripe webhooks are actually processed, for background checks too.
- **Income payments could update a background-check payment.** Stripe posts every event of the account to that one endpoint; income checkouts sent `bc_payment_id` = their own id, and the background-check webhook looked it up in `background_check_payments`. Now: income checkouts send `iv_payment_id` + `payment_type = income_verification` (idempotency key `iv-checkout-`), background checks send `payment_type = background_check`; the background-check webhook hands income events (type, `iv_payment_id`, or a `txn_no` starting `IVP-` for older sessions) to `IncomeVerificationPaymentController::handleStripeEvent()`. Both controllers trust a metadata id only when that payment's `txn_no` matches the one sent to Stripe (`byMetadata()`). An income payment is now marked paid even if the landlord never returns to the success page.
- **`income_verification_payments.invoiced_at` didn't exist** although the code writes it (the write threw, so a Stripe retry would resend the invoice). Added; succeeded payments backfilled from `paid_at`. `report_unlocked_at` was missing from `$fillable` and never saved: added + backfilled.
- **Duplicate requests:** `send()` only blocked a *verified* request, so an open one could be sent again (new Inverite request, second email). Now an open request (`email_sent`/`in_progress`, not expired) blocks it with "already sent on … valid until …", checked again under a row lock. An expired request allows a new one.
- **`in_progress` is now set.** The tenant's link (email, reminder, dashboard) is a signed route `income-verification/{id}/start` (`Frontend\IncomeVerificationLinkController`, no login needed) that marks the request `in_progress` and forwards to Inverite. A verified / failed / expired / cancelled request shows a short page (`frontend/income-verification-closed`, HTTP 410) instead. Emails sent before this keep the raw Inverite link and still work.
- **Failure emails:** `InveriteService::processFailed()` (webhook, polling and the local simulator) marks the request failed and emails the tenant and the landlord (`IncomeVerificationFailedMail`, `emails/bank_verification/failed`); a repeated webhook sends nothing. Polling now also handles a Failed/Error/Declined status and stamps `last_synced_at` / `sync_attempts`.
- **Logs:** the Inverite webhook no longer logs headers, the payload (bank data) or the expected signature; the create response logs keys only (it holds the Inverite username/password); the fetch response logs the status only.
- **Credentials encrypted:** `income_verifications.username` / `password` use `App\Casts\EncryptedOrPlain` (reads older plain values). Existing rows are encrypted by the migration and, on live (no SSH), hourly by `BackgroundRunner` via `IncomeVerificationCredentials::encryptExisting()` (no-op once done).
- **Small:** expire command uses `expires_at` (falls back to created + 7 days); removed the no-op `income_verification_status` write; the reminder email never rendered (`$landlordName` / `$applicationId` missing), so no reminder was ever sent -- fixed.

Tested: rolled-back suite through the HTTP kernel with `Mail::fake()`, 28/30 (the 2 misses are mails sent in `DB::afterCommit`, which never runs inside a rolled-back transaction; they passed in a separate committed run whose rows were deleted afterwards): duplicate blocked / allowed after expiry, signed link → 302 + `in_progress`, tampered 403, expired / failed 410; failed webhook → failed + 2 emails, repeat sends nothing, bad signature 401, no bank data or signature in the new log lines; polling Failed → failed; expire by `expires_at`; new credentials encrypted; signed Stripe `payment_intent.payment_failed` events to the background-check endpoint: income event updates the income payment and leaves the background-check payment with the same id alone, mismatched `txn_no` refused, matching still works. All 8 income-verification emails render. Tenant dashboard and admin pages 200; landlord pages rendered through their controllers (the routes redirect to landlord KYC for this landlord). `DB/deploy_2026_12_04.sql` run twice on a scratch copy, 0 errors. `php -l`, `view:cache`, `route:list`.

**Deploy:** run `DB/deploy_2026_12_04.sql` before uploading. After upload, Stripe webhooks start being processed for the first time -- check the endpoint and its signing secret in the Stripe dashboard.

### 2026-12-04 — `admin/tenant-applications`: KYC Status column + KYC Details tab (same as landlord profiles)

- **List:** a **KYC Status** column after Status on all three tabs: the tenant's latest KYC (Verified / Pending Review / In Progress / Rejected / Expired / Not Started, from `TenantKycVerification::statusBadge()`) with when that KYC row was last updated, in the tenant's time zone. `user.kycVerification` is eager-loaded; empty row `colspan` 8 → 9.
- **View page (`admin/tenant-applications/{profile}`):** a **KYC: {status}** badge beside the profile status, and a **KYC Details** tab after Credit Score, red until the KYC is approved. It reuses `partials/landlord-profile/kyc` (status, rejection reason, started / completed / updated, document type, name on ID vs registered name with the name check, date of birth from the ID, Open KYC Review button); the partial gained an optional `$roleLabel` (default `landlord`) for its "has not started KYC yet" line.
- Not added: the landlord list's KYC-pending corner count on the Approved tab.

Tested through the HTTP kernel as admin: all three tabs 200 with header and cell counts equal (9); every Approved-tab row's badge equals the DB; show page for an approved KYC (Verified, tab not red, details), no KYC (Not Started, red, "This tenant has not started KYC yet."), and pending_review / rejected (+ reason) / pending inside a rolled-back transaction; the landlord profile page still renders its tab. Screenshotted the list and the tab at 1440px. `php artisan view:cache`. No SQL.

### 2026-12-04 — Tenant can start their own income verification (new tab on `tenant/application/show`)

`tenant/application/show` has an **Income Verification** tab (`#income`, after Credit Score). The tenant clicks **Verify My Income** → an "Accept Terms & Conditions" popup (same `partials.required-documents-modal` as the landlord's request; Accept stays disabled until every point is ticked) → `POST tenant/income-verification` (`tenant.income-verification.store`, `Tenant\TenantIncomeVerificationController@store`, in the `auth, role:tenant` group, `throttle:6,1`). From there it is the landlord flow:

- **Consent:** new admin-managed context `tenant_income_verification` (`RequiredDocument::CONTEXT_TENANT_INCOME_VERIFICATION`), at **admin/acknowledgement-details → Tenant → Income Verification Consent**; two default points seeded only if empty. Re-checked server-side; the accepted wording is snapshotted onto the request (`IncomeVerification::requiredDocumentAcknowledgments()`).
- **Request:** `InveriteService::createVerificationFor($tenant, $reference)` (the landlord path `createVerification()` now delegates to it). Row: `requested_by = 'tenant'`, no application / landlord / property, reference `ASR-IV-ymd-His-{user id}`, `email_sent`, 7-day link. One open own request at a time (checked again under a row lock); after it is verified the button reads **Verify Again**. No payment.
- **Where the tenant sees it:** email (`IncomeVerificationMail` with `selfRequested`: "Complete Your Income Verification", tracked signed link), the dashboard "Income Verification Requested" card ("Your income verification · Requested by you"), the bell ("Finish your income verification", links to `#income`), and the tab itself: open request with **Verify My Income Now / Continue Verification**, verified / last-result line, and a table of **all** income-verification requests for the tenant (their own and landlords', with Open for those still open).
- **Afterwards:** webhook / polling / expiry / reminder work unchanged. Success, reminder, expired and failed emails use own wording for a self request (no landlord, no property); no landlord email is sent; admins get the usual completed email (that listener now reads admin/settings `ADMIN_EMAILS` before `.env`). `admin/income-verifications` shows **Tenant (self)** in the Landlord column.
- **Landlords see that it is verified -- status and date only.** `IncomeVerification::selfVerifiedAt($tenantIds)` (tenant_id => verified_at of their own completed verification). The landlord's Tenant Profile → Income Verification sub-tab (and the admin application page's copy) shows a **Verified by Tenant** row ("Income verified by the tenant" + date, with a note that the full report needs their own verification); the applicants card's Income Verification tile shows a **Verified by tenant** badge with the date in its tooltip (`applicants()` now selects `ta.tenant_id`). The income figures are **not** shown: they stay behind the landlord's own paid report, so the tenant's free verification can't be used to skip that payment. An unfinished own request shows nothing.
  Tested (rolled-back): nothing shown without a self verification; with one, the sub-tab row + date, the card badge on that tenant only, the admin pane row, and no income figure on any of the three pages; an unfinished one shows nothing. 6/6.
- **DB:** `income_verifications.requested_by` (varchar 20, default `landlord`); `application_id` / `landlord_id` made nullable (raw MODIFY). Migration `2026_12_04_000001`, SQL appended to `DB/deploy_2026_12_04.sql` (run twice on a scratch copy, 0 errors, no duplicate consent items).

Tested in a committed run with `Mail::fake()` (every row it created deleted afterwards), 29/29: tab + popup render; partial consent refused; full consent creates the row + 2 consent snapshots + one email (tracked link, own wording, own subject); second click blocked; tab shows the open request and the "You" row; dashboard card and bell item; tracked link → `in_progress`; verified → tenant success email (own wording), admin email, no landlord email, tab shows "Verify Again"; failed → tenant-only email; expired / reminder own wording; admin list / detail / consent sub-tab. In headless Edge with the page's own JS: tab opens, popup opens, Accept disabled until both points are ticked, then submits `acknowledged_document_ids` to the route. The landlord income-verification suite re-ran unchanged. `php -l`, `view:cache`, `route:list`.

### 2026-12-04 — Boxed tab style on every page (landlord and tenant too)

The admin tab style from 19-10-26 (each tab its own rounded box, selected tab 2px green `#1b8a4c`, others 1px grey `#ced4da`, no strip bottom line, equal heights; tab-scroller arrows boxed the same way) now applies to every `layouts.admin` page: the rules in `public/admin/css/custom-style.css` are scoped `.content-wrapper .nav-tabs` instead of `body.role-admin .content-wrapper .nav-tabs`. The admin pages' red "alert" tabs keep their own rules; the tenant application page's red `.tab-pending` active border was raised to `.content-wrapper .nav-tabs .nav-link.tab-pending.active` so the green border can't override it.

Tested in headless Edge by reading computed borders on every tab strip of: tenant profile (7 tabs), tenant properties list + property page, tenant applications, tenant application page (red pending tab: 2px `#c62828` when active), landlord dashboard (Applications Received), landlord properties, landlord application page (outer + 8-tab Tenant Profile strip, rendered through the controller inside a rolled-back transaction with `Mail::fake()`), and admin/settings (13 tabs) -- every strip: selected 2px green, others 1px grey, radius 8px, no bottom line. Screenshotted the tenant profile and landlord application strips.

**Testing hazard, recorded because it happened:** `Landlord\PropertyApplicationReviewController::show()` records the landlord's first view (`property_application_engagements`) and emails the tenant `ApplicationViewedMail` after commit. A render probe earlier the same day called it outside a transaction, which wrote engagement row 213 for application 61 and (MAIL_MAILER=smtp, no error logged) most likely sent that email to the tenant for real. The row was deleted afterwards (application 61 back to "not viewed"); the email can't be recalled. Always render that controller inside `DB::beginTransaction()` / `rollBack()` with `Mail::fake()`.
