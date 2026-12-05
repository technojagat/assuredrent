# Tenant Registration, Admin Approval, Menu Blocking & KYC Study — Landlord Implementation Blueprint

> **Purpose**: Comprehensive technical study of how **AssuredRent** currently handles post-registration onboarding, admin profile moderation, sidebar/route blocking, and Didit KYC verification for **Tenants**, followed by a complete implementation blueprint to apply the same flow to **Landlords**.

---

## Part 1: Current Tenant Flow — Technical Study

### 1.1 End-to-End Lifecycle Overview

```mermaid
flowchart TD
    A["1. OTP Registration (/register/email -> verify -> details)"] --> B["User Created (role='tenant', status='active', tenant_id=ASR-TN-...)"]
    B --> C["Redirect to Wizard Step 1 (tenant.app.step1)"]
    C --> D["Steps 1–4 Completed (Address/Screening -> References -> Docs -> Credit Score)"]
    D --> E["tenant_profiles.status = 'Pending' (Emails sent to Tenant, Admin & Previous Landlord)"]
    E --> F["Tenant Lands on My Profile (tenant.app.show) — Other Sidebar Menus Locked"]
    F --> G{"Admin Reviews Profile (/admin/tenant-applications)"}
    G -- "Rejected (with reason)" --> H["tenant_profiles.status = 'Rejected' -> Tenant Edits & Resubmits Wizard"]
    H --> E
    G -- "Approved" --> I["tenant_profiles.status = 'Approved' -> Sidebar Menus Unlock + Identity Fields Locked"]
    I --> J["Tenant Opens Dashboard & Browses Properties (tenant.approved middleware passes)"]
    J --> K{"Tenant Clicks Apply / Agreements / Ratings (tenant.kyc middleware)"}
    K -- "KYC Not Approved" --> L["Redirect to /tenant/kyc/start -> Accept KYC T&C Modal -> Didit Session"]
    L --> M{"Didit Webhook (/api/kyc/webhook) + KycNameMatcher::autoDecide()"}
    M -- "Didit Declined OR Name Mismatch" --> N["status = 'rejected' -> Tenant Can Retry KYC"]
    M -- "Didit Approved + No ID Name Returned" --> O["status = 'pending_review' -> Admin Reviews (/admin/kyc-reviews)"]
    M -- "Didit Approved + Exact First & Last Name Match" --> P["status = 'approved' (Auto-Approved)"]
    O -- "Admin Approves" --> P
    O -- "Admin Rejects" --> N
    P --> Q["Full Tenant Access Unlocked (Apply to Properties, Sign Agreements, Ratings, Complaints)"]
```

---

### 1.2 Step-by-Step Breakdown of Existing Files

#### Step 1: Registration & Login Redirection
- **Registration Controller**: `app/Http/Controllers/Auth/RegisteredUserController.php`
  - **Step 1 (`showEmailForm` / `sendOtp`)**: Collects `email`, `usermobile`, `role` (`landlord` or `tenant`), and `terms` acceptance; sends a 6-digit OTP valid for 10 minutes.
  - **Step 2 (`showOtpForm` / `verifyOtp`)**: Verifies the 6-digit OTP and sets `session(['email_verified' => true])`.
  - **Step 3 (`showDetailsForm` / `storeDetails`)**: Collects `first_name`, `middle_name`, `last_name`, permanent address fields, optional `profile_picture`, `terms`, and `captcha`.
  - Creates the `users` record (`is_verified = true`, auto-generated `tenant_id` or `landlord_id` via `User::booted()`).
  - **Post-Registration Redirect** (`storeDetails`, lines 264–268):
    - `landlord` → `redirect()->route('landlord.dashboard')` *(currently immediate access, no approval gate)*.
    - `tenant` → `redirect()->route('tenant.app.step1')` *(sent into onboarding wizard)*.
- **OTP Login Redirection**: `app/Http/Controllers/Auth/OtpLoginController.php` (`verifyOtp`, lines 125–138)
  - Checks `optional($user->tenantProfile)->status`:
    - `'Approved'` → `tenant.dashboard`
    - `'Pending'` or `'Rejected'` → `tenant.app.show` (with flash info/rejection note)
    - `null` / `'Incomplete'` → `tenant.app.step1`

---

#### Step 2: Tenant Onboarding Wizard & Submission for Admin Approval
- **Controller**: `app/Http/Controllers/Tenant/TenantApplicationController.php`
- **Service**: `app/Services/TenantOnboarding.php`
- **Model**: `app/Models/TenantProfile.php`
  - Status constants: `Incomplete`, `Pending`, `Approved`, `Rejected`.
- **4 Wizard Steps** (under `['auth', 'role:tenant', 'prevent.back.history']` — accessible **before** admin approval):
  1. `step1` / `storeStep1`: Permanent & current address, rental status / previous landlord info, screening questionnaire, vehicles (`tenant_vehicles`).
  2. `step2` / `storeStep2`: Up to 2 references (`tenant_references`).
  3. `step3` / `storeStep3`: Basic documents (`ID_PROOF` slots 1–2, `PAY_SLIP` slots 1–3, `BANK_STATEMENT` slots 1–3 in `tenant_documents`).
  4. `step4` / `storeStep4`: Credit score, provider, and `CREDIT_REPORT` upload.
