<?php

namespace App\Observers;

use App\Models\User;
use App\Models\UserSetting;

class UserObserver
{
    /**
     * Each account starts with its own settings row.
     */
    public function created(User $user): void
    {
        $user->setting()->create([
            'appearance' => UserSetting::DEFAULT_APPEARANCE,
            'lang' => 'en',
        ]);
    }
}
