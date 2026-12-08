<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PasswordResetController extends Controller
{
    /**
     * Send a reset link. The answer is the same whether or not the email belongs to an
     * account, and suspended accounts get no mail, so the response reveals nothing.
     */
    public function sendLink(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::broker()->sendResetLink(
            $request->only('email'),
            function (User $user, #[\SensitiveParameter] string $token): void {
                if (! $user->isSuspended()) {
                    $user->sendPasswordResetNotification($token);
                }
            },
        );

        return response()->json([
            'message' => __('If an account exists for this email address, we have sent a password reset link.'),
        ]);
    }

    /**
     * Set a new password from a reset link.
     */
    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(6)->max(255)],
        ]);

        $status = Password::broker()->reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, #[\SensitiveParameter] string $password): void {
                if ($user->isSuspended()) {
                    throw ValidationException::withMessages([
                        'email' => __('This account is suspended.'),
                    ]);
                }

                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json([
            'message' => __($status),
        ]);
    }
}
