<?php

namespace App\Http\Controllers;

use App\Models\CustomerMenu;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use App\Traits\HttpResponses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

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
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        try {
            // Title alanlarını hazırla
            $titleTr = $request->input('title_tr');
            $titleEn = $request->input('title_en');

            $validated = $request->validate([
                'customer_id' => ['required', 'integer', 'exists:customers,id'],
                'website_id' => ['required', 'integer', 'exists:web_sites,id'],
                'title_tr' => ['required', 'string', 'max:255'],
                'title_en' => ['required', 'string', 'max:255'],
                'url' => ['required', 'string', 'max:255'],
                'icon' => ['nullable', 'string', 'max:255'],
                'count' => ['required', 'integer', 'min:1'],
            ]);

            // Title JSON yapısını oluştur
            $validated['title'] = [
                'tr' => $titleTr,
                'en' => $titleEn,
            ];

            $customerMenu = CustomerMenu::create($validated);

            // Count sıralama mantığı - yeni kayıt eklendiğinde
            if ($validated['count'] && $validated['count'] > 0) {
                CustomerMenu::where('customer_id', $validated['customer_id'])
                    ->where('website_id', $validated['website_id'])
                    ->where('id', '!=', $customerMenu->id)
                    ->where('count', '>=', $validated['count'])
                    ->increment('count', 1);
            }

            $message = __('menu.menu_created');
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'success',
                    'message' => $message,
                ]);
            }

            return redirect()->route('customer-menus.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Bir hata oluştu: ' . $e->getMessage(),
                ], 500);
            }
            
            return redirect()
                ->back()
                ->with('error', 'Bir hata oluştu: ' . $e->getMessage());
        }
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
    public function update(Request $request, $id): RedirectResponse|JsonResponse
    {
        $this->checkSudo();
        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        try {
            $customerMenu = CustomerMenu::findOrFail($id);
            
            // Title alanlarını hazırla
            $titleTr = $request->input('title_tr');
            $titleEn = $request->input('title_en');

            // Validation kuralları - update mode'da customer_id ve website_id yok
            $validationRules = [
                'title_tr' => ['required', 'string', 'max:255'],
                'title_en' => ['required', 'string', 'max:255'],
                'url' => ['required', 'string', 'max:255'],
                'icon' => ['nullable', 'string', 'max:255'],
                'count' => ['required', 'integer', 'min:1'],
            ];

            $validated = $request->validate($validationRules);

            // Title JSON yapısını oluştur
            $validated['title'] = [
                'tr' => $titleTr,
                'en' => $titleEn,
            ];

            // Update mode'da customer_id ve website_id değiştirilemez, model'den alınır
            $customerId = $customerMenu->customer_id;
            $websiteId = $customerMenu->website_id;

            $oldCount = $customerMenu->count;

            // Count sıralama mantığı - güncelleme
            if ($validated['count'] && $validated['count'] != $oldCount) {
                // Customer ve website değişmediği için aynı data set içinde sıralama değişti
                if ($oldCount < $validated['count']) {
                    // Aşağı taşıma (örn: 2 -> 5)
                    CustomerMenu::where('customer_id', $customerId)
                        ->where('website_id', $websiteId)
                        ->where('id', '!=', $id)
                        ->where('count', '>', $oldCount)
                        ->where('count', '<=', $validated['count'])
                        ->decrement('count', 1);
                } else {
                    // Yukarı taşıma (örn: 5 -> 2)
                    CustomerMenu::where('customer_id', $customerId)
                        ->where('website_id', $websiteId)
                        ->where('id', '!=', $id)
                        ->where('count', '>=', $validated['count'])
                        ->where('count', '<', $oldCount)
                        ->increment('count', 1);
                }
            }

            $customerMenu->update($validated);

            $message = __('menu.menu_updated');
            
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'success',
                    'message' => $message,
                ]);
            }

            return redirect()->route('customer-menus.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            if ($request->ajax() || $request->wantsJson() || $request->header('X-Requested-With') === 'XMLHttpRequest') {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Bir hata oluştu: ' . $e->getMessage(),
                ], 500);
            }
            
            return redirect()
                ->back()
                ->with('error', 'Bir hata oluştu: ' . $e->getMessage());
        }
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
