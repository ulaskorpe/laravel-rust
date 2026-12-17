<?php

namespace Tests\Feature;

use App\Models\Counter;
use App\Models\WebSite;
use App\Services\DashboardMetrics;
use App\Services\LoginCaptcha;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private WebSite $east;

    private WebSite $west;

    private WebSite $foreign;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createTenants();

        $this->east = WebSite::factory()->for($this->company)->create([
            'domain' => 'east.example',
            'allowed_users' => [$this->member->id],
        ]);
        $this->west = WebSite::factory()->for($this->siblingCompany)->create([
            'domain' => 'west.example',
            'allowed_users' => [$this->member->id],
        ]);
        $this->foreign = WebSite::factory()->for($this->otherCompany)->create([
            'domain' => 'foreign.example',
            'allowed_users' => [$this->foreignMember->id],
        ]);

        $this->visit($this->east, '2026-12-01', '10.0.0.1', 3, 'Turkey', 'Istanbul');
        $this->visit($this->east, '2026-12-01', '10.0.0.2', 2, 'Turkey', 'Ankara');
        $this->visit($this->east, '2026-12-03', '10.0.0.1', 4, 'Turkey', 'Istanbul');
        $this->visit($this->west, '2026-12-01', '10.1.0.1', 7, 'Germany', 'Berlin');
        $this->visit($this->foreign, '2026-12-01', '10.2.0.1', 9, 'France', 'Paris');
    }

    public function test_guests_cannot_read_the_dashboard(): void
    {
        $this->getJson('/api/dashboard/counters')->assertUnauthorized();
    }

    public function test_super_admin_can_filter_the_chart_by_customer(): void
    {
        $response = $this->actingAs($this->superAdmin)->getJson('/api/dashboard/counters?'.http_build_query([
            'start' => '2026-12-01',
            'end' => '2026-12-03',
        ]));

        $response->assertOk()
            ->assertJsonPath('scopes.customer', true)
            ->assertJsonPath('scopes.company', true);

        $this->assertEqualsCanonicalizing(
            ['Northwind', 'Contoso'],
            array_column($response->json('customers'), 'name'),
        );
        $this->assertSame(21, $this->visits($response->json('series'), '2026-12-01'));
        $this->assertSame(0, $this->visits($response->json('series'), '2026-12-02'));
        $this->assertSame(4, $this->visits($response->json('series'), '2026-12-03'));
        $this->assertSame(4, $this->visitors($response->json('series'), '2026-12-01'));

        $this->actingAs($this->superAdmin)->getJson('/api/dashboard/counters?'.http_build_query([
            'customer_id' => $this->customer->id,
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]))->assertOk()
            ->assertJsonPath('series.0.visits', 12)
            ->assertJsonPath('series.0.visitors', 3);

        $this->actingAs($this->superAdmin)->getJson('/api/dashboard/counters?'.http_build_query([
            'customer_id' => $this->otherCustomer->id,
            'company_id' => $this->company->id,
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]))->assertOk()
            ->assertJsonPath('series.0.visits', 0);
    }

    public function test_an_admin_only_sees_companies_of_their_customer(): void
    {
        $response = $this->actingAs($this->admin)->getJson('/api/dashboard/counters?'.http_build_query([
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]));

        $response->assertOk()
            ->assertJsonPath('scopes.customer', false)
            ->assertJsonPath('scopes.company', true)
            ->assertJsonPath('series.0.visits', 12);

        $this->assertEqualsCanonicalizing(
            ['Northwind East', 'Northwind West'],
            array_column($response->json('companies'), 'name'),
        );
        $this->assertEqualsCanonicalizing(
            ['east.example', 'west.example'],
            array_column($response->json('websites'), 'domain'),
        );

        $this->actingAs($this->admin)->getJson('/api/dashboard/counters?'.http_build_query([
            'company_id' => $this->siblingCompany->id,
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]))->assertOk()
            ->assertJsonPath('series.0.visits', 7);

        $this->actingAs($this->admin)->getJson('/api/dashboard/counters?'.http_build_query([
            'company_id' => $this->otherCompany->id,
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('company_id');
    }

    public function test_a_user_only_sees_assigned_websites_of_their_company(): void
    {
        $response = $this->actingAs($this->member)->getJson('/api/dashboard/counters?'.http_build_query([
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]));

        $response->assertOk()
            ->assertJsonPath('scopes.customer', false)
            ->assertJsonPath('scopes.company', false)
            ->assertJsonPath('series.0.visits', 5);

        $this->assertSame(['east.example'], array_column($response->json('websites'), 'domain'));
        $this->assertSame(['Northwind East'], array_column($response->json('companies'), 'name'));

        $this->actingAs($this->member)->getJson('/api/dashboard/counters?'.http_build_query([
            'website_id' => $this->west->id,
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('website_id');
    }

    public function test_countries_follow_the_dataset_and_cities_follow_the_country(): void
    {
        $open = $this->actingAs($this->admin)->getJson('/api/dashboard/counters?'.http_build_query([
            'website_id' => $this->east->id,
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]));

        $open->assertOk()
            ->assertJsonPath('countries', ['Turkey'])
            ->assertJsonPath('cities', []);

        $country = $this->actingAs($this->admin)->getJson('/api/dashboard/counters?'.http_build_query([
            'website_id' => $this->east->id,
            'country' => 'Turkey',
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]));

        $country->assertOk()
            ->assertJsonPath('series.0.visits', 5)
            ->assertJsonPath('cities', ['Ankara', 'Istanbul']);

        $this->actingAs($this->admin)->getJson('/api/dashboard/counters?'.http_build_query([
            'website_id' => $this->east->id,
            'country' => 'Turkey',
            'city' => 'Istanbul',
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]))->assertOk()
            ->assertJsonPath('series.0.visits', 3);

        $this->actingAs($this->admin)->getJson('/api/dashboard/counters?'.http_build_query([
            'company_id' => $this->company->id,
            'country' => 'Germany',
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ]))->assertUnprocessable()
            ->assertJsonValidationErrors('country');
    }

    public function test_place_chart_lists_countries_until_one_country_is_selected(): void
    {
        $query = [
            'start' => '2026-12-01',
            'end' => '2026-12-01',
        ];

        $this->actingAs($this->superAdmin)->getJson('/api/dashboard/counters?'.http_build_query($query))
            ->assertOk()
            ->assertJsonPath('breakdown', 'country')
            ->assertJsonPath('places', [
                ['label' => 'France', 'visits' => 9],
                ['label' => 'Germany', 'visits' => 7],
                ['label' => 'Turkey', 'visits' => 5],
            ]);

        $this->actingAs($this->superAdmin)->getJson('/api/dashboard/counters?'.http_build_query([
            ...$query,
            'customer_id' => $this->customer->id,
        ]))->assertOk()
            ->assertJsonPath('places', [
                ['label' => 'Germany', 'visits' => 7],
                ['label' => 'Turkey', 'visits' => 5],
            ]);

        $this->actingAs($this->superAdmin)->getJson('/api/dashboard/counters?'.http_build_query([
            ...$query,
            'country' => 'Turkey',
        ]))->assertOk()
            ->assertJsonPath('breakdown', 'city')
            ->assertJsonPath('places', [
                ['label' => 'Istanbul', 'visits' => 3],
                ['label' => 'Ankara', 'visits' => 2],
            ]);

        $this->actingAs($this->superAdmin)->getJson('/api/dashboard/counters?'.http_build_query([
            ...$query,
            'country' => 'Turkey',
            'city' => 'Istanbul',
        ]))->assertOk()
            ->assertJsonPath('series.0.visits', 3)
            ->assertJsonPath('breakdown', 'city')
            ->assertJsonPath('places.1.label', 'Ankara');
    }

    public function test_dashboard_numbers_stay_cached_until_refresh_login_or_logout(): void
    {
        $metrics = app(DashboardMetrics::class);
        $query = http_build_query([
            'start' => '2026-12-03',
            'end' => '2026-12-03',
        ]);

        $this->actingAs($this->admin)
            ->getJson('/api/dashboard/counters?'.$query)
            ->assertOk()
            ->assertJsonPath('series.0.visits', 4);

        $this->assertTrue($metrics->stored($this->admin));

        $this->visit($this->east, '2026-12-03', '10.0.0.9', 6, 'Turkey', 'Istanbul');

        $this->actingAs($this->admin)
            ->getJson('/api/dashboard/counters?'.$query)
            ->assertOk()
            ->assertJsonPath('series.0.visits', 4);

        $this->actingAs($this->admin)
            ->postJson('/api/dashboard/refresh?'.$query)
            ->assertOk()
            ->assertJsonPath('series.0.visits', 10);

        $this->postJson('/api/logout')->assertOk();
        $this->assertFalse($metrics->stored($this->admin));

        $this->withSession(app(LoginCaptcha::class)->payload('AB234'))
            ->postJson('/api/login', [
                'email' => 'ada@northwind.test',
                'password' => 'password',
                'captcha' => 'AB234',
            ])->assertOk();

        $this->assertTrue($metrics->stored($this->admin));
    }

    private function visit(WebSite $website, string $date, string $ip, int $count, string $country = 'Turkey', string $city = 'Istanbul'): void
    {
        Counter::factory()->create([
            'company_id' => $website->company_id,
            'website_id' => $website->id,
            'date' => $date,
            'ip_address' => $ip,
            'count' => $count,
            'country' => $country,
            'city' => $city,
        ]);
    }

    /**
     * @param  array<int, array{date: string, visits: int, visitors: int}>  $series
     */
    private function visits(array $series, string $date): int
    {
        foreach ($series as $point) {
            if ($point['date'] === $date) {
                return (int) $point['visits'];
            }
        }

        return 0;
    }

    /**
     * @param  array<int, array{date: string, visits: int, visitors: int}>  $series
     */
    private function visitors(array $series, string $date): int
    {
        foreach ($series as $point) {
            if ($point['date'] === $date) {
                return (int) $point['visitors'];
            }
        }

        return 0;
    }
}
