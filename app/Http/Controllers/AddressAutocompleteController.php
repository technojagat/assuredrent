<?php

namespace App\Http\Controllers;

use App\Services\CanadaPostService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AddressAutocompleteController extends Controller
{
    protected $canadaPostService;

    public function __construct(CanadaPostService $canadaPostService)
    {
        $this->canadaPostService = $canadaPostService;
    }

    /**
     * Find address suggestions
     */
    public function find(Request $request)
    {
        $searchTerm = $request->get('search', '');
        $country = $request->get('country', 'CAN');
        $maxResults = (int) $request->get('max', 10);
        // add/update by tanmay das 27-10-26: open a "Next: Find" group (street/building) into its addresses
        $lastId = $request->filled('last_id') ? substr((string) $request->get('last_id'), 0, 200) : null;

        if (empty($searchTerm)) {
            return response()->json([
                'success' => false,
                'message' => 'Search term is required'
            ], 400);
        }

        try {
            $suggestions = $this->canadaPostService->findAddresses($searchTerm, $country, $maxResults, $lastId);
            
            return response()->json([
                'success' => true,
                'data' => $suggestions
            ]);
        } catch (\Exception $e) {
            Log::error('Error finding addresses', [
                'error' => $e->getMessage(),
                'search' => $searchTerm
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch address suggestions'
            ], 500);
        }
    }

    /**
     * Retrieve full address details
     */
public function retrieve(Request $request)
{
    $id = $request->get('id', '');
    
    if (empty($id)) {
        return response()->json([
            'success' => false,
            'message' => 'Address ID is required'
        ], 400);
    }

    try {
        Log::info('Attempting to retrieve address with v2.11', ['id' => $id]);
        
        // Try JSON endpoint first
        $addressData = $this->canadaPostService->retrieveAddress($id);
        
        // If JSON fails, try XML endpoint
        if (!$addressData) {
            Log::info('JSON endpoint failed, trying XML endpoint', ['id' => $id]);
            $addressData = $this->canadaPostService->retrieveAddressXml($id);
        }
        
        if (!$addressData) {
            // Try to extract from ID as fallback
            $parsedAddress = $this->parseAddressFromId($id);
            
            if ($parsedAddress) {
                return response()->json([
                    'success' => true,
                    'data' => $parsedAddress,
                    'message' => 'Address information extracted from selection (v2.11 retrieval failed)'
                ]);
            }
            
            return response()->json([
                'success' => false,
                'message' => 'Could not retrieve address details. The Canada Post v2.11 API returned no data.'
            ], 404);
        }
        
        // Map v2.11 response fields to our format
        $parsedAddress = $this->parseAddressDataV211($addressData);
        
        return response()->json([
            'success' => true,
            'data' => $parsedAddress
        ]);
        
    } catch (\Exception $e) {
        Log::error('Error retrieving address with v2.11', [
            'error' => $e->getMessage(),
            'id' => $id
        ]);
        
        // Try to parse from ID as fallback
        $parsedAddress = $this->parseAddressFromId($id);
        
        if ($parsedAddress) {
            return response()->json([
                'success' => true,
                'data' => $parsedAddress,
                'message' => 'Address information extracted from selection'
            ]);
        }
        
        return response()->json([
            'success' => false,
            'message' => 'Unable to retrieve address details. Please include a street number in your search.'
        ], 500);
    }
}

private function parseAddressDataV211(array $addressData): array
{
    // v2.11 returns attributes directly, not nested
    $street = trim(
        ($addressData['BuildingNumber'] ?? '') . ' ' . 
        ($addressData['Street'] ?? '') . ' ' . 
        ($addressData['Line1'] ?? '')
    );
    
    // Format postal code
    $postalCode = $addressData['PostalCode'] ?? '';
    if (!empty($postalCode)) {
        $postalCode = strtoupper($postalCode);
        if (strlen($postalCode) === 6 && !str_contains($postalCode, ' ')) {
            $postalCode = substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3, 3);
        }
    }
    
    return [
        'street' => trim($street),
        'city' => $addressData['City'] ?? '',
        'province' => $addressData['ProvinceName'] ?? $addressData['Province'] ?? '',
        'province_code' => $addressData['ProvinceCode'] ?? '',
        'postal_code' => $postalCode,
        'country' => $addressData['CountryName'] ?? 'Canada',
        // Include additional fields that might be useful
        'building_number' => $addressData['BuildingNumber'] ?? '',
        'street_name' => $addressData['Street'] ?? '',
        'line1' => $addressData['Line1'] ?? '',
        'line2' => $addressData['Line2'] ?? '',
    ];
}
    
    /**
     * Extract search term from Canada Post ID
     */
    private function extractSearchTermFromId(string $id): ?string
    {
        // For |A| format IDs (e.g., CA|CP|A|3066011)
        if (str_contains($id, '|A|')) {
            $parts = explode('|', $id);
            if (count($parts) >= 5) {
                // The 5th part often contains address description
                return $parts[4] ?? null;
            }
        }
        
        // For |ENG| format IDs (e.g., CA|CP|ENG|ON-OTTAWA-MAIN_ST)
        if (str_contains($id, '|ENG|')) {
            $parts = explode('|', $id);
            if (count($parts) >= 4) {
                $location = $parts[3] ?? '';
                // Convert CA-ON-OTTAWA-MAIN_ST to "Main St, Ottawa, ON"
                $location = str_replace(['-', '_'], ' ', $location);
                // Remove province code prefix if present
                $location = preg_replace('/^[A-Z]{2}\s/', '', $location);
                return $location;
            }
        }
        
        return null;
    }
    
    /**
     * Extract city from description
     */
    private function extractCityFromDescription(string $description): string
    {
        $parts = explode(',', $description);
        return trim($parts[0] ?? '');
    }
    
    /**
     * Extract province from description
     */
    private function extractProvinceFromDescription(string $description): string
    {
        $parts = explode(',', $description);
        if (count($parts) >= 2) {
            $provincePart = trim($parts[1]);
            // Remove postal code if present
            $provincePart = preg_replace('/[A-Z0-9]{3}\s?[A-Z0-9]{3}$/', '', $provincePart);
            return trim($provincePart);
        }
        return '';
    }
    
    /**
     * Extract province code from description
     */
    private function extractProvinceCodeFromDescription(string $description): string
    {
        $province = $this->extractProvinceFromDescription($description);
        
        $provinceCodes = [
            'Ontario' => 'ON',
            'Quebec' => 'QC',
            'Nova Scotia' => 'NS',
            'New Brunswick' => 'NB',
            'Manitoba' => 'MB',
            'British Columbia' => 'BC',
            'Prince Edward Island' => 'PE',
            'Saskatchewan' => 'SK',
            'Alberta' => 'AB',
            'Newfoundland and Labrador' => 'NL',
            'Northwest Territories' => 'NT',
            'Yukon' => 'YT',
            'Nunavut' => 'NU'
        ];
        
        foreach ($provinceCodes as $name => $code) {
            if (str_contains($province, $name)) {
                return $code;
            }
        }
        
        return substr($province, 0, 2);
    }
    
    /**
     * Extract postal code from description
     */
    private function extractPostalCodeFromDescription(string $description): string
    {
        if (preg_match('/([A-Z]\d[A-Z]\s?\d[A-Z]\d)/', $description, $matches)) {
            $postalCode = $matches[1];
            // Format with space
            if (strlen($postalCode) === 6 && !str_contains($postalCode, ' ')) {
                $postalCode = substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3, 3);
            }
            return $postalCode;
        }
        return '';
    }
    
    /**
     * Parse address from Canada Post ID when API fails
     */
    private function parseAddressFromId(string $id): ?array
    {
        $address = [
            'street' => '',
            'city' => '',
            'province' => '',
            'province_code' => '',
            'postal_code' => '',
            'country' => 'Canada'
        ];
        
        $parts = explode('|', $id);
        
        // Handle |A| format (specific address)
        if (str_contains($id, '|A|') && count($parts) >= 5) {
            $description = $parts[4] ?? '';
            $descParts = explode(',', $description);
            
            // City is first part
            if (isset($descParts[0])) {
                $address['city'] = trim($descParts[0]);
            }
            
            // Province and postal code in second part
            if (isset($descParts[1])) {
                $provincePostal = trim($descParts[1]);
                
                // Extract province code
                if (preg_match('/^([A-Z]{2})/', $provincePostal, $matches)) {
                    $address['province_code'] = $matches[1];
                    $address['province'] = $this->getProvinceName($matches[1]);
                }
            }
            
            // Postal code might be in third part
            if (isset($descParts[2])) {
                $postalCode = trim($descParts[2]);
                if (preg_match('/[A-Z]\d[A-Z]\s?\d[A-Z]\d/', $postalCode)) {
                    $address['postal_code'] = $postalCode;
                }
            }
            
            // Street address from Text field
            if (isset($parts[5])) {
                $address['street'] = trim($parts[5]);
            }
        }
        
        // Handle |ENG| format (street level)
        if (str_contains($id, '|ENG|') && count($parts) >= 4) {
            $location = $parts[3] ?? '';
            $locParts = explode('-', $location);
            
            // First part might be province code
            if (isset($locParts[0]) && strlen($locParts[0]) === 2) {
                $address['province_code'] = $locParts[0];
                $address['province'] = $this->getProvinceName($locParts[0]);
                array_shift($locParts);
            }
            
            // Next part is usually city
            if (isset($locParts[0])) {
                $address['city'] = str_replace('_', ' ', $locParts[0]);
                array_shift($locParts);
            }
            
            // Remaining parts form the street
            if (!empty($locParts)) {
                $address['street'] = str_replace('_', ' ', implode(' ', $locParts));
            }
        }
        
        // If we have at least city or province, return the address
        if (!empty($address['city']) || !empty($address['province'])) {
            return $address;
        }
        
        return null;
    }
    
    /**
     * Get province name from code
     */
    private function getProvinceName(string $code): string
    {
        $provinces = [
            'ON' => 'Ontario',
            'QC' => 'Quebec',
            'NS' => 'Nova Scotia',
            'NB' => 'New Brunswick',
            'MB' => 'Manitoba',
            'BC' => 'British Columbia',
            'PE' => 'Prince Edward Island',
            'SK' => 'Saskatchewan',
            'AB' => 'Alberta',
            'NL' => 'Newfoundland and Labrador',
            'NT' => 'Northwest Territories',
            'YT' => 'Yukon',
            'NU' => 'Nunavut'
        ];
        
        return $provinces[strtoupper($code)] ?? $code;
    }
    
    /**
     * Parse address data into a consistent format
     */
    private function parseAddressData(array $addressData): array
    {
        // Format postal code
        $postalCode = $addressData['PostalCode'] ?? '';
        if (!empty($postalCode)) {
            $postalCode = strtoupper($postalCode);
            if (strlen($postalCode) === 6 && !str_contains($postalCode, ' ')) {
                $postalCode = substr($postalCode, 0, 3) . ' ' . substr($postalCode, 3, 3);
            }
        }
        
        return [
            'street' => trim(($addressData['Line1'] ?? '') . ' ' . ($addressData['Line2'] ?? '')),
            'city' => $addressData['City'] ?? '',
            'province' => $addressData['Province'] ?? '',
            'province_code' => $addressData['ProvinceCode'] ?? '',
            'postal_code' => $postalCode,
            'country' => $addressData['CountryName'] ?? 'Canada',
        ];
    }
}
