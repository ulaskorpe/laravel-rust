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
use App\Models\Type;
use App\Models\CustomerMenu;
use App\Models\Message;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use App\Models\Contact;
use App\Models\Comment;
use App\Models\Keyword;
use App\Models\ToDo;
class checkAdmin
{

    
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {

        // if (extension_loaded('sqlite3')) {
        //     echo "SQLite aktif 🚀";
        // } else {
        //     echo "SQLite yok 😢";
        // }

        // die();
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

            // Sudo değilse sadece kendi customer'ını göster
            if ($adminUser->customer_id) {
                $krp_customers = Customer::where('id', $adminUser->customer_id)->get();
            } else {
                $krp_customers = collect([]);
            }


        // Seçili customer_id'ye göre websites getir
        // Her zaman login olmuş kullanıcının customer_id'sini kullan
        $selectedCustomerId = $adminUser->customer_id;
        $krp_websites = [];
        $selectedWebsiteId = null;

        if ($selectedCustomerId) {
            $adminCustomer = Customer::find($selectedCustomerId);
            if ($adminCustomer) {
                $krp_websites = $adminCustomer->websites;
                // Her zaman login olmuş kullanıcının customer_id'sine ait websites'lerin ilkini kullan
                if ($krp_websites->count() > 0) {
                    $selectedWebsiteId = $krp_websites->first()->id;
                }
            }
        }

        // Admin customer bilgisini getir
        $adminCustomer = null;
        if ($adminUser->customer_id) {
            $adminCustomer = Customer::find($adminUser->customer_id);
        }

        // Type kayıtlarını getir - customer_id ve website_id'ye göre
        $menuTypes = collect([]);

        if ($selectedCustomerId && $selectedWebsiteId) {
            $menuTypes = Type::where('customer_id', $selectedCustomerId)
                ->where('website_id', $selectedWebsiteId)
                ->where('show_in_menu', true)
                ->where('active', true)
                ->orderBy('count', 'asc')
                ->get();
        }

        // CustomerMenu kayıtlarını getir - customer_id ve website_id'ye göre
        $customerMenus = collect([]);

        if ($selectedCustomerId && $selectedWebsiteId) {
            $customerMenus = CustomerMenu::where('customer_id', $selectedCustomerId)
                ->where('website_id', $selectedWebsiteId)
                ->orderBy('count', 'asc')
                ->get();
        }

        // Okunmamış gelen mesaj sayısı (is_read kolonu boolean veya datetime olabilir)
        $unreadMessagesQuery = Message::where('to_user_id', $adminUser->id)
            ->whereNull('to_deleted');

        $isReadColumnType = Schema::getColumnType('messages', 'is_read');
        if (in_array($isReadColumnType, ['datetime', 'timestamp', 'datetimetz', 'timestamptz'], true)) {
            $unreadMessagesQuery->whereNull('is_read');
        } else {
            $unreadMessagesQuery->where(function ($q) {
                $q->where('is_read', 0)->orWhereNull('is_read');
            });
        }

        $unreadMessageCount = $unreadMessagesQuery->count();

        // Okunmamış contact (kullanıcı iletişim) sayısı - customer_id ile
        $unreadContactCount = 0;
        if ($adminUser->customer_id) {
            $unreadContactCount = Contact::where('customer_id', $adminUser->customer_id)
                ->where(function ($q) {
                    $q->where('is_read', 0)->orWhereNull('is_read');
                })
                ->count();
        }
        $totalUnreadCount = $unreadMessageCount + $unreadContactCount;

        // Onay bekleyen yorum sayısı ve listesi (customer_id ile)
        $pendingCommentsCount = 0;
        $pendingComments = collect([]);
        if ($adminUser->customer_id) {
            $pendingCommentsCount = Comment::where('customer_id', $adminUser->customer_id)
                ->where('approved', false)
                ->count();
            $pendingComments = Comment::where('customer_id', $adminUser->customer_id)
                ->where('approved', false)
                ->with('post')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();
        }

        // Onay bekleyen ürün sayısı (verified = null, customer_id ile)
        $pendingProductsCount = 0;
        if ($adminUser->customer_id) {
            $pendingProductsCount = Product::where('customer_id', $adminUser->customer_id)
                ->whereNull('verified')
                ->count();
        }

        // Onay bekleyen etiket sayısı (approved = 0, sadece customer_id ile)
        $pendingKeywordsCount = 0;
        if ($adminUser->customer_id) {
            $pendingKeywordsCount = Keyword::where('customer_id', $adminUser->customer_id)
                ->where('approved', 0)
                ->count();
        }

        // Tamamlanmamış görevler: customer_id, date < now, is_completed null (datetime karşılaştırma)
        $incompleteTodosCount = 0;
        if ($adminUser->customer_id) {
            $incompleteTodosCount = ToDo::where('customer_id', $adminUser->customer_id)
                ->where('is_deleted', false)
                ->where('date', '<', Carbon::now()->startOfDay()->format('Y-m-d H:i:s'))
                ->whereNull('is_completed')
                ->count();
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
            'admin_customer'=> $adminCustomer,
            'menu_types'=> $menuTypes,
            'customer_menus'=> $customerMenus,
            'selected_website_id'=> $selectedWebsiteId,
            'unread_message_count' => $unreadMessageCount,
            'unread_contact_count' => $unreadContactCount,
            'total_unread_count' => $totalUnreadCount,
            'pending_comments_count' => $pendingCommentsCount,
            'pending_comments' => $pendingComments,
            'pending_products_count' => $pendingProductsCount,
            'pending_keywords_count' => $pendingKeywordsCount,
            'incomplete_todos_count' => $incompleteTodosCount,
        ]);

        return $next($request);
    }
}
