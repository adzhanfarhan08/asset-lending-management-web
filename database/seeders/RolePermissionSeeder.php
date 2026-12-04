<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'assets.view',
            'assets.manage',
            'loans.request',
            'loans.approve',
            'loans.return',
            'users.manage',
            'reports.view',
            'settings.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $owner = Role::firstOrCreate(['name' => 'owner']);
        $owner->syncPermissions($permissions);

        $admin = Role::firstOrCreate(['name' => 'admin']);
        $admin->syncPermissions($permissions);

        $manager = Role::firstOrCreate(['name' => 'manager']);
        $manager->syncPermissions([
            'assets.view',
            'assets.manage',
            'loans.request',
            'loans.approve',
            'loans.return',
            'reports.view',
        ]);

        $staff = Role::firstOrCreate(['name' => 'staff']);
        $staff->syncPermissions([
            'assets.view',
            'loans.request',
        ]);

        $users = [
            [
                'name' => 'Owner User',
                'email' => 'owner@assetlending.demo',
                'role' => 'owner',
            ],
            [
                'name' => 'Admin User',
                'email' => 'admin@assetlending.demo',
                'role' => 'admin',
            ],
            [
                'name' => 'Manager User',
                'email' => 'manager@assetlending.demo',
                'role' => 'manager',
            ],
            [
                'name' => 'Staff User',
                'email' => 'staff@assetlending.demo',
                'role' => 'staff',
            ],
        ];

        $demoPassword = (string) (env('DEMO_USER_PASSWORD') ?: '8%#9*&1g@#KmI^8!3%y4');

        foreach ($users as $userData) {
            $user = User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'name' => $userData['name'],
                    'password' => Hash::make($demoPassword),
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$userData['role']]);
        }
    }
}
