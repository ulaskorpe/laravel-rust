<?php

namespace Tests\Feature;

use App\Models\Calendar;
use App\Models\City;
use App\Models\Counter;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class SystemRecordTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createTenants();
    }

    public function test_only_a_super_admin_can_manage_location_records(): void
    {
        $this->getJson('/api/system/cities')->assertUnauthorized();
        $this->actingAs($this->admin)->getJson('/api/system/cities')->assertForbidden();
        $this->actingAs($this->member)->postJson('/api/system/cities', ['name' => 'Adana'])->assertForbidden();

        $created = $this->actingAs($this->superAdmin)
            ->postJson('/api/system/cities', ['name' => 'Adana'])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Adana');

        $cityId = $created->json('data.id');

        $this->actingAs($this->superAdmin)
            ->putJson("/api/system/cities/{$cityId}", ['name' => 'Ankara'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Ankara');

        $town = $this->actingAs($this->superAdmin)
            ->postJson('/api/system/towns', ['name' => 'Cankaya', 'city_id' => $cityId])
            ->assertCreated()
            ->assertJsonPath('data.city.name', 'Ankara');

        $district = $this->actingAs($this->superAdmin)
            ->postJson('/api/system/districts', ['name' => 'Merkez', 'town_id' => $town->json('data.id')])
            ->assertCreated();

        $this->actingAs($this->superAdmin)
            ->postJson('/api/system/neighborhoods', [
                'name' => 'Kizilay',
                'district_id' => $district->json('data.id'),
                'postal_code' => '06420',
            ])
            ->assertCreated()
            ->assertJsonPath('data.district.name', 'Merkez');

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/neighborhoods?search=Kizilay')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->actingAs($this->superAdmin)
            ->deleteJson("/api/system/cities/{$cityId}")
            ->assertUnprocessable()
            ->assertJsonPath('errors.record.0', 'This record is linked to other records.');

        $this->assertTrue(City::query()->whereKey($cityId)->exists());
    }

    public function test_fake_counters_are_created_for_each_day_and_matching_website(): void
    {
        $east = WebSite::factory()->create(['company_id' => $this->company->id, 'domain' => 'east.example']);
        $west = WebSite::factory()->create(['company_id' => $this->siblingCompany->id, 'domain' => 'west.example']);
        WebSite::factory()->create(['company_id' => $this->otherCompany->id, 'domain' => 'other.example']);

        $this->actingAs($this->admin)->postJson('/api/system/counters', [
            'customer_id' => $this->customer->id,
            'start' => '2026-12-01',
            'end' => '2026-12-02',
            'count_min' => 4,
            'count_max' => 4,
        ])->assertForbidden();

        $this->actingAs($this->superAdmin)
            ->postJson('/api/system/counters', [
                'customer_id' => $this->customer->id,
                'start' => '2026-12-01',
                'end' => '2026-12-02',
                'count_min' => 4,
                'count_max' => 4,
            ])
            ->assertCreated()
            ->assertJsonPath('created', 16);

        $this->assertSame(16, Counter::query()->count());
        $this->assertSame(0, Counter::query()->where('website_id', '!=', $east->id)->where('website_id', '!=', $west->id)->count());

        $groups = Counter::query()->get()->groupBy(
            fn (Counter $row): string => $row->website_id.'|'.$row->date?->toDateString(),
        );

        $this->assertCount(4, $groups);

        foreach ($groups as $rows) {
            $this->assertCount(4, $rows);
            $this->assertCount(4, $rows->pluck('ip_address')->unique());
            $this->assertTrue($rows->every(fn (Counter $row): bool => $row->count >= 1 && $row->count <= 20));
        }

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/counters?start=2026-12-02&end=2026-12-02')
            ->assertOk()
            ->assertJsonPath('meta.total', 8);

        $this->actingAs($this->superAdmin)
            ->getJson('/api/system/counters?'.http_build_query([
                'start' => '2026-12-01',
                'end' => '2026-12-02',
                'customer_id' => $this->otherCustomer->id,
            ]))
            ->assertOk()
            ->assertJsonPath('meta.total', 0);

        $this->actingAs($this->superAdmin)
            ->postJson('/api/system/counters', [
                'start' => '2026-12-03',
                'end' => '2026-12-03',
                'count_min' => 1,
                'count_max' => 2,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('website_id');
    }

    public function test_calendar_days_and_activity_logs_use_their_own_sqlite_files(): void
    {
        $day = Calendar::getOrCreateForDate('2026-12-18');

        $this->assertSame('calendar', $day->getConnectionName());
        $this->assertSame(2026, $day->year);
        $this->assertSame(12, $day->month);
        $this->assertSame(18, $day->day);
        $this->assertSame('friday', $day->weekday);
        $this->assertSame($day->id, Calendar::getOrCreateForDate('2026-12-18')->id);
        $this->assertFalse(Schema::hasTable('calendar'));

        activity()->causedBy($this->superAdmin)->log('system check');

        $this->assertDatabaseHas('activity_log', [
            'description' => 'system check',
            'causer_id' => $this->superAdmin->id,
        ], 'activity');
        $this->assertFalse(Schema::hasTable('activity_log'));
    }
}
