<?php

namespace App\Services\Credibled;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * add/update by tanmay das 11-12-26: thin wrapper around the Credibled external API (X-API-Key auth, JSON).
 * Docs: https://api.credibled.com/auth/api-documentation
 *
 * Every method returns the decoded JSON object or throws a CredibledException (CredibledConnectionException when
 * there was no HTTP response, CredibledDuplicateException for 409 on create). The API key is never logged.
 */
class CredibledClient
{
    public function __construct(
        private ?string $baseUrl = null,
        private ?string $apiKey = null,
        private ?int $timeout = null,
    ) {
        $this->baseUrl ??= (string) config('services.credibled.base_url');
        $this->apiKey ??= (string) config('services.credibled.api_key');
        $this->timeout ??= (int) config('services.credibled.timeout', 20);
    }

    public function isConfigured(): bool
    {
        return $this->baseUrl !== '' && $this->apiKey !== '';
    }

    /**
     * POST checks/ -- create a background check and (with send_email) have Credibled email the candidate.
     *
     * @param  string[]  $checkTypeUuids
     */
    public function createCheck(string $email, array $checkTypeUuids, array $extra = []): array
    {
        return $this->send('post', 'checks/', array_merge([
            'check_category' => 'background',
            'email'          => $email,
            'check_types'    => array_values($checkTypeUuids),
            'send_email'     => true,
        ], $extra));
    }

    /** GET background-checks/{uuid}/status/ */
    public function status(string $uuid): array
    {
        return $this->send('get', 'background-checks/' . rawurlencode($uuid) . '/status/');
    }

    /** GET background-checks/{uuid}/detail/ */
    public function detail(string $uuid): array
    {
        return $this->send('get', 'background-checks/' . rawurlencode($uuid) . '/detail/');
    }

    /** GET background-checks/{uuid}/application-link/ */
    public function applicationLink(string $uuid): array
    {
        return $this->send('get', 'background-checks/' . rawurlencode($uuid) . '/application-link/');
    }

    /** POST background-checks/{uuid}/trigger-email/ -- re-send the candidate email */
    public function resendEmail(string $uuid): array
    {
        return $this->send('post', 'background-checks/' . rawurlencode($uuid) . '/trigger-email/');
    }

    /**
     * GET background-checks/{uuid}/pdf/ -- the report. Returns the raw response so the caller can stream it
     * (Credibled may answer with the PDF bytes or with JSON holding a download URL).
     */
    public function pdf(string $uuid): Response
    {
        $path = 'background-checks/' . rawurlencode($uuid) . '/pdf/';
        try {
            $response = $this->request()->accept('application/pdf, application/json')->get($path);
        } catch (ConnectionException $e) {
            Log::error('Credibled API unreachable', ['path' => $path, 'error' => $e->getMessage()]);
            throw new CredibledConnectionException('Credibled API is not reachable.', 0, null, null, $e);
        }

        if ($response->failed()) {
            $this->fail($response, 'get', $path);
        }

        return $response;
    }

    private function request(): PendingRequest
    {
        if (!$this->isConfigured()) {
            throw new CredibledConnectionException('Credibled API is not configured (CREDIBLED_BASE_URL / CREDIBLED_API_KEY).');
        }

        return Http::baseUrl(rtrim($this->baseUrl, '/') . '/')
            ->withHeaders(['X-API-Key' => $this->apiKey])
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            ->connectTimeout(min(10, $this->timeout));
    }

    private function send(string $method, string $path, array $payload = []): array
    {
        try {
            $response = $method === 'get'
                ? $this->request()->get($path)
                : $this->request()->post($path, $payload);
        } catch (ConnectionException $e) {
            Log::error('Credibled API unreachable', ['path' => $path, 'error' => $e->getMessage()]);
            throw new CredibledConnectionException('Credibled API is not reachable.', 0, null, null, $e);
        }

        if ($response->failed()) {
            $this->fail($response, $method, $path);
        }

        return self::unwrap($response->json());
    }

    /**
     * Some endpoints wrap the object in {"data": {...}}; callers always get the object itself.
     */
    public static function unwrap($json): array
    {
        if (!is_array($json)) {
            return [];
        }
        if (!isset($json['uuid']) && isset($json['data']) && is_array($json['data']) && !array_is_list($json['data'])) {
            return $json['data'];
        }

        return $json;
    }

    /** @return never */
    private function fail(Response $response, string $method, string $path): void
    {
        $body = $response->json();
        $body = is_array($body) ? $body : null;
        $code = $body['code'] ?? $body['error_code'] ?? ($body['error']['code'] ?? null);
        $code = is_string($code) ? $code : null;
        $detail = $body['detail'] ?? $body['message'] ?? $body['error'] ?? null;
        $detail = is_string($detail) ? $detail : substr((string) $response->body(), 0, 300);

        Log::error('Credibled API error', [
            'method' => strtoupper($method),
            'path'   => $path,
            'status' => $response->status(),
            'code'   => $code,
            'detail' => $detail,
        ]);

        $message = sprintf('Credibled API returned HTTP %d%s%s', $response->status(), $code ? " ({$code})" : '', $detail ? ": {$detail}" : '');

        if ($response->status() === 409) {
            throw new CredibledDuplicateException($message, 409, $code, $body);
        }

        throw new CredibledException($message, $response->status(), $code, $body);
    }
}
