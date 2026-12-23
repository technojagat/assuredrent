<?php

use App\Http\Controllers\AddressAutocompleteController;
use App\Http\Controllers\Admin\AdController;

use App\Http\Controllers\Admin\AdminKycReviewController;

use App\Http\Controllers\Admin\AdminPaymentController;
use App\Http\Controllers\Admin\BannerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LandlordComplaintsController as AdminLandlordComplaintsController;
use App\Http\Controllers\Admin\LocationController;

use App\Http\Controllers\Admin\PropertyApplicationController as AdminPropertyApplicationController;
use App\Http\Controllers\Admin\PropertyController as AdminPropertyController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\SponsorController;
use App\Http\Controllers\Admin\TenantComplaintsController as AdminTenantComplaintsController;
use App\Http\Controllers\Admin\TenantProfileApprovalController;
use App\Http\Controllers\Admin\LandlordProfileApprovalController; // add/update by tanmay das 30-11-26
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserRatingController;
use App\Http\Controllers\Auth\AdminLoginController;

use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Auth\OTPVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;

use App\Http\Controllers\CaptchaController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\LandlordReferenceController; // add/update by tanmay das 07-10-26
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Landlord\BackgroundCheckController;
use App\Http\Controllers\Landlord\BackgroundCheckPaymentController;

use App\Http\Controllers\Landlord\IncomeVerificationController;
use App\Http\Controllers\Landlord\IncomeVerificationPaymentController;

use App\Http\Controllers\Landlord\LandlordDashboardController;
use App\Http\Controllers\Landlord\LandlordOnboardingController; // add/update by tanmay das 30-11-26
use App\Http\Controllers\Landlord\KycController as LandlordKycController; // add/update by tanmay das 30-11-26
use App\Http\Controllers\Landlord\PropertyApplicationReviewController;
use App\Http\Controllers\Landlord\PropertyCommunicationController;
use App\Http\Controllers\Landlord\PropertyController;
use App\Http\Controllers\Landlord\PropertyImageController;
use App\Http\Controllers\Landlord\SampleFormController; // add/update by tanmay das 22-09-26

use App\Http\Controllers\Landlord\TenantComplaintController;
use App\Http\Controllers\Landlord\TenantController;

use App\Http\Controllers\Landlord\TenantRatingController;
use App\Http\Controllers\ProfileController;

use App\Http\Controllers\Shared\ApplicationCommunicationController;
use App\Http\Controllers\Tenant\KycController; // ADD THIS
use App\Http\Controllers\Tenant\LandlordComplaintController as TLandlordComplaintController;

use App\Http\Controllers\Tenant\LandlordPublicViewsController;
use App\Http\Controllers\Tenant\LandlordRatingController as TLandlordRatingController;

use App\Http\Controllers\Tenant\PropertyApplyController;
use App\Http\Controllers\Tenant\PropertyController as TenantPropertyController;

use App\Http\Controllers\Tenant\PropertyEngagementController;
use App\Http\Controllers\Tenant\TenantApplicationController;
use App\Http\Controllers\Tenant\TenantDashboardController;
use App\Http\Controllers\Tenant\TenantReferenceController;

use App\Http\Controllers\Admin\BackgroundCheckController as AdminBackgroundCheckController;
use App\Http\Controllers\Admin\IncomeVerificationController as AdminIncomeVerificationController; // add/update by tanmay das 07-07-26

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;


/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

// Clear all caches at once (config, route, view, application, compiled) - add by tanmay das 20-08-26
Route::get('/optimize-clear', function () {
    \Artisan::call('optimize:clear');
    return nl2br(e(\Artisan::output())) ?: 'All caches cleared';
});


Route::get('/queue-work', function () {
    return response()->json(\App\Support\BackgroundRunner::tick(true));
})->middleware('throttle:6,1');

Route::get('/schedule-work', function () {
    return response()->json(\App\Support\BackgroundRunner::tick(true));
})->middleware('throttle:6,1');

Route::get('/kyc/callback', [KycController::class, 'callback'])
    ->name('tenant.kyc.callback');

Route::get('/config-cache', function () {
    \Artisan::call('config:cache');
    return 'Config cache cleared';
});

// Clear application cache
Route::get('/clear-cache', function () {
    \Artisan::call('cache:clear');
    return 'Application cache cleared';
});

// Clear view cache
Route::get('/view-clear', function () {
    \Artisan::call('view:clear');
    return 'View cache cleared';
});

Route::get('/storage-link', function () {
    \Artisan::call('storage:link');
    return 'Storage link created';
});

Route::get('/test-api', function () {
    return response()->json([
        'success' => true,
        'message' => 'API test is working',
        'base_url' => url('/'),
        'api_find_url' => route('api.address.find', [], false),
        'api_retrieve_url' => route('api.address.retrieve', [], false),
        'timestamp' => now()->toDateTimeString()
    ]);
});

// Test Canada Post API with correct path
Route::get('/test-canada-post', function (Request $request) {
    $search = $request->get('search', '123 Main St Toronto');

    try {
        $service = new \App\Services\CanadaPostService();
        $suggestions = $service->findAddresses($search);

        return response()->json([
            'success' => true,
            'search_term' => $search,
            'suggestions_count' => count($suggestions),
            'suggestions' => $suggestions,
            'base_url' => url('/'),
            'api_key_set' => !empty(config('services.canadapost.key'))
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage(),
            'base_url' => url('/')
        ], 500);
    }
});

Route::get('/test-address-page', function () {
    return view('test-address');
});

// Test your custom API endpoints
Route::get('/test-address-api-endpoints', function () {
    $search = '123 Main St Toronto';

    // Test find endpoint
    $findResponse = Http::get(url('/api/address/find'), ['search' => $search]);

    $suggestions = $findResponse->json();
    $retrieved = null;

    // Test retrieve endpoint if we have suggestions
    if ($suggestions['success'] && !empty($suggestions['data'])) {
        $retrieveResponse = Http::get(url('/api/address/retrieve'), [
            'id' => $suggestions['data'][0]['Id']
        ]);
        $retrieved = $retrieveResponse->json();
    }

    return response()->json([
        'find_endpoint' => $findResponse->json(),
        'retrieve_endpoint' => $retrieved,
        'find_url' => url('/api/address/find'),
        'retrieve_url' => url('/api/address/retrieve')
    ]);
});

Route::get('/', [HomeController::class, 'index'])->name('home');
// add/update by tanmay das 01-11-26: public property details (basic info only) for properties shown on the homepage
Route::get('/properties/{id}', [\App\Http\Controllers\Frontend\PropertyController::class, 'show'])->whereNumber('id')->name('frontend.properties.show');
Route::get('/captcha.svg', [CaptchaController::class, 'svg'])->name('captcha.svg');

// add/update by tanmay das 01-08-26: public homepage contact form
Route::post('/contact', [ContactController::class, 'submit'])
    ->middleware('throttle:5,1')
    ->name('contact.submit');
Route::get('/contact/thank-you', [ContactController::class, 'thankYou'])
    ->name('contact.thank-you');

// add/update by tanmay das 07-10-26: a tenant's current landlord answers the reference request from the email's
// Reply button -- no login. {token} is the encrypted request + tenant id (LandlordReference::token()); answers are
// saved only after a code emailed to that landlord is entered. The POSTs use the 'landlord-reference' rate limiter
// (AppServiceProvider: 10/min per IP per route); wrong codes and code sends are also capped per request.
Route::prefix('landlord-reference/{token}')->where(['token' => '[A-Za-z0-9_-]+'])->name('landlord-reference.')->group(function () {
    Route::get('/', [LandlordReferenceController::class, 'show'])->name('show');
    Route::middleware('throttle:landlord-reference')->group(function () {
        Route::post('/', [LandlordReferenceController::class, 'submit'])->name('submit');
        Route::post('/resend', [LandlordReferenceController::class, 'resend'])->name('resend');
        Route::post('/verify', [LandlordReferenceController::class, 'verify'])->name('verify');
        Route::post('/edit', [LandlordReferenceController::class, 'edit'])->name('edit');
    });
});

