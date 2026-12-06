<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CanadaPostService
{
    protected $baseUrl = 'https://ws1.postescanada-canadapost.ca/AddressComplete';
    protected $findUrl = 'https://ws1.postescanada-canadapost.ca/AddressComplete/Interactive/Find/v2.10/json.ws';
    protected $retrieveUrl = 'https://ws1.postescanada-canadapost.ca/addresscomplete/interactive/retrieve/v2.11/json.ws';
    protected $apiKey;

    public function __construct()
    {
        $this->apiKey = config('services.canadapost.key');
        
        if (empty($this->apiKey)) {
            Log::error('Canada Post API key is not configured');
        }
    }

    /**
     * Find address suggestions using v2.10
     */
    // add/update by tanmay das 27-10-26: optional $lastId = the Id of a "Next: Find" row (a street or
    // building, "Calgary AB T3N - 54 Addresses"); Canada Post then returns the addresses inside it.
    public function findAddresses(string $searchTerm, string $country = 'CAN', int $maxResults = 10, ?string $lastId = null): array
    {
        try {
            $client = Http::withOptions([
                'verify' => false,
                'timeout' => 30,
                'connect_timeout' => 10,
            ]);

            $params = [
                'Key' => $this->apiKey,
                'SearchTerm' => $searchTerm,
                'Country' => $country,
                'LanguagePreference' => 'EN',
                'MaxSuggestions' => $maxResults,
                'MaxResults' => $maxResults,
                'SearchFor' => 'Everything',
            ];
            if ($lastId) {
                $params['LastId'] = $lastId;
            }

            $response = $client->get($this->findUrl, $params);

            if ($response->successful()) {
                $data = $response->json();
                
                if (isset($data['Items'])) {
                    return $data['Items'];
                }
                
                return is_array($data) ? $data : [];
            }
            
            Log::error('Canada Post Find API Failed', [
                'status' => $response->status(),
                'search' => $searchTerm
            ]);
            
            return [];
        } catch (\Exception $e) {
            Log::error('Canada Post Find API Exception', [
                'error' => $e->getMessage(),
                'search' => $searchTerm
            ]);
            return [];
        }
    }
    
    /**
     * Retrieve full address details using v2.11 JSON endpoint
     */
    public function retrieveAddress(string $id): ?array
    {
        try {
            Log::info('Canada Post Retrieve API v2.11 call', ['id' => $id]);
            
            $client = Http::withOptions([
                'verify' => false,
                'timeout' => 30
            ]);
            
            $response = $client->get($this->retrieveUrl, [
                'Key' => $this->apiKey,
                'Id' => $id,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                
                Log::info('Canada Post Retrieve API v2.11 response', [
                    'id' => $id,
                    'has_items' => isset($data['Items']),
                    'items_count' => isset($data['Items']) ? count($data['Items']) : 0
                ]);
                
                // The v2.11 JSON endpoint returns Items array like v2.10
                if (isset($data['Items']) && !empty($data['Items'])) {
                    return $data['Items'][0];
                }
                
                // Sometimes the response structure might be different
                if (is_array($data) && !empty($data)) {
                    return $data[0] ?? null;
                }
            }
            
            Log::warning('Canada Post Retrieve API v2.11 returned no items or failed', [
                'id' => $id,
                'status' => $response->status(),
                'body' => substr($response->body(), 0, 500)
            ]);
            
            return null;
        } catch (\Exception $e) {
            Log::error('Canada Post Retrieve API v2.11 Exception', [
                'error' => $e->getMessage(),
                'id' => $id,
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
    
    /**
     * Alternative method using XML endpoint if JSON fails
     */
    public function retrieveAddressXml(string $id): ?array
    {
        try {
            $xmlUrl = 'https://ws1.postescanada-canadapost.ca/AddressComplete/Interactive/Retrieve/v2.11/xmla.ws';
            
            $client = Http::withOptions([
                'verify' => false,
                'timeout' => 30
            ]);
            
            $response = $client->get($xmlUrl, [
                'Key' => $this->apiKey,
                'Id' => $id,
            ]);

            if ($response->successful()) {
                $xmlString = $response->body();
                
                // Parse XML
                $xml = simplexml_load_string($xmlString);
                
                if ($xml === false) {
                    Log::error('Failed to parse XML response');
                    return null;
                }
                
                // Check for errors
                if (isset($xml->Columns) && isset($xml->Columns->Column) && 
                    (string)$xml->Columns->Column->attributes()->Name === 'Error') {
                    
                    if (isset($xml->Rows) && isset($xml->Rows->Row)) {
                        $error = $xml->Rows->Row->attributes();
                        Log::error('Canada Post Retrieve API Error', [
                            'id' => $id,
                            'error' => (string)$error->Error,
                            'description' => (string)$error->Description
                        ]);
                    }
                    return null;
                }
                
                // Extract address data
                if (isset($xml->Rows) && isset($xml->Rows->Row)) {
                    $row = $xml->Rows->Row;
                    $attrs = $row->attributes();
                    
                    $addressData = [];
                    
                    // Map XML attributes to array
                    foreach ($attrs as $key => $value) {
                        $addressData[$key] = (string)$value;
                    }
                    
                    Log::info('Canada Post Retrieve API v2.11 XML success', [
                        'id' => $id,
                        'fields' => array_keys($addressData)
                    ]);
                    
                    return $addressData;
                }
            }
            
            return null;
        } catch (\Exception $e) {
            Log::error('Canada Post Retrieve API v2.11 XML Exception', [
                'error' => $e->getMessage(),
                'id' => $id
            ]);
            return null;
        }
    }
}
