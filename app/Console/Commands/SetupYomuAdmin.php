<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetupYomuAdmin extends Command
{
    protected $signature = 'yomu:setup-admin';

    protected $description = 'Create or update the Yomu admin account (bilaladmin@gmail.com)';

    public function handle(): int
    {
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

        $this->info('Admin ready: bilaladmin@gmail.com / bilalbilal');
        $this->line('Login at /login — you will be redirected to /admin');

        return self::SUCCESS;
    }
}
