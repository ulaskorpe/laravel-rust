<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_name_and_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Ada Lovelace',
            'password' => 'password',
        ]);

        $this->actingAs($user)
            ->patchJson('/api/profile', ['name' => 'Ada Byron'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Ada Byron');

        $this->assertSame('Ada Byron', $user->fresh()->name);

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'other-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->actingAs($user)
            ->putJson('/api/profile/password', [
                'current_password' => 'password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }
}
