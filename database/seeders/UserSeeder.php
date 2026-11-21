<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $password = env('SEED_PASSWORD', 'Password123!');

        $users = [
            ['Kasir Satu', 'kasir1', Role::Kasir],
            ['Barista Satu', 'barista1', Role::Barista],
            ['Owner Satu', 'owner1', Role::Owner],
            ['Admin Satu', 'admin1', Role::Admin],
        ];

        foreach ($users as [$name, $username, $role]) {
            User::query()->updateOrCreate(
                ['username' => $username],
                [
                    'name' => $name,
                    'password' => $password,
                    'role' => $role,
                    'is_active' => true,
                ],
            );
        }
    }
}
