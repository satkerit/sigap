<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const PERMISSIONS = [
        'cases.view',
        'cases.create',
        'cases.update',
        'cases.assign',
        'cases.close',
        'cases.delete',
        'strategies.manage',
        'settlements.create',
        'settlements.approve',
        'probation.manage',
        'reports.export',
        'master.manage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $roles = [
            'Super Admin' => self::PERMISSIONS,
            'Head of Legal' => [
                'cases.view', 'cases.create', 'cases.update', 'cases.assign', 'cases.close', 'cases.delete',
                'strategies.manage', 'settlements.create', 'settlements.approve',
                'probation.manage', 'reports.export',
            ],
            'Legal Officer' => [
                'cases.view', 'cases.create', 'cases.update',
                'strategies.manage', 'settlements.create', 'probation.manage',
            ],
            'Pincab' => [
                'cases.view', 'reports.export',
            ],
            'Direksi' => [
                'cases.view', 'cases.close', 'settlements.approve', 'reports.export',
            ],
        ];

        foreach ($roles as $name => $permissions) {
            Role::findOrCreate($name, 'web')->syncPermissions($permissions);
        }
    }
}
