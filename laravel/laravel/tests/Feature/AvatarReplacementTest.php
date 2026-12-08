<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AvatarReplacementTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploading_a_new_avatar_replaces_the_previous_file(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/api/settings/avatar', ['avatar' => UploadedFile::fake()->image('first.jpg')])
            ->assertOk();

        $first = $user->setting()->first()->avatar;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($user)
            ->post('/api/settings/avatar', ['avatar' => UploadedFile::fake()->image('second.png')])
            ->assertOk();

        $second = $user->setting()->first()->avatar;

        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }

    public function test_setting_belongs_to_its_user(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($user->setting()->first()->user->is($user));
    }

    public function test_avatar_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/settings/avatar', ['avatar' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('avatar');

        $this->assertNull($user->setting()->first()->avatar);
    }
}
