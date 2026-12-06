<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Models\Country;
use App\Models\Province;
use App\Models\City;

class CanadaProvincesCitiesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Temporarily disable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        
        echo "Starting Canada provinces and cities seeder...\n";
        
        // Find or create Canada
        $canada = Country::where('name', 'Canada')->first();
        
        if (!$canada) {
            $canada = Country::create([
                'name' => 'Canada',
                'iso_code' => 'CA'
            ]);
            echo "✓ Created Canada (ID: {$canada->id})\n";
        } else {
            // Update ISO code if empty
            if (empty($canada->iso_code)) {
                $canada->update(['iso_code' => 'CA']);
                echo "✓ Updated Canada ISO code to 'CA'\n";
            }
            echo "✓ Canada already exists (ID: {$canada->id})\n";
        }
        
        // Define Canadian provinces with codes
        $provinces = [
            ['name' => 'Alberta', 'code' => 'AB'],
            ['name' => 'British Columbia', 'code' => 'BC'],
            ['name' => 'Manitoba', 'code' => 'MB'],
            ['name' => 'New Brunswick', 'code' => 'NB'],
            ['name' => 'Newfoundland and Labrador', 'code' => 'NL'],
            ['name' => 'Northwest Territories', 'code' => 'NT'],
            ['name' => 'Nova Scotia', 'code' => 'NS'],
            ['name' => 'Nunavut', 'code' => 'NU'],
            ['name' => 'Ontario', 'code' => 'ON'],
            ['name' => 'Prince Edward Island', 'code' => 'PE'],
            ['name' => 'Quebec', 'code' => 'QC'],
            ['name' => 'Saskatchewan', 'code' => 'SK'],
            ['name' => 'Yukon', 'code' => 'YT'],
        ];
        
        $provinceCount = 0;
        $cityCount = 0;
        
        foreach ($provinces as $provinceData) {
            // Create or update province
            $province = Province::updateOrCreate(
                [
                    'country_id' => $canada->id,
                    'name' => $provinceData['name']
                ],
                [
                    'code' => $provinceData['code']
                ]
            );
            
            $provinceCount++;
            echo "✓ Created/Updated province: {$provinceData['name']} (Code: {$provinceData['code']})\n";
            
            // Add cities for this province - use direct DB insert to avoid timestamps
            $cities = $this->getCitiesByProvince($provinceData['code']);
            
            foreach ($cities as $cityName) {
                // Check if city already exists
                $exists = DB::table('cities')
                    ->where('province_id', $province->id)
                    ->where('name', $cityName)
                    ->exists();
                
                if (!$exists) {
                    DB::table('cities')->insert([
                        'province_id' => $province->id,
                        'name' => $cityName
                    ]);
                    $cityCount++;
                    echo "  + Added city: {$cityName}\n";
                } else {
                    echo "  - City already exists: {$cityName}\n";
                }
            }
        }
        
        // Re-enable foreign key checks
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        
        echo "\nSeeder completed successfully!\n";
        echo "Total provinces added/updated: {$provinceCount}\n";
        echo "Total cities added: {$cityCount}\n";
    }
    
    /**
     * Get cities by province code
     */
    private function getCitiesByProvince(string $provinceCode): array
    {
        $citiesByProvince = [
            'AB' => ['Calgary', 'Edmonton'],
            'BC' => ['Vancouver', 'Surrey', 'Burnaby', 'Richmond', 'Kelowna', 'Abbotsford'],
            'MB' => ['Winnipeg', 'Brandon'],
            'NB' => ['Moncton', 'Saint John', 'Fredericton'],
            'NL' => ["St. John's", 'Mount Pearl'],
            'NT' => ['Yellowknife'],
            'NS' => ['Halifax', 'Sydney'],
            'NU' => ['Iqaluit'],
            'ON' => ['Toronto', 'Ottawa', 'Mississauga', 'Brampton', 'Hamilton', 'London'],
            'PE' => ['Charlottetown'],
            'QC' => ['Montreal', 'Quebec City', 'Laval'],
            'SK' => ['Saskatoon', 'Regina'],
            'YT' => ['Whitehorse'],
        ];
        
        return $citiesByProvince[$provinceCode] ?? [];
    }
}