<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Pagination\Paginator;
use App\Support\Settings;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {


        Schema::defaultStringLength(191);
        Paginator::useBootstrapFour();

        // add/update by tanmay das 07-10-26: the public landlord-reference page's POSTs (submit / resend / verify / edit).
        // Keyed per IP *and* per route: plain throttle:N,1 shares one counter per IP across every throttled route,
        // so a landlord reloading the page a few times would have hit 429 before entering the code.
        RateLimiter::for('landlord-reference', function (Request $request) {
            return Limit::perMinute(10)->by($request->ip() . '|' . optional($request->route())->getName());
        });

        if (app()->runningUnitTests()) {
            return;
        }

        // MAIL
        $mailDriver = Settings::get('MAIL_MAILER', env('MAIL_MAILER', 'smtp'));

        // BRANDING (logo & favicon)
        $logoUrl   = Settings::get('SITE_LOGO_URL', null);
        $faviconUrl = Settings::get('SITE_FAVICON_URL', null);

        config([
            // Mailer
            'mail.default'                         => $mailDriver,
            'mail.from.address'                    => Settings::get('MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS')),
            'mail.from.name'                       => Settings::get('MAIL_FROM_NAME', env('MAIL_FROM_NAME', config('app.name'))),
            'mail.mailers.smtp.host'               => Settings::get('MAIL_HOST', env('MAIL_HOST', 'smtp.gmail.com')),
            'mail.mailers.smtp.port'               => (int) Settings::get('MAIL_PORT', env('MAIL_PORT', 587)),
            'mail.mailers.smtp.encryption'         => Settings::get('MAIL_ENCRYPTION', env('MAIL_ENCRYPTION', 'tls')),
            'mail.mailers.smtp.username'           => Settings::get('MAIL_USERNAME', env('MAIL_USERNAME')),
            'mail.mailers.smtp.password'           => Settings::get('MAIL_PASSWORD', env('MAIL_PASSWORD')),

            // CANLII + Admin emails
            'assured.canlii.key'                   => Settings::get('CANLII_KEY', env('CANLII_KEY')),
            'assured.canlii.insecure_ssl'          => filter_var(Settings::get('CANLII_INSECURE_SSL', env('CANLII_INSECURE_SSL', false)), FILTER_VALIDATE_BOOL),
            'assured.admin_emails'                 => Settings::get('ADMIN_EMAILS', env('ADMIN_EMAILS', '')),

            // Stripe
            'services.stripe.key'                  => Settings::get('STRIPE_PUBLIC_KEY', env('STRIPE_PUBLIC_KEY')),
            'services.stripe.secret'               => Settings::get('STRIPE_SECRET_KEY', env('STRIPE_SECRET_KEY')),
            'assured.stripe.webhook_secret'        => Settings::get('STRIPE_WEBHOOK_SECRET', env('STRIPE_WEBHOOK_SECRET')),
            'assured.stripe.currency'              => Settings::get('STRIPE_CURRENCY', env('STRIPE_CURRENCY', 'cad')),
            'assured.bg.amount_cents'              => (int) Settings::get('BACKGROUND_CHECK_AMOUNT_CENTS', env('BACKGROUND_CHECK_AMOUNT_CENTS', 0)),

            // Tax & Invoice
            'assured.tax.hst_rate'                 => (float) Settings::get('HST_RATE', env('HST_RATE', 0.0)),
            'assured.tax.hst_inclusive'            => filter_var(Settings::get('HST_TAX_INCLUSIVE', env('HST_TAX_INCLUSIVE', false)), FILTER_VALIDATE_BOOL),
            'assured.invoice.issuer_line'          => Settings::get('INVOICE_ISSUER_LINE', env('INVOICE_ISSUER_LINE', '')),

            // Branding (you can read these in layouts)
            'assured.brand.logo_url'               => $logoUrl,
            'assured.brand.favicon_url'            => $faviconUrl,
            'assured.brand.whatsapp_number'        => Settings::get('SOCIAL_WHATSAPP_NUMBER', ''),
        ]);

        // add/update by tanmay das 12-12-26: Credibled credentials from admin/settings, falling back to the .env values
        // already loaded into config/services.php (read from config, not env(), so it also works with config:cache)
        config(Settings::credibledConfig([
            'env'            => config('services.credibled.env'),
            'base_url'       => config('services.credibled.base_url'),
            'api_key'        => config('services.credibled.api_key'),
            'webhook_secret' => config('services.credibled.webhook_secret'),
        ]));
    }
}
