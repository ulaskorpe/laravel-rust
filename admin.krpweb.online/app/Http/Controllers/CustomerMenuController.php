<?php

namespace App\Http\Controllers;

use App\Models\CustomerMenu;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use App\Traits\HttpResponses;

class CustomerMenuController extends Controller
{
    use HttpResponses;

    /**
     * Sudo kontrolü - tüm metodlarda çalışır
     */
    private function checkSudo()
    {
        $adminUser = Auth::guard('admin')->user();
        if (!$adminUser || $adminUser->role_id != 1) {
            abort(403, 'Bu işlem için sudo yetkisi gereklidir.');
        }
    }

    
    private $submit_form = false ;

    /**
     * Customer Menu listesi
     */
    public function index()
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        // Session'dan customer_id ve website_id al
        $sessionCustomerId = Session::get('customer_id');
        $sessionWebsiteId = Session::get('website_id');

        $query = CustomerMenu::with(['customer', 'website']);

        // Customer_id session'da varsa filtrele
        if ($sessionCustomerId) {
            $query->where('customer_id', $sessionCustomerId);
        }

        // Website_id session'da varsa filtrele
        if ($sessionWebsiteId) {
            $query->where('website_id', $sessionWebsiteId);
        }

        $customerMenus = $query->orderBy('customer_id')
            ->orderBy('count', 'asc')
            ->orderBy('id', 'desc')
            ->get();

        return view('admin_panel.customer_menus.index', [
            'customerMenus' => $customerMenus,
            'selectedLink' => 'customer-menus'
        ]);
    }

    /**
     * Yeni customer menu oluşturma formu
     */
    public function create()
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $customers = Customer::orderBy('name')->get();

        return view('admin_panel.customer_menus.create', [
            'selectedLink' => 'customer-menus',
            'customers' => $customers,
            'submit' => $this->submit_form,
        ]);
    }

    /**
     * Yeni customer menu kaydetme
     */
    public function store(Request $request)
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'website_id' => 'required|exists:web_sites,id',
            'name' => 'required|string|max:255',
            'url' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'count' => 'nullable|integer|min:0',
        ]);

        $customerMenu = CustomerMenu::create([
            'customer_id' => $request->customer_id,
            'website_id' => $request->website_id,
            'name' => $request->name,
            'url' => $request->url,
            'icon' => $request->icon ?? null,
            'count' => $request->count ?? 0,
        ]);

        // Count sıralama mantığı - yeni kayıt eklendiğinde
        if ($request->count && $request->count > 0) {
            CustomerMenu::where('customer_id', $request->customer_id)
                ->where('website_id', $request->website_id)
                ->where('id', '!=', $customerMenu->id)
                ->where('count', '>=', $request->count)
                ->increment('count', 1);
        }

        return redirect()->route('customer-menus.index')
            ->with('success', __('menu.menu_created'));
    }

    /**
     * Customer menu düzenleme formu
     */
    public function edit($id)
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $customerMenu = CustomerMenu::findOrFail($id);
        $customers = Customer::orderBy('name')->get();
        
        // Seçili customer'a ait websites'leri getir
        $websites = [];
        if ($customerMenu->customer_id) {
            $websites = \App\Models\WebSite::where('customer_id', $customerMenu->customer_id)->get();
        }

        return view('admin_panel.customer_menus.edit', [
            'customerMenu' => $customerMenu,
            'selectedLink' => 'customer-menus',
            'customers' => $customers,
            'websites' => $websites,
            'submit' => $this->submit_form,
        ]);
    }

    /**
     * Customer menu güncelleme
     */
    public function update(Request $request, $id)
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $request->validate([
            'customer_id' => 'required|exists:customers,id',
            'website_id' => 'required|exists:web_sites,id',
            'name' => 'required|string|max:255',
            'url' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'count' => 'nullable|integer|min:0',
        ]);

        $customerMenu = CustomerMenu::findOrFail($id);
        $oldCount = $customerMenu->count;
        $oldCustomerId = $customerMenu->customer_id;
        $oldWebsiteId = $customerMenu->website_id;

        // Count sıralama mantığı - güncelleme
        if ($request->count && $request->count != $oldCount) {
            // Customer veya website değişmediyse
            if ($oldCustomerId == $request->customer_id && $oldWebsiteId == $request->website_id) {
                if ($oldCount < $request->count) {
                    // Aşağı taşıma (örn: 2 -> 5)
                    // Eski sıradan yeni sıraya kadar olan kayıtların count'unu 1 azalt
                    CustomerMenu::where('customer_id', $request->customer_id)
                        ->where('website_id', $request->website_id)
                        ->where('id', '!=', $id)
                        ->where('count', '>', $oldCount)
                        ->where('count', '<=', $request->count)
                        ->decrement('count', 1);
                } else {
                    // Yukarı taşıma (örn: 5 -> 2)
                    // Yeni sıradan eski sıraya kadar olan kayıtların count'unu 1 artır
                    CustomerMenu::where('customer_id', $request->customer_id)
                        ->where('website_id', $request->website_id)
                        ->where('id', '!=', $id)
                        ->where('count', '>=', $request->count)
                        ->where('count', '<', $oldCount)
                        ->increment('count', 1);
                }
            } else {
                // Customer veya website değiştiyse eski yerdeki kayıtları düzenle
                // Eski customer/website'deki count >= oldCount olanları decrement et
                CustomerMenu::where('customer_id', $oldCustomerId)
                    ->where('website_id', $oldWebsiteId)
                    ->where('id', '!=', $id)
                    ->where('count', '>', $oldCount)
                    ->decrement('count', 1);

                // Yeni customer/website'deki count >= newCount olanları increment et
                CustomerMenu::where('customer_id', $request->customer_id)
                    ->where('website_id', $request->website_id)
                    ->where('id', '!=', $id)
                    ->where('count', '>=', $request->count)
                    ->increment('count', 1);
            }
        }

        $customerMenu->update([
            'customer_id' => $request->customer_id,
            'website_id' => $request->website_id,
            'name' => $request->name,
            'url' => $request->url,
            'icon' => $request->icon ?? null,
            'count' => $request->count ?? 0,
        ]);

        return redirect()->route('customer-menus.index')
            ->with('success', __('menu.menu_updated'));
    }

    /**
     * Customer menu silme
     */
    public function destroy($id)
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $customerMenu = CustomerMenu::findOrFail($id);
        $customerMenu->delete();

        return redirect()->route('customer-menus.index')
            ->with('success', __('menu.menu_deleted'));
    }
}
