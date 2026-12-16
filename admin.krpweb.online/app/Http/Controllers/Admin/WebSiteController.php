<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WebSite;
use App\Models\Customer;
use App\Models\Template;
use App\Models\Post;
use App\Models\WebSiteComponent;
use App\Models\Media;
use App\Http\Controllers\Helpers\GeneralHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
use App\Http\Services\ContentServices;

class WebsiteController extends Controller
{
    /**
     * Web siteleri listesi
     */


     private $submit_form = true;
    public function index()
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $websites = WebSite::with(['customer', 'template'])->orderBy('id', 'desc')->get();

        return view('admin_panel.websites.index', [
            'websites' => $websites,
            'selectedLink' => 'sudo-websites'
        ]);
    }

    /**
     * Yeni web sitesi oluşturma formu
     */
    public function create(Request $request)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $customerId = $request->get('customer_id');

        return view('admin_panel.websites.create', [
            'selectedLink' => 'sudo-websites',
            'customerId' => $customerId,
            'submit' => $this->submit_form
        ]);
    }

    /**
     * Yeni web sitesi kaydetme
     */
    public function store(Request $request)
    {

       // return $request->all();
        // DEMO_MODE: veri toplama/DB işlemi yapmadan sadece success dön
        if (env('DEMO_MODE')) {
            return redirect()->back()->with('success', 'Web sitesi başarıyla oluşturuldu.');
        }

        // Template ID için default değer: 0
        $templateId = $request->template_id ?? 0;
        if (empty($templateId) || $templateId == '') {
            $templateId = 0;
        }

        // SEO bilgilerini dil bazlı işle
        $seoInformation = [];
        if ($request->has('seo_information') && is_array($request->seo_information)) {
            $requestSeoInfo = $request->seo_information;
            foreach ($requestSeoInfo as $lang => $langSeoData) {
                if (is_array($langSeoData)) {
                    $seoInformation[$lang] = [
                        'title' => $langSeoData['title'] ?? '',
                        'keywords' => $langSeoData['keywords'] ?? '',
                        'description' => $langSeoData['description'] ?? ''
                    ];
                }
            }
        }

        $website = WebSite::create([
            'customer_id' => $request->customer_id,
            'domain' => $request->domain,
            'template_id' => $templateId,
            'social_media_links' => [],
            'contact_information' => [],
            'seo_information' => $seoInformation,
        ]);

        return redirect()->route('websites.edit', $website->id)->with('success', 'Web sitesi başarıyla oluşturuldu.');
    }

    /**
     * Web sitesi düzenleme formu
     */
    public function edit($id)
    {
      
         
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        $website = WebSite::with('customer')->findOrFail($id);
        if($website->customer_id != auth()->user()->customer_id){
           abort(403, 'Bu web sitesine erişim yetkiniz yok.');
        }



        // suspend_data null ise config'den doldur (DEMO_MODE'da DB yazma)
        if (!env('DEMO_MODE') && is_null($website->suspend_data)) {
            $website->suspend_data = config('app.suspend_data');
            $website->save();
        }

        // Tüm bileşenleri getir
        $components = WebSiteComponent::orderBy('name')->get();

        return view('admin_panel.websites.update', [
            'website' => $website,
            'components' => $components,
            'selectedLink' => 'sudo-websites',
            'submit' => $this->submit_form
        ]);
    }

    /**
     * Web sitesi güncelleme
     */


    /**
     * Site durum (suspend_data) güncelleme
     * POST /admin/websites/{id}/update-status
     */
    public function updateStatus(Request $request, $id)
    {
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        try {
            // Validation - tüm alanlar nullable
            $validated = $request->validate([
            'suspend_data.under_construction.status' => 'nullable',
            'under_construction_banner' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'suspend_data.under_construction.text.TR' => 'nullable|string',
            'suspend_data.under_construction.text.EN' => 'nullable|string',
            'suspend_data.suspend.status' => 'nullable',
            'suspend_banner' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'suspend_data.suspend.text.TR' => 'nullable|string',
            'suspend_data.suspend.text.EN' => 'nullable|string',
        ]);

            // DEMO_MODE: validation sonrası sadece success dön, DB/veri işlemi yok
            if (env('DEMO_MODE')) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'success',
                        'message' => __('profile.profile_updated'),
                    ]);
                }
                return redirect()->route('websites.edit', $id)->with('success', 'Site durumu başarıyla güncellendi.');
            die();
            }

            $website = WebSite::findOrFail($id);
        // Config'den default değerleri al
        $suspendData = config('app.suspend_data');
        
        // Mevcut website suspend_data varsa onu kullan, yoksa config'den
        if ($website->suspend_data) {
            $suspendData = array_merge($suspendData, $website->suspend_data);
        }
        // under_construction işleme
        if ($request->has('suspend_data.under_construction.status')) {
            $suspendData['under_construction']['status'] = 1;
            
        }else{
            $suspendData['under_construction']['status']=0;
        }
        
        // Banner'ları IMAGE_SERVER'a yükle
        $hasUnderConstructionBanner = $request->hasFile('under_construction_banner');
        $hasSuspendBanner = $request->hasFile('suspend_banner');
        
        if ($hasUnderConstructionBanner || $hasSuspendBanner) {
            $oldUnderConstructionBannerId = $suspendData['under_construction']['banner'] ?? null;
            $oldSuspendBannerId = $suspendData['suspend']['banner'] ?? null;
            
            $contentServices = new ContentServices();
            $uploadResult = $contentServices->uploadBannerImages($request, $website->customer_id, $website->id, $oldUnderConstructionBannerId, $oldSuspendBannerId);
            
            if (isset($uploadResult['success']) && $uploadResult['success']) {
                // Response'dan gelen media_id'leri kullan
                if (isset($uploadResult['under_construction_banner']) && $uploadResult['under_construction_banner']) {
                    $suspendData['under_construction']['banner'] = (int) $uploadResult['under_construction_banner'];
                }
                if (isset($uploadResult['suspend_banner']) && $uploadResult['suspend_banner']) {
                    $suspendData['suspend']['banner'] = (int) $uploadResult['suspend_banner'];
                }
                
                // Eğer dosya yüklendi ama media_id gelmediyse hata ver
                if ($hasUnderConstructionBanner && !isset($uploadResult['under_construction_banner'])) {
                    return redirect()->back()->with('error', 'Under construction banner yüklendi ancak Media kaydı oluşturulamadı');
                }
                if ($hasSuspendBanner && !isset($uploadResult['suspend_banner'])) {
                    return redirect()->back()->with('error', 'Suspend banner yüklendi ancak Media kaydı oluşturulamadı');
                }
            } else {
                return redirect()->back()->with('error', 'Banner yükleme hatası: ' . ($uploadResult['error'] ?? 'Bilinmeyen hata'));
            }
        }
        
        // under_construction text alanları
        $languageArray = config('app.language_array', ['TR', 'EN']);
        foreach ($languageArray as $lang) {
            if ($request->has('suspend_data.under_construction.text.' . $lang)) {
                $suspendData['under_construction']['text'][$lang] = $request->input('suspend_data.under_construction.text.' . $lang);
            }
        }
        
        // suspend işleme - her zaman false olarak ayarlanır
        $suspendData['suspend']['status'] = 0;
        
        // suspend text alanları
        foreach ($languageArray as $lang) {
            if ($request->has('suspend_data.suspend.text.' . $lang)) {
                $suspendData['suspend']['text'][$lang] = $request->input('suspend_data.suspend.text.' . $lang);
            }
        }
        
        // "Benim IP adresim hariç" checkbox kontrolü
        if ($request->has('exception_my_ip') && $request->input('exception_my_ip') == '1') {
            $userIp = $request->ip();
            if (!isset($suspendData['exception_id'])) {
                $suspendData['exception_id'] = [];
            }
            if (!is_array($suspendData['exception_id'])) {
                $suspendData['exception_id'] = [];
            }
            // IP adresini exception listesine ekle (tekrar eklenmemesi için kontrol et)
            if (!in_array($userIp, $suspendData['exception_id'])) {
                $suspendData['exception_id'][] = $userIp;
            }
        } else {
            // exception_my_ip null ise exception_id alanını suspendData'dan kaldır
            if (isset($suspendData['exception_id'])) {
                unset($suspendData['exception_id']);
            }
        }
          //  appSysLog('info','suspendData', $suspendData, true);
            // Website'i güncelle - JSON olarak kaydet
            $website->suspend_data = $suspendData;
            $website->save();

            // AJAX isteği için JSON response döndür
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => __('profile.profile_updated'),
                ]);
            }

            return redirect()->route('websites.edit', $website->id)->with('success', 'Site durumu başarıyla güncellendi.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Validation hatalarını yakala
            if ($request->ajax() || $request->wantsJson()) {
                $errors = $e->errors();
                $errorMessage = '';
                foreach ($errors as $key => $messages) {
                    $errorMessage .= implode(', ', $messages) . ' ';
                }
                return response()->json([
                    'status' => 'error',
                    'message' => trim($errorMessage) ?: __('admin.login_error'),
                ], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            // Diğer hataları yakala
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage() ?: __('admin.login_error'),
                ], 500);
            }
            return redirect()->route('websites.edit', $id)
                ->with('error', $e->getMessage() ?: __('admin.login_error'));
        }
    }
    public function update(Request $request, $id)
    {
 
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        try {
            // DEMO_MODE: hiç DB/veri işlemi yapmadan sadece success dön
            if (env('DEMO_MODE')) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'status' => 'success',
                        'message' => __('profile.profile_updated'),
                    ]);
                }
                return redirect()->route('websites.edit', $id)->with('success', 'Web sitesi başarıyla güncellendi.');
            }

            $website = WebSite::findOrFail($id);
