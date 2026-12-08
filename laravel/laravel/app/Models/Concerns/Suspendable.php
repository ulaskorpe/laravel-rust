<?php

namespace App\Models\Concerns;

trait Suspendable
{
    public function suspend(): void
    {
        $this->forceFill(['suspended' => now()])->save();
    }

    public function unsuspend(): void
    {
        $this->forceFill(['suspended' => null])->save();
    }
}