- **Submission Trigger** (`storeStep4`, lines 409–453):
  - Flips `tenant_profiles.status = 'Pending'`, sets `submitted_at = now()` and `submission_timezone`.
  - Emails confirmation to Tenant (`TenantProfileSubmittedMail`), alert to Admins (`AdminTenantApplicationSubmittedMail`), and reference request to Previous Landlord (`LandlordTenantFeedbackRequestMail`).
  - Redirects to `tenant.app.show` (`My Profile`) with a SweetAlert2 confirmation modal (`session('profile_submitted')`).

---

#### Step 3: How Menus & Pages Stay Blocked Until Admin Approves Registration

AssuredRent enforces a **two-layer gating mechanism** (UI Locking + Backend Middleware):

##### Layer A: Frontend Sidebar & UI Locking
1. **Sidebar Menu Locking** (`resources/views/layouts/partials/sidebar.blade.php`, lines 430–485):
   ```php
   $profile  = auth()->user()->tenantProfile;
   $status   = $profile->status ?? 'Draft';
   $approved = $status === 'Approved';
   ```
   - **Unlocked Menu**:
     - `My Profile` (`route('tenant.app.show')`) — always clickable so the tenant can view status, read rejection notes, and edit steps 1–4 while unapproved.
   - **Blocked Menus (when `!$approved`)**:
     - `Dashboard` (`tenant.dashboard`)
     - `View Properties` (`tenant.properties.index`)
     - `My Applications` (`tenant.property_applications.index`)
     - `Support Tickets` (`tickets.index`)
   - **Visual & Interaction Technique**:
     - `href="{{ $approved ? route('...') : '#' }}"`
     - Adds `.nav-disabled` class (`public/admin/css/custom-style.css`, lines 125–128):
       ```css
       .nav-sidebar .nav-link.nav-disabled {
         color: #94a3b8 !important;
         pointer-events: none;
         cursor: not-allowed;
       }
       .nav-sidebar .nav-link.nav-disabled .nav-icon {
         color: #cbd5e1 !important;
       }
       ```
     - Adds `onclick="return false;"` when `!$approved`.
     - Swaps each item's normal icon with `<i class="nav-icon fas fa-lock"></i>`.

2. **My Profile Header & Edit Locking** (`resources/views/tenant/application/show.blade.php`):
   - Displays `Status: Pending / Approved / Rejected` badge.
   - Displays `KYC: After Profile Approval` (`fa-lock`) badge with no action button until `$status === 'Approved'`.
   - Once `$status === 'Approved'`, hides the `Edit` buttons on Personal Info, Previous Landlord, Screening, References, Documents, and Credit Score tabs (`@if($status !== "Approved")`), and unlocks the `Verify Now` KYC button.
   - If `$status === 'Rejected'`, renders `$profile->admin_note` inside a red `.alert-danger` banner at the top of the card.

3. **Navbar Verification Indicator** (`resources/views/layouts/partials/navbar.blade.php`, lines 289–325):
   - For tenants (when an avatar image is set):
     - Before profile approval: no badge icon shown.
     - After profile approval (`Approved`), if `!Auth::user()->hasApprovedKyc()`: shows a clickable yellow warning icon (`fa-exclamation-triangle`) linking to `route('tenant.kyc.start')`.
     - After both profile + KYC approval: shows a green checkmark (`fa-check-circle`).

4. **Account Identity Field Locking** (`app/Http/Controllers/ProfileController.php`, lines 22–40 & 77–86):
   - Once `tenantProfile->status === 'Approved'` OR `kycVerification->isApproved()`, `first_name`, `middle_name`, `last_name`, and `email` are locked on `/profile` both in the UI and server-side validation so a user cannot alter their vetted identity.

##### Layer B: Backend Middleware Route Gating
Registered in `bootstrap/app.php` (lines 20–31) and applied in `routes/web.php`:

| Middleware Alias | Class | Check Performed | Failure Redirect | Routes Protected |
|---|---|---|---|---|
| `role:tenant` | `App\Http\Middleware\RoleMiddleware` | `$user->role === 'tenant'` | `403` / login | Wizard (`step1`–`step4`), `tenant.app.show`, `tenant.kyc.*` |
| `tenant.onboarded` | `App\Http\Middleware\EnsureTenantOnboardingComplete` | `$profile && $profile->status !== 'Incomplete'` | `tenant.app.step1` + error flash | Registered in `bootstrap/app.php` (superseded in `web.php` by `tenant.approved`) |
| `tenant.approved` | `App\Http\Middleware\EnsureTenantProfileApproved` | `$profile && $profile->status === 'Approved'` | `tenant.app.show` + SweetAlert error (`Your profile is not approved yet...`) | `tenant.dashboard`, `tenant.properties.index`, `tenant.properties.show`, `tenant.properties.clicked`, `tenant.agreement.consent` |
| `tenant.kyc` | `App\Http\Middleware\EnsureTenantKycCompleted` | `$user->hasApprovedKyc()` (`kycVerification->status === 'approved'`) | Stores `url.intended`, redirects to `tenant.kyc.start` + warning flash | `tenant.properties.apply.*`, `tenant.property_applications.index`, `tenant.applications.*`, ratings, complaints |

