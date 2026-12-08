<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuspendedSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_suspended_account_gets_a_json_response_from_api_routes(): void
    {
        $user = User::factory()->create();
        $user->suspend();

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertForbidden()
            ->assertJsonPath('code', 'suspended')
            ->assertJsonPath('message', 'This account is suspended.');

        $this->assertGuest();
    }

    public function test_account_suspended_through_its_customer_is_logged_out_of_api_routes(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create();
        $company->customer->suspend();

        $this->actingAs($user)
            ->patchJson('/api/profile', ['name' => 'Nope'])
            ->assertForbidden()
            ->assertJsonPath('code', 'suspended');

        $this->assertGuest();
        $this->assertNotSame('Nope', $user->fresh()->name);
    }

    public function test_suspended_account_is_redirected_from_web_routes_to_login(): void
    {
        $user = User::factory()->create();
        $user->suspend();

        $this->actingAs($user)
            ->get('/auth/access')
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
