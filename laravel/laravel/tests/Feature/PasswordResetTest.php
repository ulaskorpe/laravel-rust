<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC = 'If an account exists for this email address, we have sent a password reset link.';

    public function test_reset_link_is_sent_to_an_existing_account(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'ada@example.test']);

        $this->postJson('/api/forgot-password', ['email' => 'ada@example.test'])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC);

        Notification::assertSentTo($user, ResetPasswordNotification::class);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'ada@example.test']);
    }

    public function test_unknown_email_gets_the_same_response_and_no_mail(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.test'])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC);

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'nobody@example.test']);
    }

    public function test_suspended_account_gets_the_same_response_but_no_mail(): void
    {
        Notification::fake();
        $company = Company::factory()->create();
        $user = User::factory()->for($company)->create(['email' => 'suspended@example.test']);
        $company->suspend();

        $this->postJson('/api/forgot-password', ['email' => 'suspended@example.test'])
            ->assertOk()
            ->assertJsonPath('message', self::GENERIC);

        Notification::assertNotSentTo($user, ResetPasswordNotification::class);
    }

    public function test_generic_message_is_translated_for_turkish(): void
    {
        Notification::fake();

        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.test'], ['X-Locale' => 'tr'])
            ->assertOk()
            ->assertJsonPath('message', 'Bu e-posta adresine ait bir hesap varsa şifre sıfırlama bağlantısı gönderdik.');
    }

    public function test_forgot_password_is_throttled_per_ip(): void
    {
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/forgot-password', ['email' => 'nobody@example.test'])->assertOk();
        }

        $this->postJson('/api/forgot-password', ['email' => 'nobody@example.test'])->assertStatus(429);
    }

    public function test_forgot_password_validates_the_email(): void
    {
        $this->postJson('/api/forgot-password', ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_reset_mail_is_queued(): void
    {
        $this->assertContains(ShouldQueue::class, class_implements(ResetPasswordNotification::class));
    }

    public function test_reset_mail_links_to_the_spa_reset_page(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.test']);
        $notification = new ResetPasswordNotification('plain-token');

        $html = (string) $notification->toMail($user)->render();
        $expected = rtrim(config('app.url'), '/').'/auth/reset-password/plain-token?email='.urlencode('ada@example.test');

        $this->assertStringContainsString($expected, $html);
    }

    public function test_valid_token_resets_the_password_and_is_consumed(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.test', 'password' => 'old-password']);
        $token = Password::broker()->createToken($user);

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'ada@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
        $this->assertSame(0, DB::table('password_reset_tokens')->where('email', 'ada@example.test')->count());

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'ada@example.test',
            'password' => 'another-password',
            'password_confirmation' => 'another-password',
        ])->assertUnprocessable();
    }

    public function test_invalid_token_does_not_change_the_password(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.test', 'password' => 'old-password']);

        $this->postJson('/api/reset-password', [
            'token' => 'wrong-token',
            'email' => 'ada@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_reset_requires_a_confirmed_password_of_at_least_six_characters(): void
    {
        $this->postJson('/api/reset-password', [
            'token' => 'token',
            'email' => 'ada@example.test',
            'password' => 'short',
            'password_confirmation' => 'different',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
    }

    public function test_suspended_account_cannot_reset_its_password(): void
    {
        $user = User::factory()->create(['email' => 'ada@example.test', 'password' => 'old-password']);
        $token = Password::broker()->createToken($user);
        $user->suspend();

        $this->postJson('/api/reset-password', [
            'token' => $token,
            'email' => 'ada@example.test',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('email');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
    }

    public function test_signed_in_users_cannot_request_a_reset(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/forgot-password', ['email' => $user->email])
            ->assertRedirect();
    }

    public function test_password_pages_render_the_spa_shell_for_guests(): void
    {
        $this->withoutVite();

        $this->get('/auth/forgot-password')->assertOk()->assertViewIs('app');
        $this->get('/auth/reset-password/some-token?email=ada@example.test')->assertOk()->assertViewIs('app');
    }
}