> **Important Security Finding**:
> In `routes/web.php` (line 682), `/tickets` (`tickets.*`) is shared across roles and only uses `['auth', 'prevent.back.history']`. Even though **Support Tickets** shows a lock icon in the Tenant sidebar before approval, typing `/tickets` directly in the browser currently bypasses the sidebar lock because `TicketController` has no approval guard. We should close this gap for both Tenants and Landlords.

---

#### Step 4: Admin Profile Moderation
- **Controller**: `app/Http/Controllers/Admin/TenantProfileApprovalController.php`
- **Routes**: `/admin/tenant-applications` (`index`, `show`, `approve`, `reject`) under `['auth', 'admin.panel', 'prevent.back.history']`.
- **Behavior**:
  - Lists profiles in 3 status tabs: `Pending`, `Approved`, `Incomplete`.
  - **Approve (`POST /{profile}/approve`)**: Sets `tenant_profiles.status = 'Approved'`, `admin_note = null`, sends `TenantProfileStatusUpdatedMail`.
  - **Reject (`POST /{profile}/reject`)**: Validates `reason` (`required|string|min:3`), sets `status = 'Rejected'`, `admin_note = reason`, sends `TenantProfileStatusUpdatedMail`.
  - **In-App Notification**: `NotificationFeed::tenant()` automatically surfaces `prof:{id}:approved` or `prof:{id}:rejected` in the tenant's navbar bell and notification chatbox.

---

#### Step 5: Didit KYC Verification Process (Post-Approval)
- **Controllers & Services**:
  - `app/Http/Controllers/Tenant/KycController.php`
  - `app/Services/DiditKycService.php`
  - `app/Services/KycNameMatcher.php`
  - `app/Http/Controllers/Admin/AdminKycReviewController.php`
- **Database Table**: `tenant_kyc_verifications` (`App\Models\TenantKycVerification`)
  - Statuses: `pending`, `pending_review`, `approved`, `rejected`, `expired`.
  - Tracks `session_id`, `workflow_id`, `verification_data` (JSON), `webhook_data` (JSON log), `id_first_name`, `id_last_name`, `id_full_name`, `name_match_status` (`match`, `partial`, `mismatch`, `unavailable`), `name_match_reason`, `rejection_reason`, `started_at`, `completed_at`, `expires_at`.
- **Detailed KYC Flow**:
  1. **Terms & Conditions Acknowledgement Gate**:
     - `KycController::start()` checks `tenant_profiles.kyc_acknowledgment_id`.
     - If `null` and active `RequiredDocument` rows exist for context `tenant_kyc_verification`, clicking **Start Verification** / **Try Again** opens `#kycAckModal` (`partials.required-documents-modal`).
     - `KycController::initialize()` validates all active items server-side via `RequiredDocument::ensureAcknowledged()` and snapshots them via `RequiredDocument::persistAcknowledgments()`.
     - Once any KYC attempt reaches completion (`completed_at` set), `TenantKycVerification::booted()` stamps `kyc_acknowledgment_id` on `tenant_profiles` so the modal is not asked again.
  2. **Didit Session Creation**:
     - `DiditKycService::createSession()` calls `POST https://verification.didit.me/v3/session/` with `workflow_id`, `callback` (`route('tenant.kyc.callback')`), and `vendor_data` (`{"user_id": ..., "email": ...}`).
     - Saves a `pending` row in `tenant_kyc_verifications` and redirects the user externally to Didit's verification URL.
  3. **Webhook & Automated Name Verification (`POST /api/kyc/webhook`)**:
     - `DiditKycService::verifyWebhook()` checks `X-Timestamp` (5-minute replay window) + HMAC-SHA256 (`X-Signature` or canonical `X-Signature-V2`).
     - If Didit declines → `status = 'rejected'`, `completed_at = now()`.
     - If Didit approves → `status = 'pending_review'`, `completed_at = now()`, then runs:
       - `KycNameMatcher::check($verification)`: Queries Didit's server-to-server `/session/{id}/decision/` endpoint (never trusting unsigned payload fields) to extract the government ID's `first_name`, `middle_name`, `last_name`, and `full_name`.
       - `KycNameMatcher::autoDecide($verification)`:
         - **Exact first + last name match** (case/accent/punctuation-insensitive, allowing middle name in ID first name) → **Auto-approves** (`status = 'approved'`) and emails `KycAdminApprovedMail`.
         - **Any name difference** → **Auto-rejects** (`status = 'rejected'`) with a clear comparison message and emails `KycAdminRejectedMail`.
         - **ID name unavailable / API unreachable** → Leaves in `pending_review` so Admin sees `"KYC ready for review"` in `NotificationFeed::admin()` and `/admin/kyc-reviews`.
  4. **Manual Admin Fallback Review (`/admin/kyc-reviews`)**:
     - `AdminKycReviewController` allows admins to inspect session details, re-run `recheckName`, **Approve** (requiring `name_mismatch_ack` confirmation if name match was `partial`/`mismatch`), or **Reject** with a reason.

