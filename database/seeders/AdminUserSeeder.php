<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * The site admin account (admin@handyhub.com / admin123). Change the password before going online.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@handyhub.com'],
            [
                'name' => 'Site Admin',
                'password' => 'admin123',
                'role' => User::ROLE_ADMIN,
                'status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ],
        );
    }
}
