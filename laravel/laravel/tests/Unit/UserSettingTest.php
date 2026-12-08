<?php

namespace Tests\Unit;

use App\Models\UserSetting;
use PHPUnit\Framework\TestCase;

class UserSettingTest extends TestCase
{
    public function test_avatar_url_is_null_when_no_avatar_is_stored(): void
    {
        $this->assertNull((new UserSetting)->avatarUrl());
        $this->assertNull((new UserSetting(['avatar' => '']))->avatarUrl());
    }

    public function test_avatar_url_points_to_the_public_storage_path(): void
    {
        $setting = new UserSetting(['avatar' => 'avatars/1/face.jpg']);

        $this->assertSame('/storage/avatars/1/face.jpg', $setting->avatarUrl());
    }
}