---

## Part 2: Landlord Implementation Blueprint

Below is the structured plan to bring **Admin Registration Approval + Menu Blocking + Didit KYC Verification** to **Landlords**, reusing existing AssuredRent services, styles, and conventions.

### 2.1 Confirmed Landlord Flow & Requirements

#### Confirmed Business Rules
1. **Mandatory Landlord Documents (Separated by Stage)**:
   - **During Landlord Onboarding (Before Admin Registration Approval)**: Landlord uploads **Government ID Proof** only (ID Type selector: `PASSPORT`, `NATIONAL ID`, `DRIVING LICENCE`, `OTHERS ID` + PDF max 2MB or JPG/PNG max 1MB, matching the Tenant `ID_PROOF` tile UI) so Admin can review and approve the Landlord registration. *(No Property Tax Bill is asked during onboarding.)*
   - **During `Create Property` Only (Per Specific Property)**: **Property Tax Bill** (`property_tax_file`, PDF max 5MB in `landlord/properties/_form.blade.php` & `Landlord\PropertyController@store`) is uploaded **only at `Create Property` time** for each specific property and remains mandatory there alongside `agreement_file`.
2. **Strict Gate on `Create Property` Until KYC Approval**:
   - **Stage 1 — Registration Pending / Incomplete / Rejected (`landlord_profiles.status !== 'Approved'`)**: All Landlord sidebar menus (`Dashboard`, `Applications`, `Current Tenants`, `Properties`, `Support Tickets`, `Billing & Payments`, `Helpful`) stay locked (`.nav-disabled` + `fas fa-lock`) except **My Profile**.
   - **Stage 2 — Admin Approved, KYC Not Yet Verified (`status === 'Approved'` & `!hasApprovedKyc()`)**: Basic menus (`Dashboard`, `My Profile`, `Support Tickets`, `Helpful`) unlock, **but `Create Property` (`landlord.properties.create` / `store`) stays strictly blocked** until Didit KYC verification is `approved`. Clicking `Create Property` (or visiting its URL) redirects to `/landlord/kyc/start` via `EnsureLandlordKycCompleted` (`landlord.kyc`).
   - **Stage 3 — Both Admin Approved & KYC Verified (`status === 'Approved'` & `hasApprovedKyc()`)**: `Create Property` and all Landlord modules unlock completely.

```mermaid
flowchart TD
    L1["1. Landlord OTP Registration (/register/email -> verify -> details)"] --> L2["User Created (role='landlord', landlord_id=ASR-LL-...) + LandlordProfile (status='Incomplete')"]
    L2 --> L3["2. Landlord Onboarding Step (/landlord/onboarding/documents): Upload Government ID Proof"]
    L3 --> L4["landlord_profiles.status = 'Pending' -> Redirect to My Profile (landlord.profile.show)"]
    L4 --> L5["All Other Sidebar Menus Locked (fas fa-lock + .nav-disabled)"]
    L5 --> L6{"Admin Reviews Landlord Profile & Govt ID (/admin/landlord-profiles)"}
    L6 -- "Rejected (with admin_note)" --> L7["status = 'Rejected' -> Landlord Re-uploads Govt ID & Resubmits"]
    L7 --> L6
    L6 -- "Approved" --> L8["status = 'Approved' -> Dashboard/Tickets Unlock + Identity Fields Locked"]
    L8 --> L9{"Landlord Clicks Create Property / Applications (landlord.kyc gate)"}
    L9 -- "KYC Not Verified" --> L10["Blocked! Redirect to /landlord/kyc/start -> Accept KYC T&C -> Didit Session"]
    L10 --> L11["Didit Webhook + KycNameMatcher::autoDecide() (Extracts Name + Date of Birth)"]
    L11 -- "KYC Approved" --> L12["Create Property Unlocked (Uploads Agreement PDF + Property Tax Bill PDF per Property)"]
```

---

### 2.2 Database & Model Plan

#### 1. Create `landlord_profiles` & `landlord_documents` Tables (Mirrors `tenant_profiles` & `tenant_documents`)
Creating dedicated tables keeps `users` clean and mirrors the Tenant architecture 1-to-1:
- **Migration 1**: `database/migrations/YYYY_MM_DD_000000_create_landlord_profiles_table.php`
  - `id` (bigint PK)
  - `user_id` (foreignId → `users.id`, unique, cascade on delete)
  - `status` (`string`, default `'Incomplete'`: `'Incomplete'`, `'Pending'`, `'Approved'`, `'Rejected'`)
  - `date_of_birth` (`date`, nullable — populated automatically from Didit KYC upon approval, see Section 2.6)
  - `admin_note` (`text`, nullable — rejection reason shown to landlord)
  - `kyc_acknowledgment_id` (`unsignedBigInteger`, nullable — stamped once KYC completes)
  - `submitted_at` (`timestamp`, nullable)
  - `submission_timezone` (`string`, nullable)
  - `approved_at` (`timestamp`, nullable)
  - `approved_by` (`unsignedBigInteger`, nullable)
  - `timestamps()`
