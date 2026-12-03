<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Seed the dedicated administrator account idempotently.
     */
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@financeku.test');
        $name = (string) env('ADMIN_NAME', 'Admin FinanceKu');
        $password = (string) env('ADMIN_PASSWORD', 'password');

        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => Hash::make($password),
                'role' => User::ROLE_ADMIN,
                'is_active' => true,
                'email_verified_at' => now(),
                'current_streak' => 0,
                'last_active_date' => null,
            ],
        );
    }
}
