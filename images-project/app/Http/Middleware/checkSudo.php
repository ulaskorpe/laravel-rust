<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Role;
class checkSudo
{
    /**
     * Handle an incoming request. //
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Admin guard ile kontrol et
        if(!Auth::guard('admin')->check()){
            Session::forget('admin_code');
            Auth::guard('admin')->logout();
            die();
            //return redirect()->route('admin-login');
        }

        $adminUser = Auth::guard('admin')->user();

        // role_id = 1 kontrolü (sudo rolü)
        if($adminUser->role_id != 1){
            Session::forget('admin_code');
            Auth::guard('admin')->logout();
            die();
           // return redirect()->route('admin-login');
        }

        return $next($request);
    }
}
