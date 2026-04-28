<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // Create roles
        foreach (['admin', 'teacher', 'staff'] as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        // Create default admin if none exists
        if (!User::whereHas('roles', fn($q) => $q->where('name', 'admin'))->exists()) {
            $admin = User::firstOrCreate(
                ['email' => 'admin@moutamakine.ma'],
                [
                    'name'      => 'Admin',
                    'password'  => Hash::make('password'),
                    'is_active' => true,
                ]
            );
            $admin->assignRole('admin');
        }
    }
}
