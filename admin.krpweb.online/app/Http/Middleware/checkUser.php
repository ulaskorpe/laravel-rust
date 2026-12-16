<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
class checkUser
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if(Auth::user() == null || Session::get('user_code') == null){
            Auth::logout();
            Cookie::queue('remember_me', '',0);
             return redirect(route('index'));
        }
        
        $user = Auth::user();
        
        // Kullanıcı yasaklı mı kontrol et - eğer yasaklıysa logout yap
        if($user->banned_until && \Carbon\Carbon::parse($user->banned_until)->isFuture()){
            Auth::logout();
            Cookie::queue('remember_me', '',0);
            Session::forget('user_code');
            return redirect(route('index'))
                ->with('error', 'Hesabınız yasaklanmıştır.');
        }
        
        view()->share([]);
        
        return $next($request);
    }
}