// --- Registration (NEW flow) ---
Route::get('/register', fn() => redirect()->route('register.email.form'))
    ->middleware(['prevent.back.history', 'role.redirect'])
    ->name('register.form'); // backward compat

// Step 1: Email + Mobile + Role
Route::get('/register/email', [RegisteredUserController::class, 'showEmailForm'])
    ->middleware(['prevent.back.history', 'role.redirect'])
    ->name('register.email.form');

Route::post('/register/email', [RegisteredUserController::class, 'sendOtp'])
    ->middleware('throttle:6,1')
    ->name('register.email.sendOtp');

// Step 2: Verify OTP
Route::get('/register/email/verify', [RegisteredUserController::class, 'showOtpForm'])
    ->middleware(['prevent.back.history', 'role.redirect'])
    ->name('register.email.otp.form');

Route::post('/register/email/verify', [RegisteredUserController::class, 'verifyOtp'])
    ->middleware('throttle:12,1')
    ->name('register.email.otp.verify');

// Step 3: Details (after OTP)
Route::get('/register/details', [RegisteredUserController::class, 'showDetailsForm'])
    ->middleware(['prevent.back.history', 'role.redirect'])
    ->name('register.details.form');

Route::post('/register/details', [RegisteredUserController::class, 'storeDetails'])
    ->name('register.details.store');

// Login (OTP-based)
Route::get('/login', [OtpLoginController::class, 'showLoginForm'])
    ->middleware(['prevent.back.history', 'role.redirect'])
    ->name('login');

Route::post('/login-otp-request', [OtpLoginController::class, 'sendOtp'])->name('login.otp.request');

Route::get('/login/verify-otp', [OtpLoginController::class, 'showOtpForm'])
    ->middleware(['prevent.back.history', 'role.redirect'])
    ->name('login.otp.verify.form');

Route::post('/login/verify-otp', [OtpLoginController::class, 'verifyOtp'])->name('login.otp.verify');
Route::post('/login/resend-otp', [OtpLoginController::class, 'resendOtp'])->name('login.otp.resend');

// Admin Login (optional dedicated)
Route::get('/secret-admin/login', [AdminLoginController::class, 'showLoginForm'])
    ->middleware(['prevent.back.history', 'role.redirect'])
    ->name('admin.login');
Route::post('/secret-admin/login', [AdminLoginController::class, 'login']);

// Location AJAX Routes
Route::get('/get-provinces/{country}', [LocationController::class, 'getProvinces']);
Route::get('/get-cities/{province}', [LocationController::class, 'getCities']);

// Canada Post Address Autocomplete API Routes
Route::prefix('api/address')->name('api.address.')->group(function () {
    Route::get('/find', [AddressAutocompleteController::class, 'find'])->name('find');
    Route::get('/retrieve', [AddressAutocompleteController::class, 'retrieve'])->name('retrieve');
});

Route::get('/api-debug', function () {
    return view('api-debug');
});

// Debug route - remove after testing
Route::get('/test-address-api', function () {
    return response()->json([
        'message' => 'API is working',
        'routes' => [
            'find' => route('api.address.find'),
            'retrieve' => route('api.address.retrieve'),
        ]
    ]);
});

