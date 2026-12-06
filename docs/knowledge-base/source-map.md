# Source map

This map records the main repository evidence used for the draft. It is not an exhaustive code audit. Files prefixed `_rem_` or backup files were not treated as active product evidence unless an active file referenced their behavior.

## Product and marketing language

- [`resources/content/homepage.json`](../../resources/content/homepage.json) — homepage value propositions, service claims, statistics, pricing language, and footer/legal fallback content.
- [`database/seeders/ChatbotFaqSeeder.php`](../../database/seeders/ChatbotFaqSeeder.php) — existing keyword FAQ drafts covering general, tenant, landlord, verification, privacy, pricing, and support topics.
- [`resources/views/components/chatbot.blade.php`](../../resources/views/components/chatbot.blade.php) — existing homepage chat widget.
- [`app/Http/Controllers/ChatbotController.php`](../../app/Http/Controllers/ChatbotController.php) — current rule/FAQ chatbot behavior.

## Routes and roles

- [`routes/web.php`](../../routes/web.php) — landlord, tenant, admin, application, verification, payment, complaint, rating, form, and support routes.
- [`routes/api.php`](../../routes/api.php) — current chatbot endpoint.
- [`app/Http/Controllers/Auth/RegisteredUserController.php`](../../app/Http/Controllers/Auth/RegisteredUserController.php) — registration, public roles, OTP setup, and tenant/landlord redirects.
- [`app/Http/Controllers/Auth/OtpLoginController.php`](../../app/Http/Controllers/Auth/OtpLoginController.php) — OTP login, resend controls, account status, and redirects.

## Landlord workflows

- [`resources/views/layouts/partials/sidebar.blade.php`](../../resources/views/layouts/partials/sidebar.blade.php) — exact landlord and tenant navigation labels used in the how-to guides.
- [`resources/views/landlord/properties/`](../../resources/views/landlord/properties/) — property form labels, document/image rules, and create/edit/view buttons.
- [`resources/views/landlord/applications/applicants.blade.php`](../../resources/views/landlord/applications/applicants.blade.php) — applicant-card controls, built-in seven-step guide, contact release, screening, finalization, agreement, and inspection progress labels.
- [`resources/views/landlord/applications/show.blade.php`](../../resources/views/landlord/applications/show.blade.php) — application tabs and conditional actions.
- [`resources/views/landlord/background/index.blade.php`](../../resources/views/landlord/background/index.blade.php) — payment gate, legal-database inputs/tabs, and exact background-search labels.
- [`resources/views/landlord/financial_check/index.blade.php`](../../resources/views/landlord/financial_check/index.blade.php) — income report payment gate and report labels.
- [`app/Http/Controllers/Landlord/LandlordDashboardController.php`](../../app/Http/Controllers/Landlord/LandlordDashboardController.php) — landlord statistics, grouped applications, and current tenants.
- [`app/Http/Controllers/Landlord/PropertyController.php`](../../app/Http/Controllers/Landlord/PropertyController.php) — property management, images, agreements, and tax documents.
- [`app/Http/Controllers/Landlord/PropertyApplicationReviewController.php`](../../app/Http/Controllers/Landlord/PropertyApplicationReviewController.php) — applicant review, decisions, contact release, tenant finalization, agreement sending, signed-copy handling, and agreement IDs.
- [`app/Http/Controllers/Landlord/BackgroundCheckController.php`](../../app/Http/Controllers/Landlord/BackgroundCheckController.php) — CanLII search, acknowledgments, complaints, KYC documents, and admin-added documents.
- [`app/Http/Controllers/Landlord/BackgroundCheckPaymentController.php`](../../app/Http/Controllers/Landlord/BackgroundCheckPaymentController.php) — Stripe checkout, tax, and payment access for background search.
- [`app/Http/Controllers/Landlord/IncomeVerificationController.php`](../../app/Http/Controllers/Landlord/IncomeVerificationController.php) — Inverite request, email, status, expiry, and report workflow.
- [`app/Http/Controllers/Landlord/IncomeVerificationPaymentController.php`](../../app/Http/Controllers/Landlord/IncomeVerificationPaymentController.php) — income-verification payment and invoice behavior.

## Tenant workflows