- **Migration 2**: `database/migrations/YYYY_MM_DD_000001_create_landlord_documents_table.php`
  - `id` (bigint PK)
  - `user_id` (foreignId → `users.id`, cascade on delete)
  - `category` (`string` — `'ID_PROOF'`)
  - `slot` (`unsignedTinyInteger`, nullable — e.g. `1`, `2` for Government ID proofs)
  - `doc_name` (`string`, nullable — stores selected ID type: `PASSPORT`, `NATIONAL ID`, `DRIVING LICENCE`, `OTHERS ID`)
  - `file_path` (`string` — stored under `upload/landlords/{user_id}/ID_PROOF/...`)
  - `uploaded_at` (`timestamp`, nullable)
  - `timestamps()`
  - *(Note: Or we can even reuse `tenant_documents` if preferred, though a dedicated `landlord_documents` table keeps Landlord and Tenant uploads cleanly separated just like `landlord_ratings` vs `tenant_ratings`.)*
- **Backfill Existing Landlords in Migration**:
  - Insert `status = 'Approved'` rows into `landlord_profiles` for all existing `users` where `role = 'landlord'` so current live landlords are not unexpectedly locked out upon deployment.
- **Models**: `app/Models/LandlordProfile.php` & `app/Models/LandlordDocument.php`
  - `LandlordProfile` constants: `STATUS_INCOMPLETE`, `STATUS_PENDING`, `STATUS_APPROVED`, `STATUS_REJECTED`.
  - Relations: `user()`, `requiredDocumentAcknowledgments()` (`morphMany`), and `User::landlordDocuments()`.

#### 2. Reuse KYC Table & Services (`tenant_kyc_verifications`) + Capture DOB
`tenant_kyc_verifications` already keys on `user_id` (referencing `users.id`), and `DiditKycService` + `KycNameMatcher` + `/api/kyc/webhook` already work off `User` (`first_name`, `middle_name`, `last_name`, `email`)!
- **Add DOB & Document Metadata Columns to `tenant_kyc_verifications`**:
  - `id_date_of_birth` (`date`, nullable)
  - `id_document_type` (`string`, nullable)
- **`app/Models/User.php`**:
  - Add `landlordProfile()` (`hasOne(LandlordProfile::class)`) and `landlordDocuments()` (`hasMany(LandlordDocument::class)`).
  - Update `hasApprovedKyc()`:
    ```php
    public function hasApprovedKyc(): bool
    {
        if (!in_array($this->role, ['tenant', 'landlord'], true)) {
            return true;
        }
        $kyc = $this->kycVerification;
        return $kyc && $kyc->isApproved();
    }
    ```
- **`app/Models/TenantKycVerification.php`**:
  - Update the `booted()` `saved` hook so if `$verification->user->role === 'landlord'`, it stamps `landlord_profiles.kyc_acknowledgment_id` from context `RequiredDocument::CONTEXT_LANDLORD_KYC_VERIFICATION` (just like it stamps `tenant_profiles.kyc_acknowledgment_id` for tenants).
- **`app/Models/RequiredDocument.php`**:
  - Add `public const CONTEXT_LANDLORD_KYC_VERIFICATION = 'landlord_kyc_verification';` (and expose it in `Admin\RequiredDocumentController` so Admin can manage Landlord KYC T&C items).

---

### 2.3 Middleware & Route Plan

#### 1. New Middlewares (`app/Http/Middleware/`)
1. **`EnsureLandlordProfileApproved.php` (alias: `landlord.approved`)**:
   - Checks `$user->role === 'landlord'`.
   - If `!$profile || $profile->status === 'Incomplete'`, redirects to `route('landlord.onboarding.documents')` (`"Please upload your required documents to submit your landlord profile."`).
   - If `$profile->status !== 'Approved'`, redirects to `route('landlord.profile.show')` with `->with('error', 'Your landlord registration is awaiting admin approval. Menus will unlock once approved.')`.
2. **`EnsureLandlordKycCompleted.php` (alias: `landlord.kyc`)**:
   - Checks `$user->role === 'landlord'`.
   - Verifies `$user->hasApprovedKyc()`.
   - Otherwise stores `session()->put('url.intended', $request->fullUrl())` and redirects to `route('landlord.kyc.start')` with `->with('warning', 'Please complete mandatory identity verification (KYC) before creating or managing properties.')`.
