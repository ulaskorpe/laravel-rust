<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LoginLog;
use App\Models\User;
use App\Services\DashboardMetrics;
use App\Services\LoginCaptcha;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthenticatedSessionController extends Controller
{
    /**
     * Start a session from an email and password.
     */
    public function store(Request $request, LoginCaptcha $captcha, DashboardMetrics $metrics): JsonResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'captcha' => ['required', 'string', 'max:16'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        if (! $captcha->check($request->string('captcha')->toString())) {
            throw ValidationException::withMessages([
                'captcha' => __('The security code is incorrect.'),
            ]);
        }

        $remember = $request->boolean('remember');

        if (! Auth::attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $remember)) {
            LoginLog::record(LoginLog::FAILED, $request, email: $credentials['email']);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        /** @var User $account */
        $account = $request->user();

        if ($account->isSuspended()) {
            LoginLog::record(LoginLog::SUSPENDED, $request, $account);
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            throw ValidationException::withMessages([
                'email' => __('This account is suspended.'),
            ]);
        }

        $request->session()->regenerate();

        if (! $remember) {
            $this->forgetRememberCookie($account);
        }

        $metrics->refresh($account);
        LoginLog::record(LoginLog::LOGIN, $request, $account);

        return response()->json([
            'user' => $this->userPayload($account),
        ]);
    }

    /**
     * Return the authenticated user.
     */
    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->userPayload($request->user()),
        ]);
    }

    /**
     * End the current session.
     */
    public function destroy(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        if ($request->user() !== null) {
            $metrics->forget($request->user());
            LoginLog::record(LoginLog::LOGOUT, $request, $request->user());
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logged out.',
        ]);
    }

    /**
     * Drop any previous recaller so an unchecked "remember me" cannot keep the old cookie alive.
     */
    private function forgetRememberCookie(User $account): void
    {
        if ($account->getRememberToken()) {
            $account->setRememberToken(Str::random(60));
            $account->save();
        }

        Cookie::queue(Cookie::forget(Auth::guard('web')->getRecallerName()));
    }

    /**
     * @return array{id: int, name: string, email: string, roles: array<int, string>, company: array{id: int, name: string}|null, settings: array{appearance: array{color: string, surface: string|null, preset: string, menu_mode: string, dark_light: string}, lang: string, avatar_url: string|null}}
     */
    private function userPayload(User $user): array
    {
        return $user->toSessionArray();
    }
}
