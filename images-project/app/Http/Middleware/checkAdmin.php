<?php

namespace App\Http\Middleware;
//use Illuminate\Support\Facades\Cookie;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use Illuminate\Support\Facades\Cookie;
//use App\Models\User;
use App\Models\Role;
use App\Models\Customer;
use App\Models\WebSite;
use Carbon\Carbon;
class checkAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Admin guard ile kontrol et
        if(!Auth::guard('admin')->check() || empty(Session::get('admin_code'))){
            Session::forget('admin_code');
            Auth::guard('admin')->logout();
            Cookie::queue('remember_admin_code', '',0);
            return redirect()->route('admin-login');
        }

        $adminUser = Auth::guard('admin')->user();
       
        // Admin code kontrolü
        if(empty($adminUser->admin_code) || $adminUser->admin_code == 0){
            Session::forget('admin_code');
            Auth::guard('admin')->logout();
            Cookie::queue('remember_admin_code', '',0);
            return redirect()->route('admin-login');
        }
        
        // Kullanıcı yasaklı mı kontrol et - eğer yasaklıysa logout yap
        if($adminUser->banned_until && Carbon::parse($adminUser->banned_until)->isFuture()){
            Session::forget('admin_code');
            Auth::guard('admin')->logout();
            Cookie::queue('remember_admin_code', '',0);
            return redirect()->route('admin-login')
                ->with('error', 'Hesabınız yasaklanmıştır. Giriş yapamazsınız.');
        }

        // Dil ayarını kontrol et ve uygula
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $data = [
            'role'=> Role::find($adminUser->role_id)
        ];

        // Sudo yetkisi kontrolü (role_id = 1)
        $isSudo = $adminUser->role_id == 1;
        
        // Müşterileri getir - sudo ise tümü, değilse sadece kendi customer'ı
        if ($isSudo) {
            $krp_customers = Customer::all();
        } else {
            // Sudo değilse sadece kendi customer'ını göster
            if ($adminUser->customer_id) {
                $krp_customers = Customer::where('id', $adminUser->customer_id)->get();
            } else {
                $krp_customers = collect([]);
            }
        }
        
        // Seçili customer_id'ye göre websites getir
        // Sudo ise session'daki customer_id'yi kullan, değilse kendi customer_id'sini kullan
        $selectedCustomerId = $isSudo ? Session::get('customer_id') : $adminUser->customer_id;
        $krp_websites = [];
        if ($selectedCustomerId) {
            $krp_websites = WebSite::where('customer_id', $selectedCustomerId)->get();
            
            // Sudo olmayan admin için website_id yoksa ilk website'i otomatik seç
            if (!$isSudo && !Session::has('website_id') && $krp_websites->count() > 0) {
                $firstWebsite = $krp_websites->first();
                Session::put('website_id', $firstWebsite->id);
            }
        }

        // Admin customer bilgisini getir
        $adminCustomer = null;
        if ($adminUser->customer_id) {
            $adminCustomer = Customer::find($adminUser->customer_id);
        }

        view()->share([
            'langs'=> ['TR','EN'],
            'data'=>$data,
            'product_count'=> Product::whereNull('verified')->count(),
            'admin_code'=>$adminUser->admin_code,
            'krp_customers'=> $krp_customers,
            'krp_websites'=> $krp_websites,
            'is_sudo'=> $isSudo,
            'admin_customer_id'=> $adminUser->customer_id,
            'admin_customer'=> $adminCustomer
        ]);

        return $next($request);
    }
}
