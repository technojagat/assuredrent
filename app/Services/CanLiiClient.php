<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class CanLiiClient
{
    protected string $base;
    protected string $apiKey;
    protected array $baseOptions;

    public function __construct()
    {
        $this->base   = rtrim(config('services.canlii.base', 'https://api.canlii.org/v1'), '/');
        $this->apiKey = trim((string) config('services.canlii.key', ''));
        $this->baseOptions = ['timeout' => 25];

        if (config('services.canlii.insecure_local_ssl')) {
            $this->baseOptions['verify'] = false; // dev-only, fixes cURL 60 locally
        }
    }

    protected function http()
    {
        return Http::withOptions($this->baseOptions)
            ->withHeaders(['X-API-Key' => $this->apiKey]);
    }

    protected function assertKey(): void
    {
        if ($this->apiKey === '') {
            throw new \RuntimeException('Missing CanLII API key (CANLII_KEY).');
        }
    }

    /**
     * List decisions from a specific database.
     * Allowed filters: decisionDateAfter/Before, publishedAfter/Before (we won’t use them now).
     */
    public function listCases(string $databaseId, int $offset, int $resultCount, array $filters = []): array
    {
        $this->assertKey();

        // CanLII allows up to 10,000 in browse
        $resultCount = max(1, min(10000, $resultCount));
        $offset      = max(0, $offset);

        $url = "{$this->base}/caseBrowse/en/{$databaseId}/";

        $query = array_merge([
            'api_key'     => $this->apiKey, // also as query param (some stacks strip custom headers)
            'offset'      => $offset,
            'resultCount' => $resultCount,
        ], $filters);

        try {
            $resp = $this->http()->get($url, $query);

            // Retry once without header if a proxy strips custom headers
            if ($resp->status() === 401) {
                $resp = Http::withOptions($this->baseOptions)->get($url, $query);
            }
        } catch (ConnectionException $e) {
            throw new \RuntimeException('Network error: ' . $e->getMessage());
        }

        if ($resp->failed()) {
            $body = $resp->json();
            $msg  = $body['message'] ?? $resp->body();
            throw new \RuntimeException("CanLII error ({$resp->status()}): " . $msg);
        }

        return $resp->json() ?: [];
    }
}
