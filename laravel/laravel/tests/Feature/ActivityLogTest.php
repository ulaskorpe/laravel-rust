<?php

namespace Tests\Feature;

use App\Models\Activity;
use App\Models\Customer;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTenants();
    }

    public function test_model_changes_are_stored_on_the_activity_database_without_secrets(): void
    {
        $this->actingAs($this->superAdmin);

        $customer = Customer::factory()->create(['name' => 'Logged Customer']);
        $customer->update(['name' => 'Renamed Customer']);

        $updated = Activity::query()
            ->where('subject_type', Customer::class)
            ->where('subject_id', $customer->id)
            ->where('event', 'updated')
            ->first();

        $this->assertNotNull($updated);
        $this->assertSame('activity', $updated->getConnectionName());
        $this->assertSame($this->superAdmin->id, $updated->causer_id);
        $this->assertSame('Renamed Customer', $updated->attribute_changes['attributes']['name'] ?? null);
        $this->assertSame('Logged Customer', $updated->attribute_changes['old']['name'] ?? null);
        $this->assertFalse(Schema::hasTable('activity_log'));

        $user = User::factory()->create([
            'company_id' => $this->company->id,
            'password' => 'secret-secret',
        ]);
        $created = Activity::query()
            ->where('subject_type', User::class)
            ->where('subject_id', $user->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($created);
        $this->assertArrayNotHasKey('password', $created->attribute_changes['attributes'] ?? []);
    }

    public function test_a_super_admin_can_filter_and_edit_activity_rows(): void
    {
        activity()->causedBy($this->superAdmin)->useLog('manual')->event('note')->log('hello log');

        $this->actingAs($this->admin)->getJson('/api/system/activity')->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/activity?log_name=manual&search=hello')
            ->assertOk()
            ->assertJsonPath('data.0.description', 'hello log')
            ->assertJsonPath('data.0.causer.name', $this->superAdmin->name);

        $id = Activity::query()->where('description', 'hello log')->value('id');

        $this->actingAs($this->superAdmin)
            ->putJson("/api/system/activity/{$id}", [
                'log_name' => 'manual',
                'description' => 'edited log',
                'event' => 'note',
                'properties' => ['source' => 'desk'],
            ])
            ->assertOk()
            ->assertJsonPath('data.description', 'edited log')
            ->assertJsonPath('data.properties.source', 'desk');

        $this->actingAs($this->superAdmin)
            ->deleteJson("/api/system/activity/{$id}")
            ->assertNoContent();

        $this->assertNull(Activity::query()->find($id));
    }

    public function test_the_user_filter_lists_only_causers_matching_the_other_filters(): void
    {
        Activity::query()->delete();
        activity()->causedBy($this->admin)->useLog('billing')->log('invoice sent');
        activity()->causedBy($this->member)->useLog('content')->log('page edited');

        $names = fn (string $query): array => collect(
            $this->actingAs($this->superAdmin)->getJson('/api/system/activity/users'.$query)->assertOk()->json('data')
        )->pluck('name')->all();

        $this->assertEqualsCanonicalizing([$this->admin->name, $this->member->name], $names(''));
        $this->assertSame([$this->admin->name], $names('?log_name=billing'));
        $this->assertSame([$this->member->name], $names('?search=edited&causer_id='.$this->admin->id));
        $this->assertNotContains($this->siblingMember->name, $names(''));

        $this->actingAs($this->admin)->getJson('/api/system/activity/users')->assertForbidden();
    }

    public function test_user_suspend_and_role_changes_create_activity_rows(): void
    {
        $this->actingAs($this->superAdmin);

        $this->postJson('/api/users/'.$this->member->id.'/suspend')->assertOk();
        $this->assertDatabaseHas('activity_log', [
            'subject_type' => User::class,
            'subject_id' => $this->member->id,
            'event' => 'updated',
        ], 'activity');

        $suspended = Activity::query()
            ->where('subject_id', $this->member->id)
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($suspended->attribute_changes['attributes']['suspended'] ?? null);
        $this->assertNull($suspended->attribute_changes['old']['suspended'] ?? null);

        $this->postJson('/api/users/'.$this->member->id.'/unsuspend')->assertOk();

        $this->putJson('/api/users/'.$this->member->id, [
            'name' => $this->member->name,
            'email' => $this->member->email,
            'company_id' => $this->member->company_id,
            'role' => 'admin',
        ])->assertOk();

        $roleChange = Activity::query()
            ->where('subject_id', $this->member->id)
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertSame('admin', $roleChange->attribute_changes['attributes']['role'] ?? null);
        $this->assertSame('user', $roleChange->attribute_changes['old']['role'] ?? null);
    }

    public function test_a_super_admin_can_filter_login_logs(): void
    {
        LoginLog::query()->create(['user_id' => $this->admin->id, 'email' => $this->admin->email, 'event' => LoginLog::LOGIN, 'ip_address' => '10.0.0.1']);
        LoginLog::query()->create(['email' => 'nobody@example.test', 'event' => LoginLog::FAILED, 'ip_address' => '10.0.0.2']);

        $this->actingAs($this->admin)->getJson('/api/system/login-logs')->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/login-logs?event=login')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.user.name', $this->admin->name);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/login-logs?search=nobody')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.event', LoginLog::FAILED);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/login-logs/users')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', $this->admin->name);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/login-logs/users?event=failed')
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/login-logs?event=unknown')
            ->assertUnprocessable();

        $this->assertFalse(Schema::hasTable('login_logs'));
    }
}
