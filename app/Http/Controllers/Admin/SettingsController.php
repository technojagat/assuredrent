<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CanadaTaxRate;
use App\Support\AdminAccess; // add/update by tanmay das 12-12-26
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SettingsController extends Controller
{
    // add/update by tanmay das 11-12-26: Canadian Criminal Record Check amounts (see App\Models\CriminalRecordCheck)
    private const CRC_FEE_KEYS = [
        'CRC_BASIC_AMOUNT_CENTS',
        'CRC_ENHANCED_AMOUNT_CENTS',
        'CRC_BASIC_CREDIBLED_COST_CENTS',
        'CRC_ENHANCED_CREDIBLED_COST_CENTS',
    ];

    // add/update by tanmay das 12-12-26: Credibled secrets (encrypted, see Settings::secretKeys()), each with a "clear" checkbox
    private const CREDIBLED_SECRET_KEYS = [
        'CREDIBLED_API_KEY',
        'CREDIBLED_WEBHOOK_SECRET',
    ];

    public function edit()
    {
        $v = fn ($k, $d = null) => Settings::get($k, env($k, $d));

        return view('admin.settings.edit', [
            // General
            'ADMIN_EMAILS'        => $v('ADMIN_EMAILS'),
            // add/update by tanmay das 01-08-26
            'CONTACT_FORM_EMAIL'  => $v('CONTACT_FORM_EMAIL', 'contactus@assuredrent.com'),
            'SUPPORT_EMAIL'       => $v('SUPPORT_EMAIL'),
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
            // add/update by tanmay das 31-07-26: stored value stays cents (everything downstream —
            // Stripe unit_amount, etc. — expects cents), but the form now shows/accepts dollars
            // (e.g. 999 cents displays as "9.99"); see update() for the reverse conversion.
            'BACKGROUND_CHECK_AMOUNT_CENTS' => number_format(((int) $v('BACKGROUND_CHECK_AMOUNT_CENTS', 0)) / 100, 2, '.', ''),
            'KYC_CHECK_AMOUNT_CENTS' => number_format(((int) $v('KYC_CHECK_AMOUNT_CENTS', 0)) / 100, 2, '.', ''),
            // add/update by tanmay das 21-08-26: dedicated income-verification fee. Same
            // cents-stored / dollars-displayed treatment as the two above.
            'INCOME_VERIFICATION_AMOUNT_CENTS' => number_format(((int) $v('INCOME_VERIFICATION_AMOUNT_CENTS', 0)) / 100, 2, '.', ''),
            // add/update by tanmay das 11-12-26: Canadian Criminal Record Check -- AssuredRent prices (charged to the
            // landlord) and the Credibled cost (internal, records only). Cents stored, dollars shown.
            'crcFees' => collect(self::CRC_FEE_KEYS)->mapWithKeys(fn ($k) => [$k => number_format(((int) $v($k, 0)) / 100, 2, '.', '')])->all(),
            // add/update by tanmay das 22-12-26: Rent Payment Reporting (FrontLobby) fee, cents stored, dollars shown
            'RENT_REPORTING_AMOUNT_CENTS' => number_format(((int) $v('RENT_REPORTING_AMOUNT_CENTS', 0)) / 100, 2, '.', ''),
            // add/update by tanmay das 22-12-26: days after the rent due date before an unreported month is recorded as paid
            'RENT_REPORTING_GRACE_DAYS' => \App\Services\RentPaymentScheduleService::graceDays(),

            // add/update by tanmay das 12-12-26: Credibled credentials, only for roles with their own permission
            ...$this->credibledViewData(),

            // Tax & Invoice
            'HST_RATE'            => (float) $v('HST_RATE', 0.13),
            'HST_TAX_INCLUSIVE'   => (bool) $v('HST_TAX_INCLUSIVE', true),
            'INVOICE_ISSUER_LINE' => $v('INVOICE_ISSUER_LINE', ''),

            // Branding
            'SITE_LOGO_URL'       => $v('SITE_LOGO_URL'),
            'SITE_FAVICON_URL'    => $v('SITE_FAVICON_URL'),

            // add/update by tanmay das 01-08-26: social links shown in the shared admin
            // footer partial (layouts/partials/footer.blade.php)
            'SOCIAL_FACEBOOK_URL'  => $v('SOCIAL_FACEBOOK_URL', '#'),
            'SOCIAL_LINKEDIN_URL'  => $v('SOCIAL_LINKEDIN_URL', '#'),
            'SOCIAL_TWITTER_URL'   => $v('SOCIAL_TWITTER_URL', '#'),
            'SOCIAL_INSTAGRAM_URL' => $v('SOCIAL_INSTAGRAM_URL', '#'),
            'SOCIAL_YOUTUBE_URL'   => $v('SOCIAL_YOUTUBE_URL', '#'),
            'SOCIAL_WHATSAPP_NUMBER' => $v('SOCIAL_WHATSAPP_NUMBER', ''),

            // add/update by tanmay das 01-08-26: site-wide maintenance mode
            // (App\Http\Middleware\CheckMaintenanceMode, applied to every web request)
            'MAINTENANCE_MODE'    => (bool) $v('MAINTENANCE_MODE', false),
            'MAINTENANCE_MESSAGE' => $v('MAINTENANCE_MESSAGE', "We're currently performing scheduled maintenance. We'll be back online shortly. Thank you for your patience."),

            // add/update by tanmay das 25-09-26: tenant step 3 credit score -- the scale it is out of, and the
            // bureaus a tenant can pick (one per line)
            'CREDIT_SCORE_MAX'       => Settings::creditScoreMax(),
            'CREDIT_SCORE_PROVIDERS' => implode("\n", Settings::creditScoreProviders()),

            // add/update by tanmay das 19-10-26: months after the final move-in date before ratings/complaints open
            'FEEDBACK_WAIT_MONTHS'   => Settings::feedbackWaitMonths(),

            // add/update by tanmay das 29-07-26: read-only "Tax Rates" tab, view only
            // (canada_tax_rates is reference data, edited via DB/migration, not this form).
            'taxRates'            => CanadaTaxRate::orderBy('province_territory')->get(),

            // Chatbot FAQs
            'chatbotFaqs'         => \App\Models\ChatbotFaq::orderBy('category')->paginate(10),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            // General
            'ADMIN_EMAILS'             => ['nullable', 'string', 'max:2000'],
            // add/update by tanmay das 01-08-26
            'CONTACT_FORM_EMAIL'       => ['nullable', 'email', 'max:255'],
            'SUPPORT_EMAIL'            => ['nullable', 'email', 'max:255'],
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
            // add/update by tanmay das 31-07-26: form now takes dollars (e.g. "9.99"), not raw cents
            'BACKGROUND_CHECK_AMOUNT_CENTS' => ['nullable', 'numeric', 'min:0'],
            'KYC_CHECK_AMOUNT_CENTS' => ['nullable', 'numeric', 'min:0'],
            'INCOME_VERIFICATION_AMOUNT_CENTS' => ['nullable', 'numeric', 'min:0'],
            // add/update by tanmay das 11-12-26: criminal record check prices / costs (dollars)
            'CRC_BASIC_AMOUNT_CENTS'            => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'CRC_ENHANCED_AMOUNT_CENTS'         => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'CRC_BASIC_CREDIBLED_COST_CENTS'    => ['nullable', 'numeric', 'min:0', 'max:100000'],
            'CRC_ENHANCED_CREDIBLED_COST_CENTS' => ['nullable', 'numeric', 'min:0', 'max:100000'],
            // add/update by tanmay das 22-12-26: rent payment reporting fee (dollars)
            'RENT_REPORTING_AMOUNT_CENTS'       => ['nullable', 'numeric', 'min:0', 'max:100000'],
            // add/update by tanmay das 22-12-26: rent payment reporting grace period (days)
            'RENT_REPORTING_GRACE_DAYS'         => ['nullable', 'integer', 'min:0', 'max:60'],

            // Tax & Invoice
            'HST_RATE'                 => ['nullable', 'numeric', 'min:0'],
            'HST_TAX_INCLUSIVE'        => ['nullable', 'boolean'],
            'INVOICE_ISSUER_LINE'      => ['nullable', 'string', 'max:5000'],

            // Branding
            // Do NOT use the 'image' rule for svg/ico; just mimes + size
            'SITE_LOGO_FILE'           => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'], // add/update by tanmay das 01-11-26: no SVG (can carry script)
            'SITE_FAVICON_FILE'        => ['nullable', 'file', 'mimes:png,ico', 'max:512'],
            'remove_logo'              => ['nullable', 'boolean'],
            'remove_favicon'           => ['nullable', 'boolean'],

            // add/update by tanmay das 01-08-26: social links shown in the shared admin
            // footer partial. Not validated as 'url' since the default placeholder is "#".
            'SOCIAL_FACEBOOK_URL'      => ['nullable', 'string', 'max:255'],
            'SOCIAL_LINKEDIN_URL'      => ['nullable', 'string', 'max:255'],
            'SOCIAL_TWITTER_URL'       => ['nullable', 'string', 'max:255'],
            'SOCIAL_INSTAGRAM_URL'     => ['nullable', 'string', 'max:255'],
            'SOCIAL_YOUTUBE_URL'       => ['nullable', 'string', 'max:255'],
            'SOCIAL_WHATSAPP_NUMBER'   => ['nullable', 'string', 'max:255'],

            // add/update by tanmay das 01-08-26: site-wide maintenance mode toggle
            'MAINTENANCE_MODE'         => ['nullable', 'boolean'],
            'MAINTENANCE_MESSAGE'      => ['nullable', 'string', 'max:2000'],

            // add/update by tanmay das 25-09-26: tenant step 3 credit score
            'CREDIT_SCORE_MAX'         => ['required', 'integer', 'min:1', 'max:65535'],
            'CREDIT_SCORE_PROVIDERS'   => ['required', 'string', 'max:5000'],

            // add/update by tanmay das 19-10-26: ratings/complaints waiting period
            'FEEDBACK_WAIT_MONTHS'     => ['required', 'integer', 'min:0', 'max:60'],

            // Chatbot FAQ Import
            'faq_import_file'          => ['nullable', 'file', 'mimes:csv,txt'],
        ], [], [
            // add/update by tanmay das 25-09-26: readable names -- the default splits an upper-case key letter by letter
            'CREDIT_SCORE_MAX'         => 'Maximum Credit Score',
            'CREDIT_SCORE_PROVIDERS'   => 'Credit Score Companies',
            'FEEDBACK_WAIT_MONTHS'     => 'Waiting period (months)',
        ]);

        if ($request->hasFile('faq_import_file')) {
            $file = $request->file('faq_import_file');
            $handle = fopen($file->getRealPath(), "r");
            $header = true;
            $count = 0;
            while (($row = fgetcsv($handle, 10000, ",")) !== FALSE) {
                if ($header) { $header = false; continue; }
                if (count($row) < 3) continue; // skip invalid rows
                
                \App\Models\ChatbotFaq::updateOrCreate([
                    'question' => trim($row[1]),
                ], [
                    'category' => trim($row[0]),
                    'answer' => trim($row[2]),
                    'keywords' => isset($row[3]) ? explode(',', trim($row[3])) : [],
                    'is_active' => true,
                ]);
                $count++;
            }
            fclose($handle);
            return back()->with('success', "Settings updated and $count FAQs imported successfully.");
        }

        // Normalize booleans & special values
        $data['CANLII_INSECURE_SSL'] = (bool) ($data['CANLII_INSECURE_SSL'] ?? false);
        $data['HST_TAX_INCLUSIVE']   = (bool) ($data['HST_TAX_INCLUSIVE'] ?? false);
        $data['MAINTENANCE_MODE']    = (bool) ($data['MAINTENANCE_MODE'] ?? false);
        // add/update by tanmay das 25-09-26: one bureau per line, trimmed, blanks/duplicates dropped
        if (isset($data['CREDIT_SCORE_PROVIDERS'])) {
            $data['CREDIT_SCORE_PROVIDERS'] = collect(preg_split('/\r\n|\r|\n/', $data['CREDIT_SCORE_PROVIDERS']))
                ->map(fn ($line) => trim($line))->filter()->unique(fn ($line) => strtolower($line))->implode("\n");
        }
        // 'null' (string) → null for encryption
        if (($data['MAIL_ENCRYPTION'] ?? '') === 'null') {
            $data['MAIL_ENCRYPTION'] = null;
        }

        // add/update by tanmay das 31-07-26: form collects dollars ("9.99") — convert back to
        // the integer cents that Settings/Stripe/CanadaTaxService expect everywhere else.
        if (array_key_exists('BACKGROUND_CHECK_AMOUNT_CENTS', $data) && $data['BACKGROUND_CHECK_AMOUNT_CENTS'] !== null) {
            $data['BACKGROUND_CHECK_AMOUNT_CENTS'] = (int) round(((float) $data['BACKGROUND_CHECK_AMOUNT_CENTS']) * 100);
        }
        if (array_key_exists('KYC_CHECK_AMOUNT_CENTS', $data) && $data['KYC_CHECK_AMOUNT_CENTS'] !== null) {
            $data['KYC_CHECK_AMOUNT_CENTS'] = (int) round(((float) $data['KYC_CHECK_AMOUNT_CENTS']) * 100);
        }
        if (array_key_exists('INCOME_VERIFICATION_AMOUNT_CENTS', $data) && $data['INCOME_VERIFICATION_AMOUNT_CENTS'] !== null) {
            $data['INCOME_VERIFICATION_AMOUNT_CENTS'] = (int) round(((float) $data['INCOME_VERIFICATION_AMOUNT_CENTS']) * 100);
        }
        // add/update by tanmay das 11-12-26: criminal record check prices / costs, dollars -> cents
        // add/update by tanmay das 22-12-26: rent payment reporting fee converted the same way
        foreach ([...self::CRC_FEE_KEYS, 'RENT_REPORTING_AMOUNT_CENTS'] as $crcKey) {
            if (array_key_exists($crcKey, $data) && $data[$crcKey] !== null) {
                $data[$crcKey] = (int) round(((float) $data[$crcKey]) * 100);
            }
        }

        // Prepare for saving
        $toSave = $data;

        // add/update by tanmay das 01-11-26: branding uploads go to public/upload/branding and the setting
        // holds the public-relative path (rendered with asset('public/'.$path), like every other upload here).
        // The old "storage/branding" URL needed a storage symlink this install doesn't serve.
        foreach ([
            'SITE_LOGO_URL'    => ['file' => 'SITE_LOGO_FILE',    'remove' => 'remove_logo',    'prefix' => 'logo'],
            'SITE_FAVICON_URL' => ['file' => 'SITE_FAVICON_FILE', 'remove' => 'remove_favicon', 'prefix' => 'favicon'],
        ] as $key => $cfg) {
            $old = Settings::brandingPath($key);
            if ($request->hasFile($cfg['file'])) {
                $file = $request->file($cfg['file']);
                $ext  = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
                $name = $cfg['prefix'] . '_' . now()->format('YmdHis') . '_' . Str::random(6) . '.' . $ext;
                $file->move(public_path('upload/branding'), $name);
                $toSave[$key] = 'upload/branding/' . $name;
            } elseif (!empty($data[$cfg['remove']])) {
                $toSave[$key] = null;
            } else {
                continue;
            }
            if ($old) {
                @unlink(public_path($old));
            }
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

        // add/update by tanmay das 01-11-26: a logo/favicon change returns to that tab
        if ($request->hasFile('SITE_LOGO_FILE') || $request->hasFile('SITE_FAVICON_FILE') || !empty($data['remove_logo']) || !empty($data['remove_favicon'])) {
            return redirect()->route('admin.settings.edit', ['tab' => 'branding'])->with('success', 'Settings updated.');
        }
        return back()->with('success', 'Settings updated.');
    }

    /**
     * add/update by tanmay das 12-12-26: Credibled API credentials (Credibled API tab). Its own route
     * (admin.settings.credibled.update) so it is its own permission on the role editor; update() never touches these keys.
     *
     * A blank secret field keeps the saved value (the page never shows it); the "clear" checkbox removes it so the .env
     * value is used again. Blank environment / base URL are saved as blank, which also means "use .env"
     * (see Settings::credibledConfig()).
     */
    public function updateCredibled(Request $request)
    {
        $data = $request->validate([
            'CREDIBLED_ENV'                  => ['nullable', 'in:sandbox,production'],
            'CREDIBLED_BASE_URL'             => ['nullable', 'url', 'max:255'],
            'CREDIBLED_API_KEY'              => ['nullable', 'string', 'max:255'],
            'CREDIBLED_WEBHOOK_SECRET'       => ['nullable', 'string', 'max:255'],
            'clear_CREDIBLED_API_KEY'        => ['nullable', 'boolean'],
            'clear_CREDIBLED_WEBHOOK_SECRET' => ['nullable', 'boolean'],
        ], [], [
            'CREDIBLED_ENV'            => 'Environment',
            'CREDIBLED_BASE_URL'       => 'API Base URL',
            'CREDIBLED_API_KEY'        => 'API Key',
            'CREDIBLED_WEBHOOK_SECRET' => 'Webhook Secret',
        ]);

        $toSave = [
            'CREDIBLED_ENV'      => (string) ($data['CREDIBLED_ENV'] ?? ''),
            'CREDIBLED_BASE_URL' => trim((string) ($data['CREDIBLED_BASE_URL'] ?? '')),
        ];
        foreach (self::CREDIBLED_SECRET_KEYS as $secretKey) {
            $typed = trim((string) ($data[$secretKey] ?? ''));
            if (!empty($data['clear_' . $secretKey])) {
                $toSave[$secretKey] = null;
            } elseif ($typed !== '') {
                $toSave[$secretKey] = $typed;
            }
        }

        Settings::put($toSave);

        // runtime config for the rest of this request, .env as fallback (same as AppServiceProvider::boot())
        config(Settings::credibledConfig([
            'env'            => env('CREDIBLED_ENV', 'sandbox'),
            'base_url'       => env('CREDIBLED_BASE_URL', 'https://api.credibled.com/api/external/v1/'),
            'api_key'        => env('CREDIBLED_API_KEY'),
            'webhook_secret' => env('CREDIBLED_WEBHOOK_SECRET'),
        ]));

        try {
            \Artisan::call('optimize:clear');
        } catch (\Throwable $e) {
            // ignore – not fatal
        }

        return redirect()->route('admin.settings.edit', ['tab' => 'credibled'])->with('success', 'Credibled settings updated.');
    }

    /**
     * add/update by tanmay das 12-12-26: values for the Credibled API tab -- empty unless the user has its permission.
     * Only values saved in settings are shown (blank = the .env value is used); the secrets are never sent to the page,
     * only whether one is saved.
     */
    private function credibledViewData(): array
    {
        if (!AdminAccess::can('admin.settings.credibled.update')) {
            return ['canCredibled' => false];
        }

        return [
            'canCredibled'           => true,
            'CREDIBLED_ENV'          => (string) Settings::get('CREDIBLED_ENV', ''),
            'CREDIBLED_BASE_URL'     => (string) Settings::get('CREDIBLED_BASE_URL', ''),
            'credibledActiveEnv'     => config('services.credibled.env'),
            'credibledActiveBaseUrl' => config('services.credibled.base_url'),
            'credibledSecretSaved'   => collect(self::CREDIBLED_SECRET_KEYS)
                ->mapWithKeys(fn ($k) => [$k => trim((string) Settings::get($k, '')) !== ''])->all(),
        ];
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

    public function saveFaq(Request $request)
    {
        $data = $request->validate([
            'faq_id' => 'nullable|exists:chatbot_faqs,id',
            'category' => 'required|string|max:255',
            'question' => 'required|string',
            'answer' => 'required|string',
            'keywords' => 'nullable|string'
        ]);

        $keywords = $data['keywords'] ? array_map('trim', explode(',', $data['keywords'])) : [];

        if (!empty($data['faq_id'])) {
            $faq = \App\Models\ChatbotFaq::findOrFail($data['faq_id']);
            $faq->update([
                'category' => $data['category'],
                'question' => $data['question'],
                'answer' => $data['answer'],
                'keywords' => $keywords
            ]);
            $msg = 'FAQ updated successfully.';
        } else {
            \App\Models\ChatbotFaq::create([
                'category' => $data['category'],
                'question' => $data['question'],
                'answer' => $data['answer'],
                'keywords' => $keywords,
                'is_active' => true
            ]);
            $msg = 'FAQ added successfully.';
        }

        // We redirect back to the faqs tab
        return redirect(route('admin.settings.edit') . '?tab=faqs')->with('success', $msg);
    }

    public function deleteFaq($id)
    {
        $faq = \App\Models\ChatbotFaq::findOrFail($id);
        $faq->delete();
        return response()->json(['success' => true]);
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
        $ivAmountCents = (int) ($kv['INCOME_VERIFICATION_AMOUNT_CENTS'] ?? Settings::get('INCOME_VERIFICATION_AMOUNT_CENTS', env('INCOME_VERIFICATION_AMOUNT_CENTS', 0)));

        // Tax & invoice
        $hstRate       = (float) ($kv['HST_RATE']          ?? Settings::get('HST_RATE', env('HST_RATE', 0.0)));
        $hstInclusive  = (bool)  ($kv['HST_TAX_INCLUSIVE'] ?? Settings::get('HST_TAX_INCLUSIVE', env('HST_TAX_INCLUSIVE', false)));
        $invoiceLine   = $kv['INVOICE_ISSUER_LINE']        ?? Settings::get('INVOICE_ISSUER_LINE', env('INVOICE_ISSUER_LINE', ''));

        // Branding
        $logoUrl       = $kv['SITE_LOGO_URL']     ?? Settings::get('SITE_LOGO_URL', null);
        $faviconUrl    = $kv['SITE_FAVICON_URL']  ?? Settings::get('SITE_FAVICON_URL', null);
        $whatsappNum   = $kv['SOCIAL_WHATSAPP_NUMBER'] ?? Settings::get('SOCIAL_WHATSAPP_NUMBER', '');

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
            'assured.income_verification.amount_cents' => $ivAmountCents,

            // Tax & invoice
            'assured.tax.hst_rate'                 => $hstRate,
            'assured.tax.hst_inclusive'            => $hstInclusive,
            'assured.invoice.issuer_line'          => $invoiceLine,

            // Branding
            'assured.brand.logo_url'               => $logoUrl,
            'assured.brand.favicon_url'            => $faviconUrl,
            'assured.brand.whatsapp_number'        => $whatsappNum,
        ]);
    }
}
