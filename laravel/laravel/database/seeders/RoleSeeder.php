<?php

namespace Database\Seeders;

use App\Enums\Permission as PermissionEnum;
use App\Enums\Role as RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Seed the application's roles and their permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect(PermissionEnum::cases())
            ->map(fn (PermissionEnum $permission): PermissionModel => PermissionModel::findOrCreate($permission->value));

        $viewOnly = $permissions->filter(
            fn (PermissionModel $permission): bool => str_ends_with($permission->name, '.view'),
        );

        foreach (RoleEnum::cases() as $role) {
            Role::findOrCreate($role->value);
        }

        // Admin keeps website create/delete (websites.manage). Customer records stay with super-admin.
        $adminPermissions = $permissions->reject(
            fn (PermissionModel $permission): bool => $permission->name === PermissionEnum::CustomersManage->value,
        );

        // A user can open assigned websites and save their data, and cannot create one.
        // Content types and category types stay with super-admin and admin.
        // A user can create and update categories on assigned websites, and cannot delete them.
        $userPermissions = $viewOnly
            ->reject(fn (PermissionModel $permission): bool => in_array($permission->name, [
                PermissionEnum::WebsitesManage->value,
                PermissionEnum::ContentTypesView->value,
                PermissionEnum::CategoryTypesView->value,
            ], true))
            ->push(
                $permissions->first(
                    fn (PermissionModel $permission): bool => $permission->name === PermissionEnum::WebsitesUpdate->value,
                ),
                $permissions->first(
                    fn (PermissionModel $permission): bool => $permission->name === PermissionEnum::CategoriesManage->value,
                ),
            )
            ->filter();

        Role::findByName(RoleEnum::SuperAdmin->value)->syncPermissions($permissions);
        Role::findByName(RoleEnum::Admin->value)->syncPermissions($adminPermissions);
        Role::findByName(RoleEnum::User->value)->syncPermissions($userPermissions);
    }
}
