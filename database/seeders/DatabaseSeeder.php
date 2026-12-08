<?php

namespace Database\Seeders;

use App\Models\PasswordCheck;
use App\Models\PasswordPolicy;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PasswordPolicy::current();

        User::firstOrCreate(['email' => 'admin@passwordguard.test'], [
            'name' => 'Administrator', 'password' => 'Admin@12345', 'role' => 'admin',
        ]);

        // Demo company employees (normal users). Each has a few sample check results
        // so the dashboard, alerts and reports show realistic data.
        $employees = [
            ['Maria Santos',  'maria.santos@company.test',  [[92, 'Strong', true, false, []], [78, 'Good', true, false, []]]],
            ['Juan Dela Cruz', 'juan.delacruz@company.test', [[30, 'Weak', false, true, ['At least 8 characters', 'Common or easily guessed pattern']], [66, 'Good', true, false, []]]],
            ['Ana Reyes',     'ana.reyes@company.test',     [[15, 'Weak', false, true, ['A special character (!@#$...)', 'Common or easily guessed pattern']]]],
            ['Carlo Mendoza', 'carlo.mendoza@company.test', [[55, 'Fair', false, false, ['An uppercase letter (A-Z)']], [88, 'Strong', true, false, []]]],
        ];

        foreach ($employees as [$name, $email, $checks]) {
            $user = User::firstOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'Company@12345', 'role' => 'user',
            ]);

            if ($user->wasRecentlyCreated) {
                foreach ($checks as [$score, $strength, $compliant, $common, $violations]) {
                    PasswordCheck::create([
                        'user_id' => $user->id, 'score' => $score, 'strength' => $strength,
                        'compliant' => $compliant, 'common' => $common, 'violations' => $violations,
                    ]);
                }
            }
        }
    }
}