3. **Update Shared Ticket Route / `EnsureAccountApprovedForTickets` (Security Fix)**:
   - Update `TicketController` (or add middleware on `tickets.*` in `routes/web.php`) so both unapproved Tenants (`tenantProfile->status !== 'Approved'`) and unapproved Landlords (`landlordProfile->status !== 'Approved'`) are redirected back to their profile status page if they hit `/tickets` directly.

#### 2. Registration & Login Redirect Updates
- **`RegisteredUserController::storeDetails()`**:
  - When `$user->role === 'landlord'`:
    - Create `LandlordProfile::create(['user_id' => $user->id, 'status' => 'Incomplete'])`.
    - Redirect to `route('landlord.onboarding.documents')` (`"Welcome! Please upload your Government ID Proof to submit your account for approval."`) instead of `landlord.dashboard`.
- **`OtpLoginController::verifyOtp()`**:
  - When `$user->role === 'landlord'`:
    - `$status = optional($user->landlordProfile)->status;`
    - `'Approved'` → `redirect()->route('landlord.dashboard')`
    - `'Pending'` or `'Rejected'` → `redirect()->route('landlord.profile.show')` with status/rejection message.
    - `null` or `'Incomplete'` → `redirect()->route('landlord.onboarding.documents')`.
- **`RedirectIfAuthenticatedByRole`**:
  - Route authenticated landlords based on approval state (or let `landlord.approved` redirect cleanly to `landlord.onboarding.documents` / `landlord.profile.show`).

#### 3. Route Grouping in `routes/web.php`
1. **Pre-Approval Landlord Routes** (`['auth', 'role:landlord', 'prevent.back.history']`):
   - `GET /landlord/onboarding/documents` & `POST /landlord/onboarding/documents` → `Landlord\LandlordOnboardingController@documents` / `storeDocuments` (`landlord.onboarding.documents`, `landlord.onboarding.documents.store`) — uploads **Government ID Proof** only, sets `status = 'Pending'`, notifies Admin & Landlord, redirects to `landlord.profile.show`.
   - `GET /landlord/my-profile` → `Landlord\LandlordOnboardingController@show` (`landlord.profile.show`)
   - `landlord/kyc/*` (`start`, `initialize`, `pending`, `pending-review`, `reset`, `rejected`, `status`) → handled by `Landlord\KycController` reusing the Didit service; `/kyc/callback` redirects based on `Auth::user()->role`.
2. **Approved Landlord Routes** (`['auth', 'role:landlord', 'landlord.approved', 'prevent.back.history']`):
   - `landlord.dashboard`
   - `landlord.properties.index`, `landlord.properties.show` (viewing existing properties)
   - `landlord.payments.*`, `landlord.financial.payments.*`
   - `landlord.sample-forms.*`, `landlord.ratings.index`
3. **KYC-Verified Landlord Routes** (`['auth', 'role:landlord', 'landlord.approved', 'landlord.kyc', 'prevent.back.history']`):
   - **Strictly Gated Property Creation & Editing**: `landlord.properties.create`, `landlord.properties.store`, `landlord.properties.edit`, `landlord.properties.update`, `landlord.properties.destroy`, `landlord.properties.images.*` *(Property Tax Bill `property_tax_file` + `agreement_file` are uploaded only here per specific property and remain mandatory in `PropertyController@store`)*
   - `landlord.applications.*`, `landlord.properties.applicants`, `landlord.properties.applications.index`, `landlord.agreement-sends.*`
   - `landlord.current-tenants.*`, `landlord.tenants.*`
   - `landlord.background.*`, `landlord.financial.*`, `landlord.income-verification.*`

---

### 2.4 Sidebar, Navbar & View Changes

#### 1. Landlord Sidebar Locking (`resources/views/layouts/partials/sidebar.blade.php`)
Mirror the Tenant Sidebar pattern using both `$approved` and `$kycApproved`:
```php
@elseif(auth()->user()->role === 'landlord')
    @php
        $llProfile   = auth()->user()->landlordProfile;
        $llStatus    = $llProfile->status ?? 'Incomplete';
        $approved    = $llStatus === 'Approved';
        $kycApproved = auth()->user()->hasApprovedKyc();
    @endphp
```
- **Add `My Profile` link** (`landlord.profile.show`) — **Always enabled**, showing registration status (`Incomplete` / `Pending` / `Approved` / `Rejected`), uploaded **Government ID Proof** (with `Edit` button while `status !== 'Approved'`), and KYC status (`KYC: After Profile Approval` → `Verify Now` / `Verified`), plus **Date of Birth** once KYC is verified.
- **Lock all other Landlord menus when `!$approved`**:
  - `Dashboard` → `.nav-disabled` + `fas fa-lock` + `href="#"` + `onclick="return false;"`
  - `Applications` → `.nav-disabled` + `fas fa-lock`
  - `Current Tenants` → `.nav-disabled` + `fas fa-lock`
  - `Properties` (treeview):
    - When `!$approved`: disable the parent `<a class="nav-link nav-disabled">` (remove `has-treeview` so clicking cannot expand children) and swap `fa-building` with `fa-lock`.
    - When `$approved && !$kycApproved`: `Properties` expands, `My Properties` works, while **`Create Property`** shows `fas fa-lock` (or yellow KYC badge) and links to `route('landlord.kyc.start')` (enforced server-side by `landlord.kyc` too).
  - `Support Tickets` → `.nav-disabled` + `fas fa-lock`
  - `Billing & Payments` (treeview) → disable parent + `fa-lock` when `!$approved`
  - `Helpful` (treeview) → disable parent + `fa-lock` when `!$approved`

