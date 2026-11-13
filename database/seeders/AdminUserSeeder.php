<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = (string) env('ADMIN_EMAIL', 'admin@bitmart.test');

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => 'BitMart Admin',
                'phone' => '01700000000',
                'password' => Hash::make((string) env('ADMIN_PASSWORD', 'password')),
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
