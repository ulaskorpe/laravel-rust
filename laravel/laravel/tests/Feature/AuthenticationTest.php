<?php

namespace Tests\Feature;

use App\Enums\Role as RoleEnum;
use App\Models\Company;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\LoginCaptcha;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Testing\TestResponse;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get('/uikit/table')->assertRedirect(route('login'));
        $this->get('/auth/login')->assertOk();
    }

    public function test_staff_can_sign_in_and_open_the_application(): void
    {
        $superAdmin = $this->userWithRole(RoleEnum::SuperAdmin, [
            'email' => 'ulaskorpe@admin.com',
            'password' => '123123',
        ]);
        $admin = $this->userWithRole(RoleEnum::Admin);

        $this->postLogin([
            'email' => 'ulaskorpe@admin.com',
            'password' => '123123',
        ])->assertOk()
            ->assertJsonPath('user.email', 'ulaskorpe@admin.com')
            ->assertJsonPath('user.roles.0', RoleEnum::SuperAdmin->value);

        $this->assertAuthenticatedAs($superAdmin);
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $superAdmin->id,
            'email' => 'ulaskorpe@admin.com',
            'event' => LoginLog::LOGIN,
        ], 'activity');
        $this->get('/')->assertOk();
        $this->get('/uikit/table')->assertOk();

        $this->actingAs($admin)->get('/pages/crud')->assertOk();
    }

    public function test_a_regular_user_can_sign_in_but_cannot_open_application_routes(): void
    {
        $user = $this->userWithRole(RoleEnum::User, [
            'email' => 'member@example.com',
            'password' => 'password',
        ]);

        $this->postLogin([
            'email' => 'member@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.roles.0', RoleEnum::User->value);

        $this->actingAs($user)->get('/')->assertOk();
        $this->actingAs($user)->get('/landing')->assertOk();
        $this->actingAs($user)->get('/auth/login')->assertRedirect('/');
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $this->userWithRole(RoleEnum::SuperAdmin, [
            'email' => 'ulaskorpe@admin.com',
            'password' => '123123',
        ]);

        $this->postLogin([
            'email' => 'ulaskorpe@admin.com',
            'password' => 'wrong-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('login_logs', [
            'user_id' => null,
            'email' => 'ulaskorpe@admin.com',
            'event' => LoginLog::FAILED,
        ], 'activity');
    }

    public function test_a_suspended_account_cannot_sign_in(): void
    {
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create([
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);
        $user->assignRole(Role::findByName(RoleEnum::Admin->value));
        $company->suspend();

        $this->postLogin([
            'email' => 'ada@example.com',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $user->id,
            'event' => LoginLog::SUSPENDED,
        ], 'activity');

        $company->unsuspend();
        $user->suspend();

        $this->actingAs($user)->get('/')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_session_payload_names_the_company_used_in_the_panel_title(): void
    {
        $company = Company::factory()->create(['name' => 'Northwind']);
        $admin = User::factory()->for($company)->create([
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);
        $admin->assignRole(Role::findByName(RoleEnum::Admin->value));

        $this->postLogin([
            'email' => 'ada@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.company.name', 'Northwind');

        $this->postJson('/api/logout')->assertOk();

        $superAdmin = User::factory()->create([
            'email' => 'root@example.com',
            'password' => 'password',
        ]);
        $superAdmin->assignRole(Role::findByName(RoleEnum::SuperAdmin->value));

        $this->postLogin([
            'email' => 'root@example.com',
            'password' => 'password',
        ])->assertOk()
            ->assertJsonPath('user.company', null);
    }

    public function test_authenticated_user_can_sign_out(): void
    {
        $admin = $this->userWithRole(RoleEnum::Admin);

        $this->actingAs($admin)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertGuest();
        $this->assertDatabaseHas('login_logs', [
            'user_id' => $admin->id,
            'event' => LoginLog::LOGOUT,
        ], 'activity');
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_requires_a_matching_captcha(): void
    {
        $this->userWithRole(RoleEnum::Admin, [
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);

        $this->withSession(app(LoginCaptcha::class)->payload('AB234'))
            ->postJson('/api/login', [
                'email' => 'ada@example.com',
                'password' => 'password',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');

        $this->assertGuest();

        $this->withSession(app(LoginCaptcha::class)->payload('AB234'))
            ->postJson('/api/login', [
                'email' => 'ada@example.com',
                'password' => 'password',
                'captcha' => 'ZZZZZ',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');

        $this->assertGuest();

        $expired = app(LoginCaptcha::class)->payload('AB234');
        $expired['login_captcha_at'] = now()->subMinutes(11)->getTimestamp();

        $this->withSession($expired)
            ->postJson('/api/login', [
                'email' => 'ada@example.com',
                'password' => 'password',
                'captcha' => 'ab234',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');

        $this->postLogin([
            'email' => 'ada@example.com',
            'password' => 'password',
            'captcha' => 'ab234',
        ], 'AB234')->assertOk();
    }

    public function test_a_captcha_can_be_used_only_once(): void
    {
        $this->userWithRole(RoleEnum::Admin, [
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);

        $this->withSession(app(LoginCaptcha::class)->payload('AB234'))
            ->postJson('/api/login', [
                'email' => 'ada@example.com',
                'password' => 'wrong-password',
                'captcha' => 'AB234',
            ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->postJson('/api/login', [
            'email' => 'ada@example.com',
            'password' => 'password',
            'captcha' => 'AB234',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('captcha');

        $this->assertGuest();
    }

    public function test_captcha_image_is_issued_without_the_answer(): void
    {
        $response = $this->getJson('/api/captcha')->assertOk();

        $image = $response->json('image');
        $this->assertIsString($image);
        $this->assertStringStartsWith('data:image/png;base64,', $image);
        $this->assertNull($response->json('code'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertIsString(session('login_captcha'));
    }

    public function test_remember_me_sets_a_thirty_day_cookie(): void
    {
        $admin = $this->userWithRole(RoleEnum::Admin, [
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);

        $response = $this->postLogin([
            'email' => 'ada@example.com',
            'password' => 'password',
            'remember' => true,
        ])->assertOk();

        $name = Auth::guard('web')->getRecallerName();
        $response->assertCookie($name);
        $cookie = $response->getCookie($name, false);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertGreaterThan(now()->addDays(29)->getTimestamp(), $cookie->getExpiresTime());
        $this->assertLessThan(now()->addDays(31)->getTimestamp(), $cookie->getExpiresTime());
        $this->assertNotEmpty($admin->fresh()->getRememberToken());

        $this->flushSession();

        $this->withUnencryptedCookie($name, $cookie->getValue())
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.email', 'ada@example.com');
    }

    public function test_signing_in_without_remember_me_clears_the_recaller_cookie(): void
    {
        $this->userWithRole(RoleEnum::Admin, [
            'email' => 'ada@example.com',
            'password' => 'password',
        ]);

        $response = $this->postLogin([
            'email' => 'ada@example.com',
            'password' => 'password',
            'remember' => false,
        ])->assertOk();

        $response->assertCookieExpired(Auth::guard('web')->getRecallerName());
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function postLogin(array $payload, string $captcha = 'AB234'): TestResponse
    {
        return $this->withSession(app(LoginCaptcha::class)->payload($captcha))
            ->postJson('/api/login', ['captcha' => $captcha, ...$payload]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function userWithRole(RoleEnum $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->assignRole(Role::findByName($role->value));

        return $user;
    }
}
