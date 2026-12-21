<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'users.view',
            'users.manage',
            'users.block',
            'roles.view',
            'roles.manage',
            'financial_parameters.view',
            'financial_parameters.manage',
            'legal_rules.view',
            'legal_rules.manage',
            'legal_rules.publish',
            'audit.view',
            'settings.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $superAdmin = Role::findOrCreate('super_admin', 'web');
        $admin = Role::findOrCreate('admin', 'web');
        $legalEditor = Role::findOrCreate('legal_editor', 'web');
        $support = Role::findOrCreate('support', 'web');

        $superAdmin->syncPermissions($permissions);

        $admin->syncPermissions([
            'users.view',
            'users.manage',
            'users.block',
            'roles.view',
            'financial_parameters.view',
            'financial_parameters.manage',
            'legal_rules.view',
            'audit.view',
            'settings.manage',
        ]);

        $legalEditor->syncPermissions([
            'financial_parameters.view',
            'financial_parameters.manage',
            'legal_rules.view',
            'legal_rules.manage',
            'legal_rules.publish',
        ]);

        $support->syncPermissions([
            'users.view',
            'audit.view',
        ]);
    }
}
