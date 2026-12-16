<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Country;

class AdminCustomerController extends Controller
{
    private $submit_form = true;
    
    public function customerSettings()
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);
       
        $adminUser = Auth::guard('admin')->user();
        
        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Sadece kendi customer_id'sine erişebilir
        if (!$adminUser->customer_id) {
            return redirect()->route('dashboard');
        }
        */

        // Geçici olarak ilk customer'ı getir (güvenlik kontrolleri devre dışı)
        $customer = Customer::with(['settings'])->where('id',$adminUser->customer_id)->first();
        if (!$customer && $adminUser->customer_id) {
            $customer = Customer::with(['settings'])->findOrFail($adminUser->customer_id);
        } elseif (!$customer) {
            return redirect()->route('dashboard')->with('error', 'Müşteri bulunamadı.');
        }
        
        // Services ve countries'i view'a gönder (info tab'ında kullanılıyor)
        $services = Service::all();
        $countries = Country::all();
        
        return view('admin_panel.customers.update', [
            'customer' => $customer,
            'selectedLink' => 'customer-settings',
            'services' => $services,
            'countries' => $countries,
            'submit' => $this->submit_form,
            'showOnlyInfoAndSettings' => true // Sadece info ve settings tablarını göster
        ]);
    }
    
    /**
     * Admin için müşteri güncelleme (sadece kendi customer'ını güncelleyebilir)
     */
    public function customerSettingsPost(Request $request)
    {

        
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
      
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $adminUser = Auth::guard('admin')->user();
        
        // Sadece kendi customer_id'sine erişebilir
        if (!$adminUser->customer_id) {
            return redirect()->route('dashboard');
        }

        $id = $adminUser->customer_id;
        
        // Güvenlik kontrolü - sadece kendi customer_id'sini güncelleyebilir
        if ($id != $adminUser->customer_id) {
            return redirect()->route('dashboard');
        }

        $request->validate([
            'name' => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone_number' => 'required|string|max:20',
            'email' => 'required|email|max:255',
            'nationality' => 'nullable|integer|exists:countries,id',
        ]);

        $customer = Customer::findOrFail($id);
        
        // Güvenlik kontrolleri geçici olarak devre dışı - her zaman başarılı sonuç dönecek
        // TODO: Güvenlik kontrolleri tekrar aktif edilecek
        /*
        // Ekstra güvenlik kontrolü
        if ($customer->id != $adminUser->customer_id) {
            return redirect()->route('dashboard');
        }
        */

        if(!env('DEMO_MODE')){
        // // Slug ve UUID güncellenmez - sadece diğer alanlar güncellenir
        $customer->update([
            'name' => $request->name,
            'company_name' => $request->company_name ?? null,
            'phone_number' => $request->phone_number,
            'email' => $request->email,
            'nationality' => $request->nationality ?? null,
            // services ve banned_until admin için güncellenmez
            // slug ve uuid alanları update array'inde yok - bu sayede değişmez
        ]);
    }

        // AJAX isteği için JSON response döndür
        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => __('profile.info_updated'),
            ]);
        }

        return redirect()->route('customer-settings')
            ->with('success', __('profile.info_updated'));
    }
}
