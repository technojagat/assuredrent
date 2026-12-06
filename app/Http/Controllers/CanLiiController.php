<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\ConnectionException;

class CanLiiController extends Controller
{
    public function form()
    {
        return view('canlii.form');
    }

    public function search(Request $request)
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:200'],
            'jurisdiction' => ['nullable', 'string', 'max:10'],
            'type'         => ['nullable', 'in:case,legislation,commentary,all'],
            'startDate'    => ['nullable', 'date'],
            'endDate'      => ['nullable', 'date'],
            'perPage'      => ['nullable', 'integer', 'min:1', 'max:50'],
            'offset'       => ['nullable', 'integer', 'min:0'],
        ]);

        $apiKey = trim((string) config('services.canlii.key'));
        if ($apiKey === '') {
            return back()->withErrors([
                'api' => 'Missing CanLII API key. Set CANLII_API_KEY in .env then run: php artisan optimize:clear',
            ])->withInput();
        }

        $q = '"' . trim($data['name']) . '"';
        $perPage = $data['perPage'] ?? 20;
        $offset  = $data['offset']  ?? 0;

        // Build query (include api_key to support environments that strip headers)
        $query = [
            'api_key'     => $apiKey,      // <— important
            'q'           => $q,
            'resultCount' => $perPage,
            'offset'      => $offset,
        ];
        if (!empty($data['jurisdiction'])) $query['jurisdiction'] = $data['jurisdiction'];
        if (!empty($data['type']) && $data['type'] !== 'all') $query['type'] = $data['type'];
        if (!empty($data['startDate'])) $query['startDate'] = $data['startDate'];
        if (!empty($data['endDate']))   $query['endDate']   = $data['endDate'];

        // Base client
        $http = Http::timeout(20)->withHeaders([
            'X-API-Key' => $apiKey,       // send header too (best practice)
        ]);

        // Local-only SSL bypass (for your earlier cURL 60)
        if (app()->environment('local')) {
            $http = $http->withOptions(['verify' => false]);
        }

        try {
            // Attempt 1: header + query param
            $resp = $http->get('https://api.canlii.org/v1/search/en', $query);

            // Fallback: if 401, retry WITHOUT the header (query param only)
            if ($resp->status() === 401) {
                $httpNoHeader = Http::timeout(20);
                if (app()->environment('local')) {
                    $httpNoHeader = $httpNoHeader->withOptions(['verify' => false]);
                }
                $resp = $httpNoHeader->get('https://api.canlii.org/v1/search/en', $query);
            }
        } catch (ConnectionException $e) {
            return back()->withErrors([
                'api' => 'Network/connection error: ' . $e->getMessage(),
            ])->withInput();
        }

        if ($resp->status() === 401) {
            return back()->withErrors([
                'api' => 'CanLII API error 401 Unauthorized. Your key works in browser with ?api_key=... so a proxy may be stripping headers. We already retried with query param only—double-check the key and try again.',
            ])->withInput();
        }

        if ($resp->failed()) {
            return back()->withErrors([
                'api' => 'CanLII API error: ' . $resp->status() . ' ' . $resp->body(),
            ])->withInput();
        }

        $json = $resp->json() ?? [];

        // Normalize results
        $items = collect($json['results'] ?? $json['documents'] ?? $json['cases'] ?? [])
            ->map(function ($r) use ($data) {
                $title    = $r['title'] ?? $r['caseTitle'] ?? $r['documentTitle'] ?? null;
                $citation = $r['citation'] ?? $r['neutralCitation'] ?? null;
                $court    = $r['court'] ?? $r['courtId'] ?? $r['tribunal'] ?? null;
                $date     = $r['date'] ?? $r['decisionDate'] ?? $r['publicationDate'] ?? null;
                $url      = $r['url'] ?? $r['link'] ?? null;

                if (!$url) {
                    $needle = trim(collect([$title, $citation, $data['name']])->filter()->implode(' '));
                    $url = 'https://www.canlii.org/en/#search/text=' . urlencode($needle);
                }

                return [
                    'title'    => $title ?: '—',
                    'citation' => $citation ?: '—',
                    'court'    => $court ?: '—',
                    'date'     => $date ?: '—',
                    'url'      => $url,
                ];
            })->all();

        $total = $json['resultCount'] ?? $json['total'] ?? null;

        return view('canlii.results', [
            'items'        => $items,
            'name'         => $data['name'],
            'jurisdiction' => $data['jurisdiction'] ?? '',
            'type'         => $data['type'] ?? 'all',
            'startDate'    => $data['startDate'] ?? '',
            'endDate'      => $data['endDate'] ?? '',
            'perPage'      => $perPage,
            'offset'       => $offset,
            'total'        => $total,
            'hasMore'      => $total ? ($offset + $perPage) < $total : count($items) === $perPage,
        ]);
    }
}
