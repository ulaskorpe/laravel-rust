<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }
        
        // Admin panel istekleri için admin-login route'una yönlendir
        if ($request->is('admin-panel*')) {
            return route('admin-login');
        }
        
        // Front-end için varsayılan login route'u (eğer varsa)
        return route('admin-login');
    }
}
