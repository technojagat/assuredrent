<?php
// Inverite config checker - run: php check_inverite.php   (delete when done)
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$secret = ['token', 'legacytoken', 'webhook_secret'];
$ok = true;

echo PHP_EOL."Inverite configuration".PHP_EOL.str_repeat('-', 60).PHP_EOL;

foreach (['site_id','token','legacytoken','webhook_secret','create_url','fetch_url'] as $k) {
    $v = config("services.inverite.$k");
    $blank = blank($v);
    if ($blank && $k !== 'webhook_secret') { $ok = false; }
    $shown = $blank ? 'EMPTY' : (in_array($k, $secret) ? 'set ('.strlen($v).' chars)' : $v);
    $mark  = $blank ? ($k === 'webhook_secret' ? '-' : 'X') : 'OK';
    printf("  [%-2s] %-15s %s".PHP_EOL, $mark, $k, $shown);
}

echo str_repeat('-', 60).PHP_EOL;

if (! $ok) {
    echo "RESULT: not configured. Fill the empty INVERITE_* values in .env,".PHP_EOL
       . "        save the file, then run: php artisan config:clear".PHP_EOL.PHP_EOL;
    exit(1);
}

echo "Config looks good. Testing the Inverite endpoint...".PHP_EOL;

try {
    $res = Illuminate\Support\Facades\Http::timeout(20)
        ->acceptJson()
        ->withHeaders(['Auth' => config('services.inverite.token')])
        ->post(config('services.inverite.create_url'), [
            'siteID'      => config('services.inverite.site_id'),
            'email'       => 'connectivity-check@example.com',
            'firstname'   => 'Test', 'lastname' => 'Check',
            'referenceid' => 'CONNECTIVITY-CHECK',
            'ip'          => '127.0.0.1', 'type' => 'web', 'days' => 60,
        ]);

    echo "  HTTP status: ".$res->status().PHP_EOL;

    if ($res->status() === 401 || $res->status() === 403) {
        echo "RESULT: credentials REJECTED by Inverite - the token is wrong,".PHP_EOL
           . "        or it belongs to a different environment than INVERITE_BASE_URL.".PHP_EOL;
        exit(1);
    }

    $body = $res->json();
    if (! empty($body['errors'])) {
        echo "  API errors: ".implode(', ', (array) $body['errors']).PHP_EOL;
        echo "RESULT: reached Inverite, but it rejected the request (check siteID).".PHP_EOL;
        exit(1);
    }

    echo ! empty($body['iframeurl'])
        ? "RESULT: WORKING - Inverite returned a verification URL.".PHP_EOL
        : "RESULT: connected, response had no iframeurl - raw: ".substr(json_encode($body), 0, 200).PHP_EOL;
} catch (Throwable $e) {
    echo "RESULT: request failed - ".$e->getMessage().PHP_EOL;
    exit(1);
}
