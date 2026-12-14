<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'System Administrator',
                'email' => 'admin@labpos.local',
                'password' => 'Admin@12345',
                'role' => User::ROLE_ADMIN,
                'active' => true,
                'phone' => null,
            ]
        );

        User::query()->updateOrCreate(
            ['username' => 'operator'],
            [
                'name' => 'Reception Operator',
                'email' => 'operator@labpos.local',
                'password' => 'Operator@12345',
                'role' => User::ROLE_OPERATOR,
                'active' => true,
                'phone' => null,
            ]
        );
    }
}
