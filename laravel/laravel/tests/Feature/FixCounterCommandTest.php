<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Counter;
use App\Models\Customer;
use App\Models\WebSite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FixCounterCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_counter_is_assigned_to_one_of_the_three_websites(): void
    {
        $customer = Customer::factory()->create();
        Company::factory()->create(['id' => 2, 'customer_id' => $customer->id, 'name' => 'Company 2']);
        Company::factory()->create(['id' => 3, 'customer_id' => $customer->id, 'name' => 'Company 3']);
        Company::factory()->create(['id' => 4, 'customer_id' => $customer->id, 'name' => 'Company 4']);

        WebSite::factory()->create(['id' => 1, 'company_id' => 2, 'domain' => 'one.example']);
        WebSite::factory()->create(['id' => 2, 'company_id' => 3, 'domain' => 'two.example']);
        WebSite::factory()->create(['id' => 3, 'company_id' => 4, 'domain' => 'three.example']);

        Counter::factory()->count(40)->create([
            'company_id' => 2,
            'website_id' => 1,
        ]);

        $this->artisan('fixcounter')->assertSuccessful();

        $pairs = [
            1 => 2,
            2 => 3,
            3 => 4,
        ];

        $this->assertSame(40, Counter::query()->count());
        $this->assertSame(0, Counter::query()->whereNotIn('website_id', array_keys($pairs))->count());
        $this->assertTrue(Counter::query()->where('website_id', 2)->exists());
        $this->assertTrue(Counter::query()->where('website_id', 3)->exists());

        Counter::query()->each(function (Counter $counter) use ($pairs): void {
            $this->assertSame($pairs[$counter->website_id], $counter->company_id);
        });
    }

    public function test_the_command_stops_when_a_website_does_not_match(): void
    {
        $this->artisan('fixcounter')->assertFailed();
        $this->assertSame(0, Counter::query()->count());
    }
}
