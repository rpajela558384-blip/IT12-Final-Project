<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['name' => 'Redmond', 'username' => 'admin', 'role' => 'Admin'],
            ['name' => 'Hazel', 'username' => 'hazel', 'role' => 'Staff'],
            ['name' => 'Paula', 'username' => 'paula', 'role' => 'Staff'],
        ] as $user) {
            User::updateOrCreate(
                ['username' => $user['username']],
                [
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'password' => Hash::make('password123'),
                    'is_active' => true,
                ],
            );
        }
    }
}
