<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class AdminEnsure extends Command
{
    protected $signature = 'admin:ensure';

    protected $description = 'Create the first administrator from ADMIN_EMAIL and ADMIN_PASSWORD';

    public function handle(): int
    {
        $email = config('app.admin.email');
        $password = config('app.admin.password');

        // An existing administrator or account is never changed.
        if (! $email || ! $password || User::where('role', 'admin')->exists() || User::where('email', $email)->exists()) {
            $this->info('No administrator created.');

            return self::SUCCESS;
        }

        if (strlen($password) < 12) {
            $this->error('ADMIN_PASSWORD must be at least 12 characters. No administrator created.');

            return self::SUCCESS;
        }

        User::create(['name' => 'Administrator', 'email' => $email, 'password' => $password, 'role' => 'admin']);
        $this->info('Administrator created.');

        return self::SUCCESS;
    }
}
