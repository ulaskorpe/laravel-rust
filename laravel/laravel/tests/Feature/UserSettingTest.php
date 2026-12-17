<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_user_creates_one_setting(): void
    {
        $user = User::factory()->create();

        $setting = $user->setting()->first();

        $this->assertNotNull($setting);
        $this->assertSame(1, UserSetting::query()->where('user_id', $user->id)->count());
        $this->assertSame([
            'color' => 'emerald',
            'surface' => null,
            'preset' => 'Aura',
            'menu_mode' => 'static',
            'dark_light' => 'light',
        ], $setting->appearance);
        $this->assertSame('en', $setting->lang);
        $this->assertNull($setting->avatar);
    }

    public function test_user_can_store_language_theme_and_avatar(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->patchJson('/api/settings', [
                'lang' => 'tr',
                'appearance' => [
                    'color' => 'blue',
                    'surface' => 'zinc',
                    'preset' => 'Lara',
                    'menu_mode' => 'overlay',
                    'dark_light' => 'dark',
                ],
            ])
            ->assertOk()
            ->assertJsonPath('settings.lang', 'tr')
            ->assertJsonPath('settings.appearance.color', 'blue')
            ->assertJsonPath('settings.appearance.surface', 'zinc')
            ->assertJsonPath('settings.appearance.preset', 'Lara')
            ->assertJsonPath('settings.appearance.menu_mode', 'overlay')
            ->assertJsonPath('settings.appearance.dark_light', 'dark');

        $this->actingAs($user)
            ->post('/api/settings/avatar', [
                'avatar' => UploadedFile::fake()->image('face.jpg'),
            ])
            ->assertOk()
            ->assertJsonPath('settings.lang', 'tr');

        $setting = $user->setting()->first();
        $this->assertNotNull($setting->avatar);
        Storage::disk('public')->assertExists($setting->avatar);

        $this->actingAs($user)
            ->get('/')
            ->assertOk()
            ->assertSee('class="app-dark"', false);

        $this->actingAs($user)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('user.settings.appearance.color', 'blue')
            ->assertJsonPath('user.settings.appearance.dark_light', 'dark')
            ->assertJsonPath('user.settings.lang', 'tr')
            ->assertJsonPath('user.settings.avatar_url', '/storage/'.$setting->avatar);
    }
}