#### 2. Navbar KYC Warning / Verified Icon (`resources/views/layouts/partials/navbar.blade.php`)
- Currently lines 294–309 only check `Auth::user()->role === 'tenant'` and `else` always renders a green checkmark for landlords, and only inside `@if(Auth::user()->avatar)`.
- **Update**:
  - Apply the same 2-stage icon logic to **both** `tenant` and `landlord`:
    1. Profile not `Approved` → hide icon (`$showIcon = false`).
    2. Profile `Approved` + `!hasApprovedKyc()` → yellow warning triangle linking to `<role>.kyc.start`.
    3. Profile `Approved` + `hasApprovedKyc()` → green checkmark (`fa-check-circle`).
  - Render the status icon even when the user uses the default `fa-user-circle` fallback (no uploaded avatar), so landlords/tenants without a profile photo still see their KYC warning/verified badge.

#### 3. Lock Verified Name & Email in `ProfileController.php`
- Update `ProfileController::identityLockReason($user)` to check both `tenant` and `landlord`:
  - If `role === 'landlord'` and `landlordProfile->status === 'Approved'` → `'profile'`
  - If `kycVerification?->isApproved()` → `'kyc'`

---

### 2.5 Admin Panel & Notification Updates

1. **Landlord Profile Approval Module (`Admin\LandlordProfileApprovalController`)**:
   - Routes under `/admin/landlord-profiles` (`index`, `show`, `approve`, `reject`) guarded by `['auth', 'admin.panel', 'prevent.back.history']`.
   - Tabs: `Pending`, `Approved`, `Incomplete` (matching `TenantProfileApprovalController`).
   - `show` page displays Landlord's personal details, registered address, uploaded **Government ID Proof** (with in-page document preview via `partials.document-preview`), KYC status & extracted Date of Birth, IP/timezone metadata, and Approve / Reject (with reason modal) actions.
   - Register `'admin.landlord.profiles.' => 'Landlord Profiles'` in `App\Support\AdminAccess::MENUS` and `MENU_ORDER`, and add the sidebar item in `sidebar.blade.php` right beside **Tenant Profiles** so `Roles & Permissions` works out of the box.
2. **Admin KYC Review Updates (`Admin\AdminKycReviewController`)**:
   - `tenant_kyc_verifications` rows will now belong to either `tenant` or `landlord` users.
   - Add a Role filter (`All` / `Tenants` / `Landlords`) and a role badge (`Tenant` + `ASR-TN-...` vs `Landlord` + `ASR-LL-...`) on `admin/kyc_reviews/index.blade.php` and `show.blade.php`.
   - Display extracted **Date of Birth (`id_date_of_birth`)** on the KYC Review detail card.
3. **Notification Feed (`app/Services/NotificationFeed.php`)**:
   - **`admin()`**:
     - Add open queue for `landlord_profiles` where `status = 'Pending'` (`llprof:{id}` → `"New landlord registration awaiting approval"`).
     - Update `$pendingKyc` message to dynamically label `"A landlord (ASR-LL-...)"` vs `"A tenant (ASR-TN-...)"` based on `u.role`.
   - **`landlord()`**:
     - Add `landlord_profiles` decision event (`llprof:{id}:approved` / `rejected`).
     - Add `tenant_kyc_verifications` decision event (`kyc:{id}:approved` / `rejected`) for `$landlordId`.
   - **`forSystemRole()`**:
     - Map `'llprof' => 'admin.landlord.profiles.index'`.
4. **Transactional Emails (`app/Mail/` & `resources/views/emails/`)**:
   - `LandlordProfileSubmittedMail` (confirmation to landlord) & `AdminLandlordRegistrationSubmittedMail` (alert to `ADMIN_EMAILS`).
   - `LandlordProfileStatusUpdatedMail` (sent to landlord upon Admin Approve/Reject, with rejection reason if rejected).
   - Update `KycAdminApprovedMail` / `KycAdminRejectedMail` copy & CTA button URL so it links to `landlord.dashboard` / `landlord.kyc.start` when `$user->role === 'landlord'`.

---

### 2.6 Extracting Landlord Date of Birth (DOB) from Didit KYC API

> **Confirmed from AssuredRent's Real Didit Payloads**: **YES — Didit returns the exact `date_of_birth` (and calculated `age`) from the scanned Government ID.**

