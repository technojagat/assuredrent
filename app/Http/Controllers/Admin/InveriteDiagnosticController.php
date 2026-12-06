<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Http;

/**
 * add/update by tanmay das 12-10-26: admin-only Inverite connection check, for servers without
 * SSH. Shows the server's outgoing IP and what Inverite answers to a create call with each
 * configured token. Tokens are never shown -- only their length and last 4 characters.
 * Creates throw-away test requests on whichever Inverite environment is configured.
 */
class InveriteDiagnosticController extends Controller
{
    public function __invoke()
    {
        $base = rtrim((string) config('services.inverite.create_url'), '/');

        $out = [
            'checked_at'      => now()->toDateTimeString(),
            'server_ip'       => $this->serverIp(),
            'create_url'      => $base,
            'site_id'         => config('services.inverite.site_id'),
            'config_cached'   => app()->configurationIsCached(),
            'tests'           => [],
        ];

        foreach (['token' => 'INVERITE_TOKEN', 'legacytoken' => 'INVERITE_LEGACY_TOKEN'] as $key => $envName) {
            $token = trim((string) config("services.inverite.$key"));

            if ($token === '') {
                $out['tests'][$envName] = 'not set';
                continue;
            }

            $out['tests'][$envName] = ['token' => strlen($token).' chars, ends …'.substr($token, -4)]
                + $this->tryCreate($base, $token);
        }

        return response()->json($out, 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }

    private function tryCreate(string $url, string $token): array
    {
        try {
            $res = Http::timeout(20)->acceptJson()->withHeaders(['Auth' => $token])->post($url, [
                'siteID'      => trim((string) config('services.inverite.site_id')),
                'email'       => 'diagnostic@assuredrent.com',
                'firstname'   => 'Diagnostic',
                'lastname'    => 'Test',
                'referenceid' => 'DIAG-'.now()->format('YmdHis'),
                'ip'          => request()->ip(),
                'type'        => 'web',
                'days'        => 60,
            ]);

            $json = $res->json();

            return [
                'http_status' => $res->status(),
                'works'       => is_array($json) && collect($json)->keys()->contains(fn ($k) => strtolower($k) === 'iframeurl'),
                'response'    => is_array($json) ? array_diff_key($json, array_flip(['username', 'password'])) : substr(strip_tags($res->body()), 0, 200),
            ];
        } catch (\Throwable $e) {
            return ['error' => $e->getMessage()];
        }
    }

    private function serverIp(): string
    {
        try {
            return trim(Http::timeout(10)->get('https://api.ipify.org')->body());
        } catch (\Throwable $e) {
            return 'unknown ('.$e->getMessage().')';
        }
    }
}
