<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureTenantOnboardingComplete;
use App\Http\Middleware\EnsureTenantProfileApproved;
use App\Http\Middleware\EnsureTenantKycCompleted;
use App\Http\Middleware\EnsureLandlordProfileApproved;
use App\Http\Middleware\EnsureLandlordKycCompleted;
use App\Http\Middleware\EnsureAccountApprovedForTickets;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ✅ Register route middleware aliases here
        $middleware->alias([
            'auth'                 => \Illuminate\Auth\Middleware\Authenticate::class,
            'role'                 => \App\Http\Middleware\RoleMiddleware::class,
            'role.redirect'        => \App\Http\Middleware\RedirectIfAuthenticatedByRole::class,
            'tenant.onboarded'     => EnsureTenantOnboardingComplete::class,
            'tenant.approved'      => EnsureTenantProfileApproved::class,
            'tenant.kyc' => EnsureTenantKycCompleted::class,
            // add/update by tanmay das 30-11-26: landlord approval & KYC gates + shared ticket approval guard
            'landlord.approved'    => EnsureLandlordProfileApproved::class,
            'landlord.kyc'         => EnsureLandlordKycCompleted::class,
            'account.approved'     => EnsureAccountApprovedForTickets::class,
            'prevent.back.history' => \App\Http\Middleware\PreventBackHistory::class,
            // add/update by tanmay das 19-10-26: admin panel guard -- Super Admin everywhere, other system roles only on
            // the routes ticked for them (App\Support\AdminAccess)
            'admin.panel'          => \App\Http\Middleware\AdminPanelAccess::class,
        ]);

        // add/update by tanmay das 01-08-26: applied to every web request (not just a
        // specific route group) so a newly-enabled maintenance mode can't be bypassed by
        // a route someone forgot to tag -- the allow-list lives inside the middleware itself.
        $middleware->web(append: [
            \App\Http\Middleware\CheckMaintenanceMode::class,
            // add/update by tanmay das 24-10-26: queue + scheduler from site traffic (no SSH / cron on the live server)
            \App\Http\Middleware\RunBackgroundTasks::class,
        ]);

        // add/update by tanmay das 04-12-26: Stripe webhooks carry no CSRF token. The except list in
        // app/Http/Middleware/VerifyCsrfToken.php is never used in Laravel 11+ (the framework's own CSRF middleware runs),
        // so every Stripe webhook was rejected with 419. They are verified by their Stripe-Signature instead.
        $middleware->validateCsrfTokens(except: [
            'stripe/webhook/*',
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {

        $schedule->command('income-verification:send-reminders')
            ->dailyAt('09:00');

        $schedule->command('income-verification:expire')
            ->dailyAt('23:55');

        $schedule->command('income-verification:sync')
            ->everyMinute()
            ->withoutOverlapping();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
