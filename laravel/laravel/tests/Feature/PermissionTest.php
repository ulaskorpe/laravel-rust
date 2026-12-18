<?php

namespace Tests\Feature;

use App\Enums\Permission as PermissionEnum;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();
    }

    public function test_regular_users_only_hold_view_permissions(): void
    {
        $this->assertTrue($this->member->hasPermissionTo(PermissionEnum::CustomersView->value));
        $this->assertTrue($this->member->hasPermissionTo(PermissionEnum::CompaniesView->value));
        $this->assertTrue($this->member->hasPermissionTo(PermissionEnum::UsersView->value));
        $this->assertTrue($this->member->hasPermissionTo(PermissionEnum::ConversationsView->value));

        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::CustomersManage->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::CustomersSuspend->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::CompaniesManage->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::UsersManage->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::UsersSuspend->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::ContentTypesView->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::ContentTypesManage->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::CategoryTypesView->value));
        $this->assertFalse($this->member->hasPermissionTo(PermissionEnum::CategoryTypesManage->value));
        $this->assertTrue($this->member->hasPermissionTo(PermissionEnum::CategoriesView->value));
        $this->assertTrue($this->member->hasPermissionTo(PermissionEnum::CategoriesManage->value));
    }

    public function test_admins_hold_manage_and_suspend_permissions_except_customer_management(): void
    {
        foreach (PermissionEnum::cases() as $permission) {
            $expected = $permission !== PermissionEnum::CustomersManage;

            $this->assertSame(
                $expected,
                $this->admin->hasPermissionTo($permission->value),
                "Unexpected admin access for {$permission->value}",
            );
        }
    }

    public function test_super_admin_passes_every_permission_check(): void
    {
        foreach (PermissionEnum::cases() as $permission) {
            $this->assertTrue($this->superAdmin->hasPermissionTo($permission->value));
        }
    }
}
