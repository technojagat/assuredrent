<?php

// add/update by tanmay das 15-08-26: Inverite API host+version, sandbox by default.
// Switch to https://live.inverite.com/api/v2 via INVERITE_BASE_URL when going live.
$inveriteBase = rtrim(env('INVERITE_BASE_URL', 'https://sandbox.inverite.com/api/v2'), '/');

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'canlii' => [
        'base' => env('CANLII_BASE', 'https://api.canlii.org/v1'),
        'key'  => env('CANLII_KEY'),
        // set to true only in local to work around cURL 60
        'insecure_local_ssl' => env('CANLII_INSECURE_SSL', false),
    ],

    'didit' => [
        'api_key' => env('DIDIT_API_KEY'),
        'app_id' => env('DIDIT_APP_ID'),
        'webhook_secret' => env('DIDIT_WEBHOOK_SECRET'),
        'workflow_id' => env('DIDIT_WORKFLOW_ID'), // Your KYC workflow ID
        // add/update by tanmay das 10-10-26: false = log a bad webhook signature but still process
        // it (rollout mode); true = reject it with 401. Switch to true once the logs show
        // "Didit webhook signature OK" for real webhooks.
        'webhook_enforce' => env('DIDIT_WEBHOOK_ENFORCE', false),
    ],

    'canadapost' => [
        'key' => env('CANADA_POST_API_KEY'),
    ],

    // add/update by tanmay das 15-08-26: this block was missing entirely, so every
    // config('services.inverite.*') read returned null — createVerification() then
    // called Http::post(null, ...) and threw a TypeError.
    'inverite' => [
        // add/update by tanmay das 21-08-26: local-only offline mode. When true AND the app
        // is running in the 'local' environment, InveriteService returns canned responses
        // instead of calling Inverite, so the income-verification flow can be exercised
        // without credentials. Never has any effect outside 'local' -- see InveriteService::isFake().
        'fake'           => env('INVERITE_FAKE', false),
        'site_id'        => env('INVERITE_SITE_ID'),
        'token'          => env('INVERITE_TOKEN'),
        // Used to HMAC-verify the incoming webhook signature (X-Mac-Signature).
        'legacytoken'    => env('INVERITE_LEGACY_TOKEN'),
        'webhook_secret' => env('INVERITE_WEBHOOK_SECRET'),
        'create_url'     => $inveriteBase.'/create',
        'fetch_url'      => $inveriteBase.'/fetch',
    ],

    'assuredrent_ai' => [
        'provider' => env('ASSUREDRENT_AI_PROVIDER', 'openrouter'),
        'timeout' => (int) env('ASSUREDRENT_AI_TIMEOUT', 25),
        'openrouter' => [
            'key' => env('OPENROUTER_API_KEY'),
            'url' => env('OPENROUTER_API_URL', 'https://openrouter.ai/api/v1/chat/completions'),
            'model' => env('OPENROUTER_MODEL', 'openrouter/free'),
        ],
        'librechat' => [
            'base_url' => env('LIBRECHAT_BASE_URL'),
            'key' => env('LIBRECHAT_API_KEY'),
            'agent_id' => env('LIBRECHAT_AGENT_ID'),
        ],
    ],

    // Credibled - Canadian Criminal Record Check (X-API-Key auth; sb_ keys = sandbox)
    'credibled' => [
        'env'            => env('CREDIBLED_ENV', 'sandbox'),
        'base_url'       => env('CREDIBLED_BASE_URL', 'https://api.credibled.com/api/external/v1/'),
        'api_key'        => env('CREDIBLED_API_KEY'),
        'webhook_secret' => env('CREDIBLED_WEBHOOK_SECRET'),
        // add/update by tanmay das 11-12-26: HTTP timeout (seconds) for API calls
        'timeout'        => (int) env('CREDIBLED_TIMEOUT', 20),
        // add/update by tanmay das 11-12-26: check-type UUIDs for this Credibled account (env overridable)
        'check_types'    => [
            'basic'    => env('CREDIBLED_CHECK_TYPE_BASIC', 'f1bf3aa8-1cf1-463b-8756-ddcd9ffcba20'),
            'enhanced' => env('CREDIBLED_CHECK_TYPE_ENHANCED', '2b1791bb-4823-4e90-8d4f-26f093535f65'),
        ],
    ],

    // Certn - Canadian Criminal Record Check (OAuth client credentials)
    'certn' => [
        'env'           => env('CERTN_ENV', 'sandbox'),
        'base_url'      => env('CERTN_BASE_URL'),
        'client_id'     => env('CERTN_CLIENT_ID'),
        'client_secret' => env('CERTN_CLIENT_SECRET'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];
