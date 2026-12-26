<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const PERMISSIONS = ['tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $permission) {
            Permission::findOrCreate($permission);
        }

        foreach (['Super Admin', 'Admin', 'Manager', 'Sales Executive'] as $roleName) {
            Role::where('name', $roleName)->first()?->givePermissionTo(self::PERMISSIONS);
        }

        Role::where('name', 'Telecaller')->first()?->givePermissionTo(['tasks.view', 'tasks.create', 'tasks.update']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::whereIn('name', self::PERMISSIONS)->delete();
    }
};
