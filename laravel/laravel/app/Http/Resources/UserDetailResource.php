<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

class UserDetailResource extends UserResource
{
    /**
     * The list payload plus what the user page needs: settings and where a suspension comes from.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'created_at' => $this->created_at?->toJSON(),
            'email_verified_at' => $this->email_verified_at?->toJSON(),
            'settings' => $this->setting?->toSettingsArray(),
            'suspension' => [
                'user' => $this->suspended?->toJSON(),
                'company' => $this->company?->suspended?->toJSON(),
                'customer' => $this->company?->customer?->suspended?->toJSON(),
            ],
        ]);
    }
}
