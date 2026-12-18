<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * One sign-in attempt or sign-out. user_id is a plain integer because users live on the main database.
 */
#[Fillable(['user_id', 'email', 'event', 'ip_address', 'user_agent'])]
class LoginLog extends Model
{
    public const LOGIN = 'login';

    public const LOGOUT = 'logout';

    public const FAILED = 'failed';

    public const SUSPENDED = 'suspended';

    public const EVENTS = [self::LOGIN, self::LOGOUT, self::FAILED, self::SUSPENDED];

    public const UPDATED_AT = null;

    protected $connection = 'activity';

    public static function record(string $event, Request $request, ?User $user = null, ?string $email = null): self
    {
        return static::query()->create([
            'user_id' => $user?->getKey(),
            'email' => $user?->email ?? $email,
            'event' => $event,
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 490, ''),
        ]);
    }
}
