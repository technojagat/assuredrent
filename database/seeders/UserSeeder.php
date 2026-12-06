<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // 👑 Admin
        User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'mobile' => '9999999999',
            'role' => 'admin',
            'house_no' => '1',
            'street_name' => 'Admin Street',
            'country' => 'Canada',
            'province' => 'Ontario',
            'city' => 'Toronto',
            'password' => Hash::make('admin123'), // only used by admin login
        ]);

        // 🏠 Landlord
        User::create([
            'name' => 'John Landlord',
            'email' => 'landlord@example.com',
            'mobile' => '8888888888',
            'role' => 'landlord',
            'house_no' => '24A',
            'street_name' => 'Main St',
            'country' => 'Canada',
            'province' => 'Alberta',
            'city' => 'Calgary',
            'password' => Hash::make(Str::random(10)), // unused, OTP login only
        ]);

        // 🧍‍♂️ Tenant
        User::create([
            'name' => 'Jane Tenant',
            'email' => 'tenant@example.com',
            'mobile' => '7777777777',
            'role' => 'tenant',
            'house_no' => '11B',
            'street_name' => 'River Rd',
            'country' => 'Canada',
            'province' => 'Quebec',
            'city' => 'Montreal',
            'password' => Hash::make(Str::random(10)), // unused, OTP login only
        ]);
    }
}
