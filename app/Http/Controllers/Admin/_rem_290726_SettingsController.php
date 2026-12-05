<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    public function edit()
    {
        $v = fn ($k, $d = null) => Settings::get($k, env($k, $d));

        return view('admin.settings.edit', [
            // General
            'ADMIN_EMAILS'        => $v('ADMIN_EMAILS'),
            'CANLII_KEY'          => $v('CANLII_KEY'),
            'CANLII_INSECURE_SSL' => (bool) $v('CANLII_INSECURE_SSL', false),

            // Mail
            'MAIL_MAILER'         => $v('MAIL_MAILER', 'smtp'),
            'MAIL_HOST'           => $v('MAIL_HOST', 'smtp.gmail.com'),
            'MAIL_PORT'           => (int) $v('MAIL_PORT', 587),
            'MAIL_ENCRYPTION'     => $v('MAIL_ENCRYPTION', 'tls'),
            'MAIL_USERNAME'       => $v('MAIL_USERNAME'),
            'MAIL_PASSWORD'       => $v('MAIL_PASSWORD'),
            'MAIL_FROM_ADDRESS'   => $v('MAIL_FROM_ADDRESS'),
            'MAIL_FROM_NAME'      => $v('MAIL_FROM_NAME', config('app.name')),

            // Stripe
            'STRIPE_PUBLIC_KEY'      => $v('STRIPE_PUBLIC_KEY'),
            'STRIPE_SECRET_KEY'      => $v('STRIPE_SECRET_KEY'),
            'STRIPE_WEBHOOK_SECRET'  => $v('STRIPE_WEBHOOK_SECRET'),
            'STRIPE_CURRENCY'        => $v('STRIPE_CURRENCY', 'cad'),
            'BACKGROUND_CHECK_AMOUNT_CENTS' => (int) $v('BACKGROUND_CHECK_AMOUNT_CENTS', 0),
            'KYC_CHECK_AMOUNT_CENTS' => (int) $v('KYC_CHECK_AMOUNT_CENTS', 0),

            // Tax & Invoice
            'HST_RATE'            => (float) $v('HST_RATE', 0.13),
            'HST_TAX_INCLUSIVE'   => (bool) $v('HST_TAX_INCLUSIVE', true),
            'INVOICE_ISSUER_LINE' => $v('INVOICE_ISSUER_LINE', ''),

            // Branding
            'SITE_LOGO_URL'       => $v('SITE_LOGO_URL'),
            'SITE_FAVICON_URL'    => $v('SITE_FAVICON_URL'),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            // General
            'ADMIN_EMAILS'             => ['nullable', 'string', 'max:2000'],
            'CANLII_KEY'               => ['nullable', 'string', 'max:255'],
            'CANLII_INSECURE_SSL'      => ['nullable', 'boolean'],

            // Mail
            'MAIL_MAILER'              => ['required', 'in:smtp,log,array,sendmail,mailgun,postmark,ses'],
            'MAIL_HOST'                => ['nullable', 'string', 'max:255'],
            'MAIL_PORT'                => ['nullable', 'integer'],
            'MAIL_ENCRYPTION'          => ['nullable', 'in:tls,ssl,null'],
            'MAIL_USERNAME'            => ['nullable', 'string', 'max:255'],
            'MAIL_PASSWORD'            => ['nullable', 'string', 'max:255'],
            'MAIL_FROM_ADDRESS'        => ['nullable', 'email'],
            'MAIL_FROM_NAME'           => ['nullable', 'string', 'max:255'],

            // Stripe
            'STRIPE_PUBLIC_KEY'        => ['nullable', 'string', 'max:255'],
            'STRIPE_SECRET_KEY'        => ['nullable', 'string', 'max:255'],
            'STRIPE_WEBHOOK_SECRET'    => ['nullable', 'string', 'max:255'],
            'STRIPE_CURRENCY'          => ['nullable', 'string', 'max:10'],
            'BACKGROUND_CHECK_AMOUNT_CENTS' => ['nullable', 'integer', 'min:0'],
            'KYC_CHECK_AMOUNT_CENTS' => ['nullable', 'integer', 'min:0'],

            // Tax & Invoice
            'HST_RATE'                 => ['nullable', 'numeric', 'min:0'],
            'HST_TAX_INCLUSIVE'        => ['nullable', 'boolean'],
            'INVOICE_ISSUER_LINE'      => ['nullable', 'string', 'max:5000'],

            // Branding
            // Do NOT use the 'image' rule for svg/ico; just mimes + size
            'SITE_LOGO_FILE'           => ['nullable', 'mimes:png,jpg,jpeg,webp,svg', 'max:4096'],
            'SITE_FAVICON_FILE'        => ['nullable', 'mimes:png,ico', 'max:1024'],
            'remove_logo'              => ['nullable', 'boolean'],
            'remove_favicon'           => ['nullable', 'boolean'],
        ]);

        // Normalize booleans & special values
        $data['CANLII_INSECURE_SSL'] = (bool) ($data['CANLII_INSECURE_SSL'] ?? false);
        $data['HST_TAX_INCLUSIVE']   = (bool) ($data['HST_TAX_INCLUSIVE'] ?? false);
        // 'null' (string) → null for encryption
        if (($data['MAIL_ENCRYPTION'] ?? '') === 'null') {
            $data['MAIL_ENCRYPTION'] = null;
        }

        // Prepare for saving
        $toSave = $data;

        // Branding uploads (ensure public disk is configured & storage link exists)
        $dir = 'branding';

        // Logo
        if (!empty($data['remove_logo'])) {
            $toSave['SITE_LOGO_URL'] = null;
        } elseif ($request->hasFile('SITE_LOGO_FILE')) {
            $file = $request->file('SITE_LOGO_FILE');
            $name = 'logo_' . now()->format('YmdHis') . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs($dir, $name, 'public'); // storage/app/public/branding/...
            $toSave['SITE_LOGO_URL'] = Storage::disk('public')->url($path); // /storage/branding/...
        }

        // Favicon
        if (!empty($data['remove_favicon'])) {
            $toSave['SITE_FAVICON_URL'] = null;
        } elseif ($request->hasFile('SITE_FAVICON_FILE')) {
            $file = $request->file('SITE_FAVICON_FILE');
            $name = 'favicon_' . now()->format('YmdHis') . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs($dir, $name, 'public');
            $toSave['SITE_FAVICON_URL'] = Storage::disk('public')->url($path);
        }

        // File keys are not persisted as strings
        unset(
            $toSave['SITE_LOGO_FILE'],
            $toSave['SITE_FAVICON_FILE'],
            $toSave['remove_logo'],
            $toSave['remove_favicon']
        );

        // Persist to DB
        Settings::put($toSave);

        // Apply to runtime config (no manual provider boot)
        $this->applyRuntimeConfig($toSave);

        // Clear caches to avoid stale config/views/routes (optional but helpful)
        try {
            \Artisan::call('optimize:clear');
        } catch (\Throwable $e) {
            // ignore – not fatal
        }

        return back()->with('success', 'Settings updated.');
    }

    public function sendTestEmail(Request $request)
    {
        $to = $request->user()->email;
        try {
            Mail::raw('Test email from AssuredRent settings screen.', function ($m) use ($to) {
                $m->to($to)->subject('Test Email — AssuredRent');
            });
            return back()->with('success', 'Test email sent to ' . $to);
        } catch (\Throwable $e) {
            return back()->with('error', 'Failed to send: ' . $e->getMessage());
        }
    }

    /**
     * Apply only the changed settings to the current process' config.
     * Avoids manually booting service providers.
     */
    private function applyRuntimeConfig(array $kv): void
    {
        // Mail
        $mailDriver = $kv['MAIL_MAILER']           ?? Settings::get('MAIL_MAILER', env('MAIL_MAILER', 'smtp'));
        $mailHost   = $kv['MAIL_HOST']             ?? Settings::get('MAIL_HOST', env('MAIL_HOST', 'smtp.gmail.com'));
        $mailPort   = (int) ($kv['MAIL_PORT']      ?? Settings::get('MAIL_PORT', env('MAIL_PORT', 587)));
        $mailEnc    = $kv['MAIL_ENCRYPTION']       ?? Settings::get('MAIL_ENCRYPTION', env('MAIL_ENCRYPTION', 'tls'));
        $mailUser   = $kv['MAIL_USERNAME']         ?? Settings::get('MAIL_USERNAME', env('MAIL_USERNAME'));
        $mailPass   = $kv['MAIL_PASSWORD']         ?? Settings::get('MAIL_PASSWORD', env('MAIL_PASSWORD'));
        $fromAddr   = $kv['MAIL_FROM_ADDRESS']     ?? Settings::get('MAIL_FROM_ADDRESS', env('MAIL_FROM_ADDRESS'));
        $fromName   = $kv['MAIL_FROM_NAME']        ?? Settings::get('MAIL_FROM_NAME', env('MAIL_FROM_NAME', config('app.name')));

        // CANLII & Admin emails
        $canliiKey  = $kv['CANLII_KEY']            ?? Settings::get('CANLII_KEY', env('CANLII_KEY'));
        $canliiSSL  = (bool) ($kv['CANLII_INSECURE_SSL'] ?? Settings::get('CANLII_INSECURE_SSL', env('CANLII_INSECURE_SSL', false)));
        $adminEmails= $kv['ADMIN_EMAILS']          ?? Settings::get('ADMIN_EMAILS', env('ADMIN_EMAILS', ''));

        // Stripe
        $stripeKey     = $kv['STRIPE_PUBLIC_KEY']  ?? Settings::get('STRIPE_PUBLIC_KEY', env('STRIPE_PUBLIC_KEY'));
        $stripeSecret  = $kv['STRIPE_SECRET_KEY']  ?? Settings::get('STRIPE_SECRET_KEY', env('STRIPE_SECRET_KEY'));
        $stripeWH      = $kv['STRIPE_WEBHOOK_SECRET'] ?? Settings::get('STRIPE_WEBHOOK_SECRET', env('STRIPE_WEBHOOK_SECRET'));
        $stripeCurrency= $kv['STRIPE_CURRENCY']    ?? Settings::get('STRIPE_CURRENCY', env('STRIPE_CURRENCY', 'cad'));
        $bgAmountCents = (int) ($kv['BACKGROUND_CHECK_AMOUNT_CENTS'] ?? Settings::get('BACKGROUND_CHECK_AMOUNT_CENTS', env('BACKGROUND_CHECK_AMOUNT_CENTS', 0)));
        $kycAmountCents = (int) ($kv['KYC_CHECK_AMOUNT_CENTS'] ?? Settings::get('KYC_CHECK_AMOUNT_CENTS', env('KYC_CHECK_AMOUNT_CENTS', 0)));

        // Tax & invoice
        $hstRate       = (float) ($kv['HST_RATE']          ?? Settings::get('HST_RATE', env('HST_RATE', 0.0)));
        $hstInclusive  = (bool)  ($kv['HST_TAX_INCLUSIVE'] ?? Settings::get('HST_TAX_INCLUSIVE', env('HST_TAX_INCLUSIVE', false)));
        $invoiceLine   = $kv['INVOICE_ISSUER_LINE']        ?? Settings::get('INVOICE_ISSUER_LINE', env('INVOICE_ISSUER_LINE', ''));

        // Branding
        $logoUrl       = $kv['SITE_LOGO_URL']     ?? Settings::get('SITE_LOGO_URL', null);
        $faviconUrl    = $kv['SITE_FAVICON_URL']  ?? Settings::get('SITE_FAVICON_URL', null);

        config([
            // Mailer
            'mail.default'                         => $mailDriver,
            'mail.from.address'                    => $fromAddr,
            'mail.from.name'                       => $fromName,
            'mail.mailers.smtp.host'               => $mailHost,
            'mail.mailers.smtp.port'               => $mailPort,
            'mail.mailers.smtp.encryption'         => $mailEnc,
            'mail.mailers.smtp.username'           => $mailUser,
            'mail.mailers.smtp.password'           => $mailPass,

            // CANLII + Admin emails
            'assured.canlii.key'                   => $canliiKey,
            'assured.canlii.insecure_ssl'          => $canliiSSL,
            'assured.admin_emails'                 => $adminEmails,

            // Stripe
            'services.stripe.key'                  => $stripeKey,
            'services.stripe.secret'               => $stripeSecret,
            'assured.stripe.webhook_secret'        => $stripeWH,
            'assured.stripe.currency'              => $stripeCurrency,
            'assured.bg.amount_cents'              => $bgAmountCents,
            'assured.kyc.amount_cents'              => $kycAmountCents,

            // Tax & invoice
            'assured.tax.hst_rate'                 => $hstRate,
            'assured.tax.hst_inclusive'            => $hstInclusive,
            'assured.invoice.issuer_line'          => $invoiceLine,

            // Branding
            'assured.brand.logo_url'               => $logoUrl,
            'assured.brand.favicon_url'            => $faviconUrl,
        ]);
    }
}
