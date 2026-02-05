<?php

namespace Database\Seeders;

use Modules\UserManager\App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * AdminUserSeeder - Kreira default admin korisnika (admin@admin.com / qwe123) sa rolom admin.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name' => 'Admin',
                'first_name' => 'Admin',
                'last_name' => 'Sistema',
                'password' => Hash::make('qwe123'),
            ]
        );

        if (!$user->hasRole('admin')) {
            $user->assignRole('admin');
        }
    }
}
