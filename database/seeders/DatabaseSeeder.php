<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SiteSetting::set('site_name', 'Yomu');
        SiteSetting::set('maintenance_mode', '0');
        SiteSetting::set('contact_email', 'support@yomu.local');

        User::query()->updateOrCreate(
            ['email' => 'demo@yomu.local'],
            [
                'name' => 'Demo Reader',
                'password' => Hash::make('password'),
                'role' => 'user',
                'status' => 'active',
                'is_blocked' => false,
                'email_verified_at' => now(),
            ]
        );

        User::query()->updateOrCreate(
            ['email' => 'bilaladmin@gmail.com'],
            [
                'name' => 'Bilal Admin',
                'password' => Hash::make('bilalbilal'),
                'role' => 'admin',
                'status' => 'active',
                'is_blocked' => false,
                'email_verified_at' => now(),
            ]
        );
    }
}