if($website->customer_id != auth()->user()->customer_id){
    abort(403, 'Bu web sitesine erişim yetkiniz yok.');
}
      
        $socialMediaLinks = $website->social_media_links ?? [];
        if ($request->has('social_media_links')) {
            $newSocialLinks = [];
            foreach ($request->social_media_links ?? [] as $platform => $data) {
                if (isset($data['url']) && !empty(trim($data['url']))) {
                    $newSocialLinks[$platform] = [
                        'url' => trim($data['url']),
                        'active' => isset($data['active']) && $data['active'] == '1' ? true : false
                    ];
                }
            }
            $socialMediaLinks = array_merge($socialMediaLinks, $newSocialLinks);
        }

        // Site logo işleme
        $contactInformation = $website->contact_information ?? [];
        if ($request->hasFile('site_logo')) {
            // Dosya validasyonu
            $request->validate([
                'site_logo' => 'image|mimes:jpeg,jpg,png|max:2048',
            ]);
            
            // ContentServices kullanarak image server'a yükle
            $contentServices = new ContentServices();
            
            // Request'e customer_id, website_id ve user_id ekle
            $request->merge([
                'customer_id' => $website->customer_id,
                'website_id' => $website->id,
                'user_id' => auth()->check() ? auth()->user()->id : 0
            ]);
            
            // Logo'yu yükle ve media ID al
            $mediaId = $contentServices->create_image($request, 'site_logo', 0);
            
            if ($mediaId) {
                if(!empty($website->site_logo)){
                    $oldMedia = Media::find($website->site_logo);
                    if($oldMedia){
                        $oldMedia->delete();
                    }
                }
                // site_logo alanına media ID'yi kaydet
                $website->site_logo = $mediaId;
                $website->save();
                
            }
        }
        
        // İletişim alanları (phone, email, address, geocode); boş string gönderilirse JSON'dan kaldır
        if ($request->has('contact_information')) {
            foreach ($request->contact_information ?? [] as $key => $value) {
                if (! is_string($value)) {
                    continue;
                }
                $trimmed = trim($value);
                if ($trimmed === '') {
                    unset($contactInformation[$key]);
                } else {
                    $contactInformation[$key] = $trimmed;
                }
            }
        }

        // SEO bilgilerini dil bazlı işle
        $seoInformation = $website->seo_information ?? [];
        if ($request->has('seo_information')) {
            $requestSeoInfo = $request->seo_information ?? [];
            $newSeoInformation = [];
            
            // Eğer mevcut SEO bilgisi eski formatta ise (direkt title, keywords, description varsa)
            if (isset($seoInformation['title']) && !isset($seoInformation['TR']) && !isset($seoInformation['EN'])) {
                // Eski formatı yeni formata dönüştür
                $websiteLanguages = $website->languages ?? config('app.language_array', ['TR', 'EN']);
                foreach ($websiteLanguages as $lang) {
                    $newSeoInformation[$lang] = [
                        'title' => $seoInformation['title'] ?? '',
                        'keywords' => $seoInformation['keywords'] ?? '',
                        'description' => $seoInformation['description'] ?? ''
                    ];
                }
            } else {
                // Yeni format - mevcut veriyi koru
                $newSeoInformation = $seoInformation;
            }
            
            // Form'dan gelen dil bazlı SEO bilgilerini güncelle
            foreach ($requestSeoInfo as $lang => $langSeoData) {
                if (is_array($langSeoData)) {
                    $newSeoInformation[$lang] = [
                        'title' => $langSeoData['title'] ?? ($newSeoInformation[$lang]['title'] ?? ''),
                        'keywords' => $langSeoData['keywords'] ?? ($newSeoInformation[$lang]['keywords'] ?? ''),
                        'description' => $langSeoData['description'] ?? ($newSeoInformation[$lang]['description'] ?? '')
                    ];
                }
            }
            
            $seoInformation = $newSeoInformation;
        }

        // Component list'i güncelle - slug değerlerini kaydet
        $componentList = [];
        if ($request->has('component_list') && is_array($request->component_list)) {
            $componentIds = array_map('intval', $request->component_list);
            // ID'lerden slug'ları al
            $components = WebSiteComponent::whereIn('id', $componentIds)->get();
            $componentList = $components->pluck('slug')->toArray();
        }

        // suspend_data işleme
        $suspendData = $website->suspend_data ?? config('app.suspend_data');
        
  
        // Languages işleme
        $languages = [];
        if ($request->has('languages') && is_array($request->input('languages'))) {
            $languages = $request->input('languages');
        }

        $updateData = [
            'domain' => $request->domain,
            'social_media_links' => $socialMediaLinks,
            'contact_information' => $contactInformation,
            'seo_information' => $seoInformation,
            'component_list' => $componentList,
            'suspend_data' => $suspendData,
        ];
        
        // Languages varsa ekle
        if (!empty($languages)) {
            $updateData['languages'] = $languages;
        }
        
     
        
            $website->update($updateData);

            // AJAX isteği için JSON response döndür
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => __('profile.profile_updated'),
                ]);
            }

            return redirect()->route('websites.edit', $website->id)->with('success', 'Web sitesi başarıyla güncellendi.');

        } catch (\Illuminate\Validation\ValidationException $e) {
            // Validation hatalarını yakala
            if ($request->ajax() || $request->wantsJson()) {
                $errors = $e->errors();
                $errorMessage = '';
                foreach ($errors as $key => $messages) {
                    $errorMessage .= implode(', ', $messages) . ' ';
                }
                return response()->json([
                    'status' => 'error',
                    'message' => trim($errorMessage) ?: __('admin.login_error'),
                ], 422);
            }
            throw $e;
        } catch (\Exception $e) {
            // Diğer hataları yakala
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage() ?: __('admin.login_error'),
                ], 500);
            }
            return redirect()->route('websites.edit', $id)
                ->with('error', $e->getMessage() ?: __('admin.login_error'));
        }
    }

    /**
     * Web sitesi silme
     */
    public function destroy($id)
    {
        // DEMO_MODE: DB'den veri çekmeden sadece success dön
        if (env('DEMO_MODE')) {
            return redirect()->route('dashboard')->with('success', 'Web sitesi başarıyla silindi.');
        }

        $website = WebSite::findOrFail($id);
        $website->delete();

        return redirect()->route('dashboard')->with('success', 'Web sitesi başarıyla silindi.');
    }

    /**
     * Customer autocomplete için API endpoint
     */
    public function customerAutocomplete(Request $request)
    {
        $query = $request->get('q', '');

        $customers = Customer::where('name', 'like', '%' . $query . '%')
            ->orWhere('email', 'like', '%' . $query . '%')
            ->orWhere('customer_code', 'like', '%' . $query . '%')
            ->limit(20)
            ->get();

        $results = $customers->map(function($customer) {
            return [
                'id' => $customer->id,
                'text' => $customer->name . ' (' . $customer->customer_code . ') - ' . $customer->email,
                'name' => $customer->name,
                'code' => $customer->customer_code,
                'email' => $customer->email,
            ];
        });

        return response()->json($results);
    }

    /**
     * Template autocomplete için API endpoint
     */
    public function templateAutocomplete(Request $request)
    {
        $query = $request->get('q', '');

        // Template modelini kullanarak name üzerinde arama yap
        $templates = Template::where('title', 'like', '%' . $query . '%')
            ->limit(20)
            ->get();

        $results = $templates->map(function($template) {
            return [
                'id' => $template->id,
                'text' => $template->title . ($template->description ? ' - ' . Str::limit($template->description, 50) : ''),
                'title' => $template->title,
                'description' => $template->description,
            ];
        });

        return response()->json($results);
    }
}
