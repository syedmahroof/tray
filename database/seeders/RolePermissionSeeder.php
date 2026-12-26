<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * The CRM resources that get a permission per action.
     *
     * @var list<string>
     */
    private const RESOURCES = [
        'users', 'branches', 'roles',
        'countries', 'states', 'districts', 'locations', 'routes',
        'project-categories', 'product-categories', 'contact-types', 'brands',
        'builders', 'projects', 'products',
        'contacts', 'customers', 'enquiries',
        'notes', 'reminders', 'tasks', 'visit-reports',
        'quotations', 'sales-orders', 'purchase-orders', 'suppliers', 'reports',
    ];

    /**
     * Additional one-off permissions that do not follow the resource/action grid.
     *
     * @var list<string>
     */
    private const EXTRA_PERMISSIONS = [
        'quotations.send',
        'products.price.view',
        'products.price.update',
        'products.price.history',
        ...self::COMPANY_PERMISSIONS,
    ];

    /**
     * Which products each company sees. Only Super Admins start with these.
     *
     * @var list<string>
     */
    private const COMPANY_PERMISSIONS = ['companies.view', 'companies.update'];

    /**
     * @var list<string>
     */
    private const ACTIONS = ['view', 'create', 'update', 'delete'];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::RESOURCES as $resource) {
            foreach (self::ACTIONS as $action) {
                Permission::findOrCreate("{$resource}.{$action}");
            }
        }

        foreach (self::EXTRA_PERMISSIONS as $permission) {
            Permission::findOrCreate($permission);
        }

        Role::findOrCreate('Super Admin')->syncPermissions(Permission::all());
        Role::findOrCreate('Admin')->syncPermissions(Permission::query()->whereNotIn('name', self::COMPANY_PERMISSIONS)->get());

        Role::findOrCreate('Manager')->syncPermissions([
            ...$this->permissionNames(['countries', 'states', 'districts'], ['view']),
            ...$this->permissionNames([
                'locations', 'routes',
                'project-categories', 'product-categories', 'contact-types', 'brands',
                'builders', 'projects', 'products',
                'contacts', 'customers', 'enquiries', 'notes', 'reminders', 'tasks', 'visit-reports', 'quotations', 'sales-orders', 'purchase-orders', 'suppliers',
            ], self::ACTIONS),
            ...$this->permissionNames(['reports'], ['view']),
            'quotations.send',
            'products.price.view',
            'products.price.update',
            'products.price.history',
        ]);

        Role::findOrCreate('Sales Executive')->syncPermissions([
            ...$this->permissionNames([
                'countries', 'states', 'districts', 'routes',
                'project-categories', 'product-categories', 'contact-types', 'brands',
                'builders', 'projects', 'products',
            ], ['view']),
            // Field staff meet missing localities first, so they may add one
            // straight from a location picker.
            ...$this->permissionNames(['locations'], ['view', 'create']),
            ...$this->permissionNames(['contacts', 'customers', 'enquiries', 'notes', 'reminders', 'tasks', 'visit-reports', 'quotations', 'sales-orders'], self::ACTIONS),
            'quotations.send',
            'products.price.view',
        ]);

        Role::findOrCreate('Telecaller')->syncPermissions([
            ...$this->permissionNames([
                'countries', 'states', 'districts', 'locations', 'routes',
                'project-categories', 'product-categories', 'contact-types', 'brands',
                'builders', 'projects', 'products', 'contacts', 'customers',
            ], ['view']),
            ...$this->permissionNames(['enquiries', 'notes', 'reminders', 'tasks', 'visit-reports'], ['view', 'create', 'update']),
            'products.price.view',
        ]);
    }

    /**
     * Build "{resource}.{action}" permission names for the given resources/actions.
     *
     * @param  list<string>  $resources
     * @param  list<string>  $actions
     * @return list<string>
     */
    private function permissionNames(array $resources, array $actions): array
    {
        $names = [];

        foreach ($resources as $resource) {
            foreach ($actions as $action) {
                $names[] = "{$resource}.{$action}";
            }
        }

        return $names;
    }
}
