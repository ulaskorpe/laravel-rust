<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LoginCaptcha;
use Illuminate\Http\JsonResponse;

class CaptchaController extends Controller
{
    /**
     * Issue a one-time image code for the login form.
     */
    public function show(LoginCaptcha $captcha): JsonResponse
    {
        return response()
            ->json(['image' => $captcha->issue()])
            ->header('Cache-Control', 'no-store');
    }
}