/*
|--------------------------------------------------------------------------
| KYC Routes - Accessible before profile approval
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:tenant', 'prevent.back.history'])
    ->prefix('tenant/kyc')
    ->as('tenant.kyc.')
    ->group(function () {
        Route::get('/start', [KycController::class, 'start'])->name('start');
        Route::post('/initialize', [KycController::class, 'initialize'])->name('initialize');
        Route::get('/pending', [KycController::class, 'pending'])->name('pending');
        Route::get('/pending-review', [KycController::class, 'pendingReview'])->name('pending_review');
        Route::post('/reset', [KycController::class, 'resetAndRetry'])->name('reset');
        Route::get('/rejected', [KycController::class, 'rejected'])->name('rejected');
        Route::get('/status', [KycController::class, 'status'])->name('status');
    });


/*
|--------------------------------------------------------------------------
| Landlord Onboarding, Profile & KYC Routes (Accessible before full approval)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:landlord', 'prevent.back.history'])
    ->prefix('landlord')
    ->as('landlord.')
    ->group(function () {
        // add/update by tanmay das 30-11-26: Government ID upload & My Profile status page
        Route::get('/onboarding/documents', [LandlordOnboardingController::class, 'documents'])->name('onboarding.documents');
        Route::post('/onboarding/documents', [LandlordOnboardingController::class, 'storeDocuments'])->name('onboarding.documents.store');
        Route::get('/my-profile', [LandlordOnboardingController::class, 'show'])->name('profile.show');

        // Landlord Didit KYC routes
        Route::prefix('kyc')->as('kyc.')->group(function () {
            Route::get('/start', [LandlordKycController::class, 'start'])->name('start');
            Route::post('/initialize', [LandlordKycController::class, 'initialize'])->name('initialize');
            Route::get('/pending', [LandlordKycController::class, 'pending'])->name('pending');
            Route::get('/pending-review', [LandlordKycController::class, 'pendingReview'])->name('pending_review');
            Route::post('/reset', [LandlordKycController::class, 'resetAndRetry'])->name('reset');
            Route::get('/rejected', [LandlordKycController::class, 'rejected'])->name('rejected');
            Route::get('/status', [LandlordKycController::class, 'status'])->name('status');
        });
    });

/*
|--------------------------------------------------------------------------
| Landlord Routes (Approved Profile Required; Create Property & Actions Require KYC)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:landlord', 'landlord.approved', 'prevent.back.history'])
    ->prefix('landlord')
    ->as('landlord.')
    ->group(function () {

        // Dashboard
        Route::get('/dashboard', [LandlordDashboardController::class, 'index'])->name('dashboard');

        // My Properties (read-only list & detail allowed once Admin approves profile)
        Route::get('/properties', [PropertyController::class, 'index'])->name('properties.index');

        Route::get('/ratings', function () {
            return view('landlord.ratings.index');
        })->name('ratings.index');

        // add/update by tanmay das 22-09-26: Helpful → Sample Forms
        Route::get('/sample-forms', [SampleFormController::class, 'index'])->name('sample-forms.index');
        Route::get('/sample-forms/{form}/view', [SampleFormController::class, 'view'])->name('sample-forms.view');
        Route::get('/sample-forms/{form}/download', [SampleFormController::class, 'download'])->name('sample-forms.download');

        // Payments listing & invoices (read-only history)
        Route::get('/payments', [BackgroundCheckPaymentController::class, 'index'])
            ->name('payments.index');
        Route::get('/payments/{payment}/invoice', [BackgroundCheckPaymentController::class, 'invoice'])
            ->name('payments.invoice.show');
        Route::get('/payments/financial', [IncomeVerificationPaymentController::class, 'index'])
            ->name('financial.payments.index');
        Route::get('/payments/financial/{payment}/invoice', [IncomeVerificationPaymentController::class, 'invoice'])
            ->name('financial.payments.invoice.show');
        // add/update by tanmay das 11-12-26: criminal record check invoice
        Route::get('/payments/criminal-record-check/{check}/invoice', [\App\Http\Controllers\Landlord\CriminalRecordCheckController::class, 'invoice'])
            ->name('criminal.payments.invoice.show');
        // add/update by tanmay das 22-12-26: rent payment reporting invoice
        Route::get('/payments/rent-reporting/{report}/invoice', [\App\Http\Controllers\Landlord\RentPaymentReportController::class, 'invoice'])
            ->name('rent_reporting.payments.invoice.show');

        // add/update by tanmay das 30-11-26: Create Property & all transactional landlord actions require approved Didit KYC
        Route::middleware('landlord.kyc')->group(function () {
            Route::get('/applications', [LandlordDashboardController::class, 'applications'])->name('applications.received'); // add/update by tanmay das 05-11-26
            Route::get('/current-tenants', [LandlordDashboardController::class, 'currentTenants'])->name('current-tenants.index'); // add/update by tanmay das 06-11-26

            // Create / Edit / Delete Property
            Route::get('/properties/create', [PropertyController::class, 'create'])->name('properties.create');
            Route::post('/properties', [PropertyController::class, 'store'])->name('properties.store');
            Route::get('/properties/{property}/edit', [PropertyController::class, 'edit'])->whereNumber('property')->name('properties.edit');
            Route::put('/properties/{property}', [PropertyController::class, 'update'])->whereNumber('property')->name('properties.update');
            Route::delete('/properties/{property}', [PropertyController::class, 'destroy'])->whereNumber('property')->name('properties.destroy');

            // Property Images
            Route::patch('/properties/images/{image}', [PropertyImageController::class, 'update'])->name('properties.images.update');
            Route::delete('/properties/images/{image}', [PropertyImageController::class, 'destroy'])->name('properties.images.destroy');

            // Tenants (landlord view)
            Route::get('/tenants', [TenantController::class, 'index'])->name('tenants.index');
            Route::get('/tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
            Route::get('/tenants/{tenant}/application', [TenantController::class, 'application'])->name('tenants.application');

            // Review a tenant's application for your property
            Route::get('/properties/{property}/applications', [PropertyApplicationReviewController::class, 'index'])
                ->name('properties.applications.index');

            // add/update by tanmay das 26-09-26: all applicants for one property (dashboard count arrow)
            Route::get('/properties/{property}/applicants', [PropertyApplicationReviewController::class, 'applicants'])
                ->name('properties.applicants');
            // add/update by tanmay das 29-09-26: "Request for Contact info" (consent modal) from the applicants page
            Route::post('/applications/{application}/contact-request', [PropertyApplicationReviewController::class, 'requestContactInfo'])
                ->name('applications.contact-request');
            // add/update by tanmay das 06-10-26: "Finalize Tenant" (one per property, radio behaviour)
            Route::post('/applications/{application}/finalize', [PropertyApplicationReviewController::class, 'finalizeTenant'])
                ->name('applications.finalize');
            // add/update by tanmay das 06-10-26: open a file from a "Finalize Tenant" send record
            Route::get('/agreement-sends/{send}/{file}', [PropertyApplicationReviewController::class, 'viewSentFile'])
                ->whereIn('file', ['agreement', 'inspection'])->name('agreement-sends.file');

            Route::get('/applications/{application}', [PropertyApplicationReviewController::class, 'show'])
                ->name('applications.show');

            // Approve/Reject
            Route::post('/applications/{application}/approve', [PropertyApplicationReviewController::class, 'approve'])
                ->name('applications.approve');
            Route::post('/applications/{application}/reject', [PropertyApplicationReviewController::class, 'reject'])
                ->name('applications.reject');

            // Communication log (single definition)
            Route::post('/applications/{application}/communications', [PropertyCommunicationController::class, 'store'])
                ->name('applications.communications.store');

            // Verify/propose, uploads, reopen
            Route::post('/applications/{application}/generate-agreement', [PropertyApplicationReviewController::class, 'generateAgreement'])
                ->name('applications.generate-agreement');

            Route::post('/applications/{application}/propose-date', [PropertyApplicationReviewController::class, 'proposeDate'])
                ->name('applications.propose-date');

            Route::post('/applications/{application}/upload-prereqs', [PropertyApplicationReviewController::class, 'uploadPrereqs'])
                ->name('applications.upload-prereqs');
            // add/update by tanmay das 06-10-26: remove the tenant insurance document (Move-in Checklist tab)
            Route::delete('/applications/{application}/insurance', [PropertyApplicationReviewController::class, 'removeInsurance'])
                ->name('applications.remove-insurance');
            Route::post('/applications/{application}/reopen', [PropertyApplicationReviewController::class, 'reopenForEdit'])
                ->name('applications.reopen');

            // Landlord: download generated/signed agreement, generate agreement ID
            Route::get('/applications/{application}/download-agreement', [PropertyApplicationReviewController::class, 'downloadAgreement'])
                ->name('applications.download-agreement');

            // add/update by tanmay das 29-08-26: re-send the agreement email (with the PDF attached)
            // to the tenant. Deliberately separate from generate-agreement: it re-sends only, and
            // never re-uploads or re-approves.
            Route::post('/applications/{application}/resend-agreement', [PropertyApplicationReviewController::class, 'resendAgreement'])
                ->name('applications.resend-agreement');
            Route::post('/applications/{application}/generate-agreement-id', [PropertyApplicationReviewController::class, 'generateAgreementId'])
                ->name('applications.generate-agreement-id');

            // Index/search form
            Route::get('/applications/{application}/background-check', [BackgroundCheckController::class, 'index'])
                ->name('applications.background.index');

            Route::get(
                '/jurisdiction/{id}/databases',
                [BackgroundCheckController::class, 'getDatabasesByJurisdiction']
            )->name('jurisdiction.databases');

            Route::get('/applications/{application}/background-check/search', [BackgroundCheckController::class, 'search'])
                ->name('applications.background.search');
            // Aliases (same URIs, additional names)
            Route::get('/applications/{application}/background-check/index', [BackgroundCheckController::class, 'index'])
                ->name('background.index');
            Route::get('/applications/{application}/background-check/search/index', [BackgroundCheckController::class, 'search'])
                ->name('background.search');

            // add/update by tanmay das 03-08-26: accept the admin-managed background-check
            // acknowledgement (terms & conditions) for this application before the search/pay flow unlocks
            Route::post('/applications/{application}/background-check/acknowledge', [BackgroundCheckController::class, 'acknowledge'])
                ->name('applications.background.acknowledge');

            // Stripe payment
            Route::post('/applications/{application}/background-check/pay', [BackgroundCheckPaymentController::class, 'createCheckout'])
                ->middleware('throttle:6,1')
                ->name('applications.background.pay');

            Route::get('/applications/{application}/background-check/pay/success', [BackgroundCheckPaymentController::class, 'success'])
                ->name('applications.background.pay.success');

            Route::get('/applications/{application}/background-check/pay/cancel', [BackgroundCheckPaymentController::class, 'cancel'])
                ->name('applications.background.pay.cancel');

            Route::get('/applications/{application}/background-check/complaints', [BackgroundCheckController::class, 'getComplaints'])
                ->name('applications.background.complaints');

            Route::get('/applications/{application}/background-check/kyc', [BackgroundCheckController::class, 'getKycDocuments'])
                ->name('applications.background.kyc');

            // Ratings
            Route::get('/applications/{app}/rate', [TenantRatingController::class, 'create'])
                ->name('tenants.rate.create');
            Route::post('/applications/{app}/rate', [TenantRatingController::class, 'store'])
                ->name('tenants.rate.store');
            Route::get('/applications/{app}/rating', [TenantRatingController::class, 'show'])
                ->name('tenants.rate.show');

            Route::get('/tenants/{tenant}/ratings', [TenantRatingController::class, 'indexForTenant'])
                ->name('tenants.ratings.index');

            // Complaints
            Route::get('/applications/{app}/complaints/create', [TenantComplaintController::class, 'create'])
                ->name('tenants.complaints.create');
            Route::post('/applications/{app}/complaints', [TenantComplaintController::class, 'store'])
                ->name('tenants.complaints.store');
            Route::get('/applications/{app}/complaint', [TenantComplaintController::class, 'show'])
                ->name('tenants.complaints.show');

            Route::get('tenants/{tenant}/complaints', [TenantComplaintController::class, 'index'])
                ->name('tenants.complaints.index');

            // INCOME VERIFICATION
            Route::post('/landlord/application/{id}/verify-income', [IncomeVerificationController::class, 'send'])
                ->name('income-verification.send');

            Route::get('/applications/{application}/financial-check/index', [IncomeVerificationController::class, 'index'])
                ->name('financial.index');
            Route::get('/applications/{application}/financial-check/search/index', [IncomeVerificationController::class, 'search'])
                ->name('financial.search');

            // Stripe payment
            Route::post('/applications/{application}/financial-check/pay', [IncomeVerificationPaymentController::class, 'createCheckout'])
                ->middleware('throttle:6,1')
                ->name('applications.financial.pay');

            Route::get('/applications/{application}/financial-check/pay/success', [IncomeVerificationPaymentController::class, 'success'])
                ->name('applications.financial.pay.success');

            Route::get('/applications/{application}/financial-check/pay/cancel', [IncomeVerificationPaymentController::class, 'cancel'])
                ->name('applications.financial.pay.cancel');

            // add/update by tanmay das 11-12-26: Canadian Criminal Record Check (Credibled) -- level + consent -> Stripe ->
            // success redirect fulfils the check; status page with refresh and the PDF report (proxied)
            Route::post('/applications/{application}/criminal-record-check/pay', [\App\Http\Controllers\Landlord\CriminalRecordCheckController::class, 'createCheckout'])
                ->middleware('throttle:6,1')
                ->name('applications.criminal.pay');
            Route::get('/applications/{application}/criminal-record-check/pay/success', [\App\Http\Controllers\Landlord\CriminalRecordCheckController::class, 'success'])
                ->name('applications.criminal.pay.success');
            Route::get('/applications/{application}/criminal-record-check/pay/cancel', [\App\Http\Controllers\Landlord\CriminalRecordCheckController::class, 'cancel'])
                ->name('applications.criminal.pay.cancel');
            Route::get('/applications/{application}/criminal-record-check', [\App\Http\Controllers\Landlord\CriminalRecordCheckController::class, 'show'])
                ->name('applications.criminal.show');
            Route::post('/applications/{application}/criminal-record-check/refresh', [\App\Http\Controllers\Landlord\CriminalRecordCheckController::class, 'refresh'])
                ->middleware('throttle:10,1')
                ->name('applications.criminal.refresh');
            Route::get('/applications/{application}/criminal-record-check/report.pdf', [\App\Http\Controllers\Landlord\CriminalRecordCheckController::class, 'pdf'])
                ->middleware('throttle:10,1')
                ->name('applications.criminal.pdf');

            // add/update by tanmay das 22-12-26: Rent Payment Reporting (FrontLobby) --
            // tenant consent request, report page/form, Stripe checkout for a saved report
            Route::post('/applications/{application}/rent-reporting/consent', [\App\Http\Controllers\Landlord\RentPaymentReportController::class, 'requestConsent'])
                ->middleware('throttle:6,1')
                ->name('applications.rent-reporting.consent');
            Route::get('/applications/{application}/rent-reporting', [\App\Http\Controllers\Landlord\RentPaymentReportController::class, 'show'])
                ->name('applications.rent-reporting.show');
            Route::post('/applications/{application}/rent-reporting/reports', [\App\Http\Controllers\Landlord\RentPaymentReportController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('applications.rent-reporting.store');
            Route::post('/rent-reporting/reports/{report}/pay', [\App\Http\Controllers\Landlord\RentPaymentReportController::class, 'createCheckout'])
                ->middleware('throttle:6,1')
                ->name('rent-reporting.pay');
            Route::get('/rent-reporting/reports/{report}/pay/success', [\App\Http\Controllers\Landlord\RentPaymentReportController::class, 'success'])
                ->name('rent-reporting.pay.success');
            Route::get('/rent-reporting/reports/{report}/pay/cancel', [\App\Http\Controllers\Landlord\RentPaymentReportController::class, 'cancel'])
                ->name('rent-reporting.pay.cancel');
        });

        // Show property (placed after /properties/create and constrained to numeric IDs)
        Route::get('/properties/{property}', [PropertyController::class, 'show'])
            ->whereNumber('property')
            ->name('properties.show');
    });

/*
|--------------------------------------------------------------------------
| Tenant Wizard & Review (Accessible BEFORE Approval)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:tenant', 'prevent.back.history'])->group(function () {
    // Wizard steps
    Route::get('/tenant/application/step1', [TenantApplicationController::class, 'step1'])->name('tenant.app.step1');
    Route::post('/tenant/application/step1', [TenantApplicationController::class, 'storeStep1'])->name('tenant.app.step1.store');

    Route::get('/tenant/application/step2', [TenantApplicationController::class, 'step2'])->name('tenant.app.step2');
    Route::post('/tenant/application/step2', [TenantApplicationController::class, 'storeStep2'])->name('tenant.app.step2.store');

    Route::get('/tenant/application/step3', [TenantApplicationController::class, 'step3'])->name('tenant.app.step3');
    Route::post('/tenant/application/step3', [TenantApplicationController::class, 'storeStep3'])->name('tenant.app.step3.store');

    // add/update by tanmay das 25-09-26: step 4 -- Credit Score (submits the profile)
    Route::get('/tenant/application/step4', [TenantApplicationController::class, 'step4'])->name('tenant.app.step4');
    Route::post('/tenant/application/step4', [TenantApplicationController::class, 'storeStep4'])->name('tenant.app.step4.store');

    // Review/Show (tabbed page with edit links)
    Route::get('/tenant/application/show', [TenantApplicationController::class, 'show'])->name('tenant.app.show');

    // Optional alias to the same page (no duplicate name)
    Route::get('/tenant/application', [TenantApplicationController::class, 'show']);

    // Reference delete (allowed pre-approval so tenant can fix data)
    Route::delete('/tenant/references/{reference}', [TenantReferenceController::class, 'destroy'])->name('tenant.references.destroy');

    // add/update by tanmay das 22-12-26: Rent Payment Reporting consent (tokenised email link; the controller checks the
    // logged-in tenant owns the application and the agreement number exists)
    Route::get('/tenant/rent-reporting/consent/{token}', [\App\Http\Controllers\Tenant\RentReportingConsentController::class, 'show'])
        ->name('tenant.rent-reporting.consent.show');
    Route::post('/tenant/rent-reporting/consent/{token}', [\App\Http\Controllers\Tenant\RentReportingConsentController::class, 'respond'])
        ->middleware('throttle:10,1')
        ->name('tenant.rent-reporting.consent.respond');
});

/*
|--------------------------------------------------------------------------
| Approved Tenant Modules (Blocked until profile Approved )
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:tenant', 'tenant.approved', 'prevent.back.history'])
    ->prefix('tenant')
    ->as('tenant.')
    ->group(function () {

        Route::post('/properties/{property}/agreement-consent', [PropertyApplyController::class, 'storeAgreementConsent'])
            ->name('agreement.consent');

        // Dashboard
        Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');

        // Properties (tenant-facing)
        Route::get('/properties', [TenantPropertyController::class, 'index'])->name('properties.index');
        Route::get('/properties/{id}', [TenantPropertyController::class, 'show'])->name('properties.show');


        // Engagement (tenant clicking a property)
        Route::post('/properties/{property}/clicked', [PropertyEngagementController::class, 'clicked'])
            ->name('properties.clicked');
    });

/*
|--------------------------------------------------------------------------
| Approved Tenant Modules (Blocked until KYC Completed)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:tenant', 'tenant.kyc', 'prevent.back.history'])
    ->prefix('tenant')
    ->as('tenant.')
    ->group(function () {


        // Apply to a property
        Route::get('/properties/{property}/apply', [PropertyApplyController::class, 'create'])
            ->name('properties.apply.create');
        Route::post('/properties/{property}/apply', [PropertyApplyController::class, 'store'])
            ->name('properties.apply.store');

        // View own application
        Route::get('/applications/{application}', [PropertyApplyController::class, 'show'])
            ->name('applications.show');

        // added by tanmay das 30-05-26
        Route::get('/applications/{application}/download-agreement', [PropertyApplyController::class, 'downloadAgreement'])
            ->name('applications.download-agreement');
        // added by tanmay das 30-05-26
        Route::post('/applications/{application}/upload-signed-agreement', [PropertyApplicationReviewController::class, 'uploadSignedAgreement'])
            ->name('applications.upload-signed-agreement');
        // add/update by tanmay das 06-10-26: tenant changes the move-in date / uploads the inspection report
        Route::post('/applications/{application}/move-in-date', [PropertyApplyController::class, 'changeMoveInDate'])
            ->name('applications.move-in-date');
        Route::post('/applications/{application}/inspection-report', [PropertyApplyController::class, 'uploadInspectionReport'])
            ->name('applications.inspection-report');
        Route::post('/applications/{application}/submit-agreement', [PropertyApplyController::class, 'submitAgreement'])
            ->name('applications.submit-agreement');
        Route::delete('/applications/{application}/uploads/{type}', [PropertyApplyController::class, 'deleteUpload'])
            ->whereIn('type', ['signed', 'inspection'])->name('applications.delete-upload');
        // added by tanmay das 30-05-26
        Route::post('/applications/{application}/generate-agreement-id', [PropertyApplicationReviewController::class, 'generateAgreementId'])
            ->name('applications.generate-agreement-id');

        Route::get('/ratings', function () {
            return view('tenant.ratings.index');
        })->name('ratings.index');


        Route::post('/applications/{application}/accept', [PropertyApplyController::class, 'acceptAgreement'])
            ->name('applications.accept');
        Route::post('/applications/{application}/request-edit', [PropertyApplyController::class, 'requestEdit'])
            ->name('applications.request-edit');

        Route::post(
            '/applications/{application}/submit-final-request',
            [ApplicationCommunicationController::class, 'submitFinalRequest']
        )->name('applications.submit-final-request');

        Route::post(
            '/applications/{application}/accept-proposed-date',
            [ApplicationCommunicationController::class, 'acceptProposedDate']
        )->name('applications.accept-proposed-date');

        // My Applications (list all of this tenant's applications)
        Route::get('/applications', [PropertyApplyController::class, 'indexApplications'])
            ->name('property_applications.index');

        // Rate landlord
        Route::get('/applications/{app}/rate-landlord', [TLandlordRatingController::class, 'create'])
            ->name('rate-landlord.create');
        Route::post('/applications/{app}/rate-landlord', [TLandlordRatingController::class, 'store'])
            ->name('rate-landlord.store');
        Route::get('/applications/{app}/rate-landlord/show', [TLandlordRatingController::class, 'show'])
            ->name('rate-landlord.show');

        // Tenant's complaints against landlord
        Route::get('/applications/{app}/complaints/create', [TLandlordComplaintController::class, 'create'])
            ->name('complaints.create');
        Route::post('/applications/{app}/complaints', [TLandlordComplaintController::class, 'store'])
            ->name('complaints.store');
        Route::get('/complaints/{complaint}', [TLandlordComplaintController::class, 'show'])
            ->name('complaints.show');
        Route::get('/properties/{property}/landlord/ratings', [LandlordPublicViewsController::class, 'ratingsForProperty'])
            ->name('landlord.ratings.for-property');
        Route::get('/properties/{property}/landlord/complaints', [LandlordPublicViewsController::class, 'complaintsForProperty'])
            ->name('landlord.complaints.for-property');
    });

/*
|--------------------------------------------------------------------------
| Common Authenticated Routes (Shared by Landlord/Tenant/Admin)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'prevent.back.history'])->group(function () {
    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Logout (fully invalidate session)
    Route::post('/logout', function (\Illuminate\Http\Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    })->name('logout');
});

// add/update by tanmay das 29-08-26: notification chat box, all roles -- the feed itself is
// role-aware (NotificationFeed::for), so one pair of routes serves admin/landlord/tenant.
Route::middleware('auth')->group(function () {
    Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])
        ->name('notifications.index');
    Route::post('/notifications/dismiss', [App\Http\Controllers\NotificationController::class, 'dismiss'])
        ->name('notifications.dismiss');
});

// add/update by tanmay das 19-10-26: auth added -- this group had none, so a logged-out visitor hit
// Auth::user()->id on null and got a 500 on every tickets URL
// add/update by tanmay das 30-11-26: account.approved enforces the sidebar lock for unapproved tenants & landlords
Route::prefix('tickets')->middleware(['auth', 'account.approved', 'prevent.back.history'])->name('tickets.')->group(function () {
    Route::get('/', [App\Http\Controllers\TicketController::class, 'index'])->name('index');
    Route::get('/create', [App\Http\Controllers\TicketController::class, 'create'])->name('create');
    Route::post('/', [App\Http\Controllers\TicketController::class, 'store'])->name('store');
    Route::get('/{ticket}', [App\Http\Controllers\TicketController::class, 'show'])->name('show');
});

// Stripe webhook (public endpoint, keep outside auth)
Route::post('/stripe/webhook/background-check', [BackgroundCheckPaymentController::class, 'webhook'])
    ->name('stripe.webhook.background-check');

// add/update by tanmay das 11-12-26: Credibled background check webhook (public, no auth; CSRF exempted in
// bootstrap/app.php, signature checked in the controller)
Route::post('/webhooks/credibled', \App\Http\Controllers\Webhooks\CredibledWebhookController::class)
    ->name('webhooks.credibled');

/*
|--------------------------------------------------------------------------
| Admin Routes (Role Protected)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')
    ->middleware(['auth', 'admin.panel', 'prevent.back.history']) // add/update by tanmay das 19-10-26: was role:admin -- now role permissions
    ->group(function () {

        Route::prefix('kyc-reviews')->name('admin.kyc_reviews.')->group(function () {
            Route::get('/', [AdminKycReviewController::class, 'index'])->name('index');
            Route::get('/{kyc}', [AdminKycReviewController::class, 'show'])->name('show');
            Route::post('/{kyc}/approve', [AdminKycReviewController::class, 'approve'])->name('approve');
            Route::post('/{kyc}/reject', [AdminKycReviewController::class, 'reject'])->name('reject');
            Route::post('/{kyc}/recheck-name', [AdminKycReviewController::class, 'recheckName'])->name('recheck_name'); // add/update by tanmay das 10-10-26
        });

        // Database Backup (admin only)
        Route::get('/backup/download', [App\Http\Controllers\Admin\DatabaseBackupController::class, 'download'])
            ->middleware('throttle:5,60') // Max 5 downloads per hour
            ->name('admin.backup.download');

        Route::post('/backup/restore', [App\Http\Controllers\Admin\DatabaseBackupController::class, 'restore'])
            ->middleware('throttle:3,60') // Max 3 restores per hour -- destructive, deliberately tight
            ->name('admin.backup.restore');

        Route::post('/logout', function (\Illuminate\Http\Request $request) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect()->route('admin.login');
        })->name('admin.logout');

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

        // add/update by tanmay das 01-09-26: full-page notification list -- the durable view of
        // the same feed the floating chat box shows, reachable from the navbar bell so closing
        // the box never puts the queue out of reach. Dismissals still go through the shared
        // notifications.dismiss endpoint declared outside this group.
        Route::get('/notifications', [App\Http\Controllers\Admin\NotificationController::class, 'index'])
            ->name('admin.notifications.index');

        //  User Management
        // add/update by tanmay das 19-10-26: roles & permissions + system users (Super Admin only, see AdminAccess::SUPER_ONLY)
        Route::get('/roles', [\App\Http\Controllers\Admin\RoleController::class, 'index'])->name('admin.roles.index');
        Route::get('/roles/create', [\App\Http\Controllers\Admin\RoleController::class, 'create'])->name('admin.roles.create');
        Route::post('/roles', [\App\Http\Controllers\Admin\RoleController::class, 'store'])->name('admin.roles.store');
        Route::post('/roles/sync', [\App\Http\Controllers\Admin\RoleController::class, 'sync'])->name('admin.roles.sync');
        Route::get('/roles/{role}/edit', [\App\Http\Controllers\Admin\RoleController::class, 'edit'])->name('admin.roles.edit');
        Route::put('/roles/{role}', [\App\Http\Controllers\Admin\RoleController::class, 'update'])->name('admin.roles.update');
        Route::delete('/roles/{role}', [\App\Http\Controllers\Admin\RoleController::class, 'destroy'])->name('admin.roles.destroy');
        Route::get('/system-users/create', [\App\Http\Controllers\Admin\SystemUserController::class, 'create'])->name('admin.system-users.create');
        Route::post('/system-users', [\App\Http\Controllers\Admin\SystemUserController::class, 'store'])->name('admin.system-users.store');
        Route::get('/system-users/{user}/edit', [\App\Http\Controllers\Admin\SystemUserController::class, 'edit'])->name('admin.system-users.edit');
        Route::put('/system-users/{user}', [\App\Http\Controllers\Admin\SystemUserController::class, 'update'])->name('admin.system-users.update');
        // add/update by tanmay das 11-12-26: database migration runner (Super Admin only via AdminAccess::SUPER_ONLY
        // + controller check; no sidebar link, open by direct URL). Runs one migration file per request, never rollback.
        Route::prefix('system/migrations')->name('admin.system.migrations.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\MigrationRunnerController::class, 'index'])->name('index');
            Route::post('/preview', [\App\Http\Controllers\Admin\MigrationRunnerController::class, 'preview'])
                ->middleware('throttle:30,1,migrations-preview')->name('preview');
            Route::post('/run', [\App\Http\Controllers\Admin\MigrationRunnerController::class, 'run'])
                ->middleware('throttle:10,1,migrations-run')->name('run');
            // add/update by tanmay das 11-12-26: record as ran without executing (DB built from an SQL dump)
            Route::post('/mark-ran', [\App\Http\Controllers\Admin\MigrationRunnerController::class, 'markRan'])
                ->middleware('throttle:30,1,migrations-mark')->name('mark-ran');
            Route::post('/mark-all-applied', [\App\Http\Controllers\Admin\MigrationRunnerController::class, 'markAllApplied'])
                ->middleware('throttle:5,1,migrations-mark-all')->name('mark-all-applied');
        });
        // a panel user whose role allows no page at all lands here
        Route::view('/no-access', 'admin.no-access')->name('admin.no-access');

        Route::get('/users', [UserController::class, 'index'])->name('admin.users.index');
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus'])->name('admin.users.updateStatus');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('admin.users.destroy');
        Route::post('/users/{user}/restore', [UserController::class, 'restore'])->name('admin.users.restore');
        Route::delete('/users/{id}/force', [UserController::class, 'forceDelete'])->name('admin.users.forceDelete');


        //  Background Check — Pending List (admin-only)
        // add/update by tanmay das 01-07-26
        Route::get('/background-check/pending', [AdminBackgroundCheckController::class, 'pendingList'])
            ->name('admin.background.pending.index');
        // add/update by tanmay das 23-07-26 - polled by the header "Background Check Pending" popup
        Route::get('/background-check/notifications/latest-pending', [AdminBackgroundCheckController::class, 'latestPendingNotification'])
            ->name('admin.background.latestPendingNotification');
        Route::patch('/applications/{application}/background-check/status', [AdminBackgroundCheckController::class, 'updateStatus'])
            ->name('admin.background.updateStatus');

        //  Background Check — "Completed" summary page, admin-only view, separate
        //  function/route from Landlord\BackgroundCheckController::checkedStatus().
        // add/update by tanmay das 07-07-26
        Route::get('/applications/{application}/background-check/checked', [AdminBackgroundCheckController::class, 'checkedStatus'])
            ->name('admin.background.checked');

        //  Income Verification — list (admin-only)
        // add/update by tanmay das 07-07-26
        Route::get('/income-verifications', [AdminIncomeVerificationController::class, 'index'])
            ->name('admin.income_verifications.index');
        Route::get('/income-verifications/{incomeVerification}', [AdminIncomeVerificationController::class, 'show'])
            ->name('admin.income_verifications.show');

        //  Income Verification — invoice page for the succeeded payment (admin-only)
        // add/update by tanmay das 31-07-26
        Route::get('/income-verifications/{incomeVerification}/invoice', [AdminIncomeVerificationController::class, 'invoice'])
            ->name('admin.income_verifications.invoice');

        //  Financial (bank statement) report — admin-only view, separate function/route
        //  from Landlord\IncomeVerificationController; does not touch the landlord route.
        // add/update by tanmay das 07-07-26
        Route::get('/applications/{application}/financial-check/index', [AdminIncomeVerificationController::class, 'financialCheck'])
            ->name('admin.financial.index');

        //  Background Check — same controller/view as the landlord flow, reached via a separate admin route
        // add/update by tanmay das 01-07-26
        Route::get('/applications/{application}/background-check/index', [BackgroundCheckController::class, 'index'])
            ->name('admin.background.index');
        Route::get('/applications/{application}/background-check/search', [BackgroundCheckController::class, 'search'])
            ->name('admin.background.search');
        Route::get('/jurisdiction/{id}/databases', [BackgroundCheckController::class, 'getDatabasesByJurisdiction'])
            ->name('admin.jurisdiction.databases');


        //  Property Management
        // add/update by tanmay das 01-11-26: properties shown on the public homepage + their order
        Route::get('/homepage-properties', [\App\Http\Controllers\Admin\HomepagePropertyController::class, 'index'])->name('admin.homepage-properties.index');
        Route::post('/homepage-properties', [\App\Http\Controllers\Admin\HomepagePropertyController::class, 'update'])->name('admin.homepage-properties.update');
        // add/update by tanmay das 06-11-26: Privacy / Terms / Cookie popups on the homepage footer
        Route::get('/legal-pages', [\App\Http\Controllers\Admin\LegalPageController::class, 'index'])->name('admin.legal-pages.index');
        Route::post('/legal-pages/{page}', [\App\Http\Controllers\Admin\LegalPageController::class, 'update'])->whereIn('page', ['privacy', 'terms', 'cookie'])->name('admin.legal-pages.update');
        Route::get('/properties', [AdminPropertyController::class, 'index'])->name('admin.properties.index');
        // add/update by tanmay das 23-07-26 - polled by the header "New Property Submitted" popup; must stay above the {property} wildcard route below
        Route::get('/properties/notifications/latest-pending', [AdminPropertyController::class, 'latestPendingNotification'])
            ->name('admin.properties.latestPendingNotification');
        Route::get('/properties/{property}', [AdminPropertyController::class, 'show'])->name('admin.properties.show');
        Route::patch('/properties/{property}/status', [AdminPropertyController::class, 'updateStatus'])->name('admin.properties.updateStatus');
        Route::patch('/properties/{property}/homepage', [\App\Http\Controllers\Admin\HomepagePropertyController::class, 'toggle'])->name('admin.properties.homepage'); // add/update by tanmay das 01-11-26
        Route::delete('/properties/{property}', [AdminPropertyController::class, 'destroy'])->name('admin.properties.destroy');

        //  Tenant Profile Approval (Point #4)
        Route::get('/tenant-applications', [TenantProfileApprovalController::class, 'index'])
            ->name('admin.tenant.applications.index');
        Route::get('/tenant-applications/{profile}', [TenantProfileApprovalController::class, 'show'])
            ->name('admin.tenant.applications.show');

        Route::post('/tenant-applications/{profile}/approve', [TenantProfileApprovalController::class, 'approve'])
            ->name('admin.tenant.applications.approve');

        Route::post('/tenant-applications/{profile}/reject', [TenantProfileApprovalController::class, 'reject'])
            ->name('admin.tenant.applications.reject');

        // add/update by tanmay das 30-11-26: Landlord Profile Approval
        Route::get('/landlord-profiles', [LandlordProfileApprovalController::class, 'index'])
            ->name('admin.landlord.profiles.index');
        Route::get('/landlord-profiles/{profile}', [LandlordProfileApprovalController::class, 'show'])
            ->name('admin.landlord.profiles.show');
        Route::post('/landlord-profiles/{profile}/approve', [LandlordProfileApprovalController::class, 'approve'])
            ->name('admin.landlord.profiles.approve');
        Route::post('/landlord-profiles/{profile}/reject', [LandlordProfileApprovalController::class, 'reject'])
            ->name('admin.landlord.profiles.reject');

        Route::get('/properties/{property}/applications', [AdminPropertyApplicationController::class, 'index'])
            ->name('admin.properties.applications.index');

        // add/update by tanmay das 19-10-26: every tenant application, paginated, with search / date / status filters
        Route::get('/applications', [AdminPropertyApplicationController::class, 'all'])
            ->name('admin.applications.all');

        Route::get('/applications/{application}', [AdminPropertyApplicationController::class, 'show'])
            ->name('admin.applications.show');

        // add/update by tanmay das 19-10-26: applicant cards for one property (read-only) + the agreement files they link to
        Route::get('/properties/{property}/applicants', [AdminPropertyApplicationController::class, 'applicants'])
            ->name('admin.properties.applicants');
        Route::get('/applications/{application}/document', [AdminPropertyApplicationController::class, 'document'])
            ->name('admin.applications.document');

        Route::get('/payments', [AdminPaymentController::class, 'index'])
            ->name('admin.payments.index');

        Route::get('/payments/{payment}', [AdminPaymentController::class, 'show'])
            ->name('admin.payments.show');

        Route::get('/payments/{payment}/invoice', [AdminPaymentController::class, 'invoice'])
            ->name('admin.payments.invoice.show');

        //  All Transactions page — income-verification payment detail (separate model/table
        //  from BackgroundCheckPayment above, so it needs its own route to bind correctly)
        // add/update by tanmay das 31-07-26
        Route::get('/payments/income-verification/{payment}', [AdminPaymentController::class, 'showIncomeVerification'])
            ->name('admin.payments.income.show');
        // add/update by tanmay das 11-12-26: criminal record check payment detail
        Route::get('/payments/criminal-record-check/{check}', [\App\Http\Controllers\Admin\CriminalRecordCheckController::class, 'paymentShow'])
            ->name('admin.payments.criminal.show');

        // add/update by tanmay das 11-12-26: Canadian Criminal Record Checks (Credibled) -- list, detail, status refresh,
        // retry a paid check that failed to reach Credibled
        Route::get('/criminal-record-checks', [\App\Http\Controllers\Admin\CriminalRecordCheckController::class, 'index'])
            ->name('admin.criminal_record_checks.index');
        Route::get('/criminal-record-checks/{check}', [\App\Http\Controllers\Admin\CriminalRecordCheckController::class, 'show'])
            ->name('admin.criminal_record_checks.show');
        Route::post('/criminal-record-checks/{check}/refresh', [\App\Http\Controllers\Admin\CriminalRecordCheckController::class, 'refresh'])
            ->name('admin.criminal_record_checks.refresh');
        // add/update by tanmay das 12-12-26: report PDF download (own permission, see AdminAccess)
        Route::get('/criminal-record-checks/{check}/report.pdf', [\App\Http\Controllers\Admin\CriminalRecordCheckController::class, 'pdf'])
            ->name('admin.criminal_record_checks.pdf');
        Route::post('/criminal-record-checks/{check}/retry', [\App\Http\Controllers\Admin\CriminalRecordCheckController::class, 'retry'])
            ->name('admin.criminal_record_checks.retry');

        // add/update by tanmay das 22-12-26: Rent Payment Reports (FrontLobby) -- list, details, admin update
        Route::get('/rent-payment-reports', [\App\Http\Controllers\Admin\RentPaymentReportController::class, 'index'])
            ->name('admin.rent_payment_reports.index');
        Route::get('/rent-payment-reports/{report}', [\App\Http\Controllers\Admin\RentPaymentReportController::class, 'show'])
            ->name('admin.rent_payment_reports.show');
        Route::post('/rent-payment-reports/{report}/update', [\App\Http\Controllers\Admin\RentPaymentReportController::class, 'update'])
            ->name('admin.rent_payment_reports.update');

        Route::get('/users/{user}/ratings', [UserRatingController::class, 'index'])
            ->name('admin.users.ratings.index');

        Route::prefix('banners')->name('admin.banners.')->group(function () {
            Route::get('/',            [BannerController::class, 'index'])->name('index');
            Route::get('/create',      [BannerController::class, 'create'])->name('create');
            Route::post('/',           [BannerController::class, 'store'])->name('store');
            Route::get('/{banner}/edit', [BannerController::class, 'edit'])->name('edit');
            Route::put('/{banner}',    [BannerController::class, 'update'])->name('update');
            Route::delete('/{banner}', [BannerController::class, 'destroy'])->name('destroy');

            // Drag-sort order
            Route::post('/reorder',    [BannerController::class, 'reorder'])->name('reorder');
            Route::patch('/{banner}/show-on-home', [BannerController::class, 'toggleHome'])->name('toggle-home'); // add/update by tanmay das 15-11-26
        });

        // add/update by tanmay das 01-08-26
        // add/update by tanmay das 22-09-26: Helpful → Sample Forms (same controller as the landlord page)
        Route::prefix('sample-forms')->name('admin.sample-forms.')->group(function () {
            Route::get('/', [SampleFormController::class, 'index'])->name('index');
            Route::get('/{form}/view', [SampleFormController::class, 'view'])->name('view');
            Route::get('/{form}/download', [SampleFormController::class, 'download'])->name('download');
        });

        // add/update by tanmay das 12-10-26: admin-only Inverite connection check (no SSH on the server)
        Route::get('/inverite-diagnostics', App\Http\Controllers\Admin\InveriteDiagnosticController::class)->name('admin.inverite-diagnostics');

        Route::prefix('acknowledgement-details')->name('admin.required-documents.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\RequiredDocumentController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\Admin\RequiredDocumentController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\Admin\RequiredDocumentController::class, 'store'])->name('store');
            Route::get('/{requiredDocument}/edit', [App\Http\Controllers\Admin\RequiredDocumentController::class, 'edit'])->name('edit');
            Route::put('/{requiredDocument}', [App\Http\Controllers\Admin\RequiredDocumentController::class, 'update'])->name('update');
            Route::delete('/{requiredDocument}', [App\Http\Controllers\Admin\RequiredDocumentController::class, 'destroy'])->name('destroy');
            Route::post('/reorder', [App\Http\Controllers\Admin\RequiredDocumentController::class, 'reorder'])->name('reorder');
        });

        // add/update by tanmay das 09-10-26: Reference Relations (tenant reference form "Relation" options)
        Route::prefix('reference-relations')->name('admin.relationships.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\RelationshipController::class, 'index'])->name('index');
            Route::post('/', [App\Http\Controllers\Admin\RelationshipController::class, 'store'])->name('store');
            Route::get('/{relationship}/edit', [App\Http\Controllers\Admin\RelationshipController::class, 'edit'])->name('edit');
            Route::put('/{relationship}', [App\Http\Controllers\Admin\RelationshipController::class, 'update'])->name('update');
            Route::delete('/{relationship}', [App\Http\Controllers\Admin\RelationshipController::class, 'destroy'])->name('destroy');
        });

        // add/update by tanmay das 17-08-26: province leasing-form templates, managed from the
        // "Leasing Forms" tab of the acknowledgement-details page above.
        // {slot} is the form slot -- 1 or 2, matching lease_form_1_label / lease_form_2_label.
        Route::prefix('lease-forms')->name('admin.lease-forms.')->group(function () {
            // add/update by tanmay das 17-08-26: inline label editing on the same tab
            Route::post('/{province}/labels', [App\Http\Controllers\Admin\ProvinceLeaseFormController::class, 'labels'])->name('labels');
            // add/update by tanmay das 06-10-26: the generic move-in inspection form (sent on "Finalize Tenant")
            Route::post('/move-in-inspection', [App\Http\Controllers\Admin\ProvinceLeaseFormController::class, 'updateInspection'])->name('inspection.update');
            Route::delete('/move-in-inspection', [App\Http\Controllers\Admin\ProvinceLeaseFormController::class, 'destroyInspection'])->name('inspection.destroy');
            Route::post('/{province}/{slot}', [App\Http\Controllers\Admin\ProvinceLeaseFormController::class, 'update'])
                ->whereIn('slot', ['1', '2'])->name('update');
            Route::delete('/{province}/{slot}', [App\Http\Controllers\Admin\ProvinceLeaseFormController::class, 'destroy'])
                ->whereIn('slot', ['1', '2'])->name('destroy');
        });

        Route::prefix('settings')->name('admin.settings.')->group(function () {
            Route::get('/',  [SettingsController::class, 'edit'])->name('edit');
            Route::post('/', [SettingsController::class, 'update'])->name('update');
            // add/update by tanmay das 12-12-26: Credibled API credentials -- own route = own permission (AdminAccess::MENUS)
            Route::post('/credibled', [SettingsController::class, 'updateCredibled'])->name('credibled.update');
            Route::post('/test-mail', [SettingsController::class, 'sendTestEmail'])->name('test-mail');
            Route::post('/faq-save', [SettingsController::class, 'saveFaq'])->name('save-faq');
            Route::post('/faq/{id}', [SettingsController::class, 'deleteFaq'])->name('delete-faq');
        });

        Route::prefix('sponsors')->name('admin.sponsors.')->group(function () {
            Route::get('/', [SponsorController::class, 'index'])->name('index');
            Route::get('/create', [SponsorController::class, 'create'])->name('create');
            Route::post('/', [SponsorController::class, 'store'])->name('store');
            Route::get('/{sponsor}', [SponsorController::class, 'show'])->name('show');
            Route::get('/{sponsor}/edit', [SponsorController::class, 'edit'])->name('edit');
            Route::put('/{sponsor}', [SponsorController::class, 'update'])->name('update');
            Route::delete('/{sponsor}', [SponsorController::class, 'destroy'])->name('destroy');
            Route::post('/{id}/restore', [SponsorController::class, 'restore'])->name('restore');
        });

        Route::prefix('ads')->name('admin.ads.')->group(function () {
            Route::get('/', [AdController::class, 'index'])->name('index');
            Route::get('/create', [AdController::class, 'create'])->name('create');
            Route::post('/', [AdController::class, 'store'])->name('store');
            Route::get('/{ad}/edit', [AdController::class, 'edit'])->name('edit');
            Route::put('/{ad}', [AdController::class, 'update'])->name('update');
            Route::delete('/{ad}', [AdController::class, 'destroy'])->name('destroy');
            Route::post('/reorder', [AdController::class, 'reorder'])->name('reorder');
            Route::patch('/{ad}/show-on-home', [AdController::class, 'toggleHome'])->name('toggle-home'); // add/update by tanmay das 15-11-26
        });

        // Ticket management
        Route::prefix('tickets')->name('admin.tickets.')->group(function () {
            Route::get('/', [App\Http\Controllers\TicketController::class, 'adminIndex'])->name('index');
            // add/update by tanmay das 23-07-26 - polled by the header "New Landlord Ticket" popup; must stay above the {ticket} wildcard route below
            Route::get('/notifications/latest-landlord', [App\Http\Controllers\TicketController::class, 'latestLandlordTicketNotification'])
                ->name('latestLandlordTicketNotification');
            Route::get('/{ticket}', [App\Http\Controllers\TicketController::class, 'adminShow'])->name('show');
            Route::post('/{ticket}/reply', [App\Http\Controllers\TicketController::class, 'adminReply'])->name('reply');
        });
    });


Route::prefix('complaints')
    ->middleware(['auth', 'admin.panel', 'prevent.back.history']) // add/update by tanmay das 19-10-26: was role:admin -- now role permissions
    ->name('admin.complaints.')->group(function () {

        // Against Landlord/Property
        Route::prefix('landlord')->name('landlord.')->group(function () {
            Route::get('/',                    [AdminLandlordComplaintsController::class, 'index'])->name('index');
            Route::get('/{complaint}',         [AdminLandlordComplaintsController::class, 'show'])->name('show');
            Route::post('/{complaint}/approve', [AdminLandlordComplaintsController::class, 'approve'])->name('approve');
            Route::post('/{complaint}/reject', [AdminLandlordComplaintsController::class, 'reject'])->name('reject');
        });

        // Against Tenants
        Route::prefix('tenant')->name('tenant.')->group(function () {
            Route::get('/',                    [AdminTenantComplaintsController::class, 'index'])->name('index');
            Route::get('/{complaint}',         [AdminTenantComplaintsController::class, 'show'])->name('show');
            Route::post('/{complaint}/approve', [AdminTenantComplaintsController::class, 'approve'])->name('approve');
            Route::post('/{complaint}/reject', [AdminTenantComplaintsController::class, 'reject'])->name('reject');
        });
    });


Route::get('/debug-didit-config', function () {
    return [
        'api_key_set' => !empty(config('services.didit.api_key')),
        'app_id_set' => !empty(config('services.didit.app_id')),
        'webhook_secret_set' => !empty(config('services.didit.webhook_secret')),
        'workflow_id_set' => !empty(config('services.didit.workflow_id')),
        'webhook_url' => route('tenant.kyc.webhook'),
        // add/update by tanmay das 10-10-26: removed 'api_key_prefix' -- this route has no auth and printed part of the Didit API key
        'webhook_enforce' => (bool) config('services.didit.webhook_enforce'),
    ];
});

/*
|--------------------------------------------------------------------------
| Inverite simulator (LOCAL DEVELOPMENT ONLY)
|--------------------------------------------------------------------------
| add/update by tanmay das 21-08-26: stands in for Inverite's hosted bank-login page and
| for the webhook it calls back with the result, so income verification can be exercised
| without credentials and without network access to Inverite.
|
| Registered only when the app is in the 'local' environment, so these paths do not exist
| at all on a deployed server. The controller ALSO re-checks InveriteService::isFake() on
| every action -- two independent guards, because 'complete' flips a verification to
| verified and is deliberately not behind auth (the tenant follows it from an email).
*/
if (app()->environment('local')) {
    Route::prefix('dev/inverite')->name('dev.inverite.')->group(function () {
        Route::get('/{guid}', [App\Http\Controllers\Dev\InveriteSimulatorController::class, 'show'])
            ->name('simulator');

        Route::post('/{guid}/complete', [App\Http\Controllers\Dev\InveriteSimulatorController::class, 'complete'])
            ->name('complete');

        Route::post('/{guid}/fail', [App\Http\Controllers\Dev\InveriteSimulatorController::class, 'fail'])
            ->name('fail');
    });
}