- [`resources/views/tenant/application/`](../../resources/views/tenant/application/) — profile-wizard steps and button labels.
- [`resources/views/tenant/kyc/start.blade.php`](../../resources/views/tenant/kyc/start.blade.php) — KYC start, retry, pending, and rejected labels.
- [`resources/views/tenant/properties/`](../../resources/views/tenant/properties/) — property browsing, filters, details, Apply, and View Application labels.
- [`resources/views/tenant/property_applications/`](../../resources/views/tenant/property_applications/) — application form/status, move-in negotiation, agreement upload, and inspection-report labels.
- [`app/Http/Controllers/Tenant/TenantApplicationController.php`](../../app/Http/Controllers/Tenant/TenantApplicationController.php) — staged tenant-profile process and submission.
- [`app/Http/Controllers/Tenant/KycController.php`](../../app/Http/Controllers/Tenant/KycController.php) — KYC session and result lifecycle.
- [`app/Services/DiditKycService.php`](../../app/Services/DiditKycService.php) — Didit hosted KYC integration.
- [`app/Http/Controllers/Tenant/PropertyController.php`](../../app/Http/Controllers/Tenant/PropertyController.php) — approved/available property discovery and filters.
- [`app/Http/Controllers/Tenant/PropertyApplyController.php`](../../app/Http/Controllers/Tenant/PropertyApplyController.php) — property application, agreement upload, move-in, inspection, and document controls.
- [`app/Models/TenantApplication.php`](../../app/Models/TenantApplication.php) — application relationships/status behavior and inspection re-upload period.

## Validation and documents

- [`app/Http/Requests/TenantDocumentsRequest.php`](../../app/Http/Requests/TenantDocumentsRequest.php) — identity, pay-slip, and bank-statement file rules.
- [`app/Http/Requests/TenantCreditScoreRequest.php`](../../app/Http/Requests/TenantCreditScoreRequest.php) — tenant-entered credit score/provider and report upload.
- [`app/Http/Requests/TenantReferenceRequest.php`](../../app/Http/Requests/TenantReferenceRequest.php) — reference fields and attachment rules.
- [`app/Http/Controllers/Landlord/PropertyController.php`](../../app/Http/Controllers/Landlord/PropertyController.php) — property fields, images, agreement, and property-tax validation.

## External services and pricing

- [`app/Services/CanLiiClient.php`](../../app/Services/CanLiiClient.php) — CanLII API search implementation.
- [`app/Services/InveriteService.php`](../../app/Services/InveriteService.php) — Inverite integration and requested reporting period.
- [`app/Models/IncomeVerificationPayment.php`](../../app/Models/IncomeVerificationPayment.php) — configurable income-verification fee calculation.
- [`app/Models/BackgroundCheckPayment.php`](../../app/Models/BackgroundCheckPayment.php) — background payment record behavior.
- [`app/Http/Controllers/Admin/SettingsController.php`](../../app/Http/Controllers/Admin/SettingsController.php) — administrator-managed fee and application settings.
- [`config/stripe.php`](../../config/stripe.php) — payment configuration fallback; not treated as the live price source.

## Administrative review and support

- [`resources/views/tickets/index.blade.php`](../../resources/views/tickets/index.blade.php) — current support-ticket popup and exact user-facing labels.
- [`app/Http/Controllers/Admin/DashboardController.php`](../../app/Http/Controllers/Admin/DashboardController.php) — administrative overview.
- [`app/Http/Controllers/Admin/`](../../app/Http/Controllers/Admin/) — user, property, profile, KYC, screening, payment, complaint, content, form, FAQ, settings, and backup administration.
- [`app/Http/Controllers/TicketController.php`](../../app/Http/Controllers/TicketController.php) — user support ticket creation, admin replies, and ticket constraints.

## Evidence limitations

- A code path can exist without being enabled or correctly configured in the live environment.
- Database-managed settings, FAQ text, acknowledgments, legal pages, provider credentials, and current prices were not read from production.
- The presence of a form does not prove an operational service team performs an off-platform step.
- Marketing copy and seed data were treated as claims to verify, not as proof of capability.
- This was a product-content review, not a security audit, legal review, or end-to-end QA exercise.
