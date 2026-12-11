<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Seed the application's roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view_contacts',
            'create_contacts',
            'update_contacts',
            'delete_contacts',
            'view_identities',
            'create_identities',
            'update_identities',
            'delete_identities',
            'view_clients',
            'create_clients',
            'update_clients',
            'delete_clients',
            'view_messages',
            'create_messages',
            'update_messages',
            'delete_messages',
            'view_users',
            'create_users',
            'update_users',
            'delete_users',
            'view_roles',
            'create_roles',
            'update_roles',
            'delete_roles',
            'view_imap_connections',
            'create_imap_connections',
            'update_imap_connections',
            'delete_imap_connections',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        $administrator = Role::firstOrCreate(['name' => 'administrator', 'guard_name' => 'web']);
        $staff = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);

        $administrator->syncPermissions($permissions);

        $staff->syncPermissions([
            'view_contacts',
            'create_contacts',
            'update_contacts',
        ]);
    }
}