#### 1. Exact JSON Structure Returned by Didit v3
Both `DiditKycService::getSession($sessionId)` (`GET https://verification.didit.me/v3/session/{sessionId}/decision/`) and the Didit webhook payload (`POST /api/kyc/webhook`) include `decision.id_verifications[0]` with the following OCR fields (verified against production records in `tenant_kyc_verifications`):

```json
{
  "decision": {
    "id_verifications": [
      {
        "first_name": "Suman",
        "last_name": "Majumder",
        "full_name": "Suman Majumder",
        "date_of_birth": "1987-11-20",
        "age": 38,
        "document_type": "Identity Card",
        "document_number": "824121095984",
        "date_of_issue": "2013-01-11",
        "expiration_date": null,
        "issuing_state": "IND",
        "issuing_state_name": "India",
        "formatted_address": "..."
      }
    ]
  }
}
```

#### 2. How to Capture & Store DOB Cleanly
- **Where to Extract**: Inside `App\Services\KycNameMatcher::check()` (which already fetches the verified decision server-to-server from `DiditKycService::getSession($kyc->session_id)` so unsigned webhook payloads cannot spoof identity fields):
  - Read `$iv['date_of_birth'] ?? null` (ISO `YYYY-MM-DD` string, validated via `Carbon::createFromFormat('Y-m-d', ...)`).
  - Read `$iv['document_type'] ?? null`.
- **Where to Persist**:
  1. Save `id_date_of_birth` (`date`, nullable) and `id_document_type` (`string`, nullable) directly on `tenant_kyc_verifications` during `KycNameMatcher::check()`.
  2. When KYC transitions to `approved` (either automatically in `KycNameMatcher::autoDecide()` or manually in `AdminKycReviewController::approve()`), sync `id_date_of_birth` onto `landlord_profiles.date_of_birth` (and optionally `tenant_profiles.date_of_birth` if desired for tenants too).
- **Important Edge Case**:
  - Almost all government IDs (Passport, Driver's Licence, Provincial Photo Card) carry a printed DOB, so Didit returns `"date_of_birth": "YYYY-MM-DD"`. If a rare document type has no machine-readable/printed DOB, Didit returns `null` — keeping the column `nullable` ensures the webhook never fails.

---

## Summary Checklist of Files to Create / Modify When Implementing

| Area | Files | Action |
|---|---|---|
| **Database** | `database/migrations/*_create_landlord_profiles_table.php`, `*_create_landlord_documents_table.php`, `*_add_dob_to_tenant_kyc_verifications_table.php` | Create `landlord_profiles` (with `date_of_birth` + backfill existing landlords as `'Approved'`), `landlord_documents` (`ID_PROOF` only), and `id_date_of_birth` on `tenant_kyc_verifications` |
| **Models** | `app/Models/LandlordProfile.php`, `LandlordDocument.php`, `User.php`, `TenantKycVerification.php`, `RequiredDocument.php` | Add Landlord models/relations, update `hasApprovedKyc()`, stamp `kyc_acknowledgment_id` for landlords, add `CONTEXT_LANDLORD_KYC_VERIFICATION` |
| **KYC & DOB Service** | `app/Services/KycNameMatcher.php` | Extract `date_of_birth` & `document_type` from Didit `id_verifications[0]`; sync verified DOB onto `landlord_profiles.date_of_birth` on KYC approval |
| **Middleware** | `app/Http/Middleware/EnsureLandlordProfileApproved.php`, `EnsureLandlordKycCompleted.php`, `bootstrap/app.php` | Register `landlord.approved` and `landlord.kyc` aliases |
| **Auth** | `app/Http/Controllers/Auth/RegisteredUserController.php`, `OtpLoginController.php`, `ProfileController.php` | Create `Incomplete` `LandlordProfile` on register -> redirect to Govt ID upload step; lock name/email after approval/KYC |
| **Landlord Controllers & Views** | `app/Http/Controllers/Landlord/LandlordOnboardingController.php`, `Landlord/KycController.php`, `resources/views/landlord/onboarding/documents.blade.php`, `landlord/profile/show.blade.php`, `landlord/kyc/start.blade.php` | Landlord onboarding upload (**Government ID Proof** only), My Profile status page, and Landlord KYC flow; keep `property_tax_file` mandatory only on `Create Property` per specific property |
| **Sidebar & Navbar** | `resources/views/layouts/partials/sidebar.blade.php`, `navbar.blade.php` | Lock Landlord menus until Admin approval; keep `Create Property` locked until KYC verified; show KYC warning/check icon for landlords |
| **Routes & Security** | `routes/web.php`, `app/Http/Controllers/TicketController.php` | Gate `Create Property` & applications behind `landlord.approved` + `landlord.kyc`; block `/tickets` server-side for unapproved users |
| **Admin & Notifications** | `app/Http/Controllers/Admin/LandlordProfileApprovalController.php`, `AdminKycReviewController.php`, `app/Support/AdminAccess.php`, `app/Services/NotificationFeed.php`, `resources/views/admin/landlord_profiles/*` | Admin Landlord approval queue (reviewing Govt ID Proof), role-aware KYC review showing DOB, notifications, and emails |
