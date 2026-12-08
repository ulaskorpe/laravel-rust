<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_passes_every_gate_check(): void
    {
        $this->seed(RoleSeeder::class);

        $superAdmin = User::factory()->create(['company_id' => null]);
        $superAdmin->assignRole(Role::findByName(RoleEnum::SuperAdmin->value));
        $member = User::factory()->create();

        $this->assertTrue(Gate::forUser($superAdmin)->allows('undefined-ability'));
        $this->assertFalse(Gate::forUser($member)->allows('undefined-ability'));
        $this->assertFalse(Gate::allows('undefined-ability'));
    }
}
