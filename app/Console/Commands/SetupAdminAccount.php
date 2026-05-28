<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetupAdminAccount extends Command
{
    protected $signature = 'bmusic:setup-admin
                            {--email=bilalboussif999@gmail.com : Admin email}
                            {--password=Qexp6329 : Admin password}
                            {--name=Bilal Admin : Admin display name}';

    protected $description = 'Remove existing admin email (if any) and create the BMusic admin account';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->option('email')));
        $password = (string) $this->option('password');
        $name = (string) $this->option('name');

        $deleted = User::query()->where('email', $email)->delete();
        if ($deleted > 0) {
            $this->info("Removed {$deleted} existing account(s) for {$email}.");
        }

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role' => 'admin',
            'is_blocked' => false,
            'email_verified_at' => now(),
        ]);

        $this->info('Admin account created.');
        $this->line("  Email: {$email}");
        $this->line('  Role: admin');
        $this->line('  Login at: /login then you will be redirected to /admin');

        return self::SUCCESS;
    }
}
