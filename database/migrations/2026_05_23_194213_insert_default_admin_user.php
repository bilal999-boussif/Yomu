<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        // Insert default admin user
        DB::table('users')->insertOrIgnore([
            'name' => 'Bilal Admin',
            'email' => 'bilaladmin@gmail.com',
            'password' => Hash::make('bilalbilal'),
            'role' => 'admin',
            'is_blocked' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('users')->where('email', 'bilaladmin@gmail.com')->delete();
    }
};