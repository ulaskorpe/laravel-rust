<?php

namespace App\Http\Controllers;

use App\Models\Keyword;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use App\Traits\HttpResponses;

class KeywordController extends Controller
{
    use HttpResponses;

 
 
    /**
     * Keywords listesi
     */
    public function index(Request $request)
    {
      
        // Dil ayarını kontrol et
        $locale = Session::get('admin_locale', 'tr');
        app()->setLocale($locale);
        \Illuminate\Support\Facades\App::setLocale($locale);
        config(['app.locale' => $locale]);

        // Session'dan customer_id al
        $selectedCustomerId = Session::get('customer_id');
        
        // Keywords'leri filtrele (sadece customer_id)
        $keywordsQuery = Keyword::where('customer_id', $selectedCustomerId)->orderBy('name');

        // Onay bekleyen filtresi (pending=1)
        $pendingApproval = $request->has('pending') && $request->get('pending') == '1';
        if ($pendingApproval) {
            $keywordsQuery->where('approved', 0);
        }
        
        $keywords = $keywordsQuery->get();

        return view('admin_panel.keywords', [
            'keywords' => $keywords,
            'pendingApproval' => $pendingApproval,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedLink' => 'keywords'
        ]);
    }

    /**
     * Yeni keyword ekle (AJAX - Modal)
     * Sudo olmayan adminler de ekleyebilir, role.keyword değerine göre approved ayarlanır
     * Slug ile kontrol yapılır, approved durumu fark etmez
     */
    public function store(Request $request)
    {
        $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        if (!$adminUser) {
            return $this->error([], 'Yetkisiz erişim', 403);
        }
        
        $request->validate([
            'name' => 'required|string|max:255',
            'customer_id' => 'nullable|integer|exists:customers,id',
        ]);

        // DEMO_MODE: ekleme yapma, sadece success dön
        if (env('DEMO_MODE')) {
            $slug = \Illuminate\Support\Str::slug(trim($request->name));
            $customerId = Session::get('customer_id');
            $fakeKeyword = (object)[
                'id' => 0,
                'name' => trim($request->name),
                'slug' => $slug,
                'approved' => 1,
                'customer_id' => $customerId ?: 0
            ];
            return $this->success(['keyword' => $fakeKeyword, 'is_existing' => false], __('menu.keyword_created_new'), 200);
        }

        // Session'dan veya request'ten customer_id al
        $customerId =  Session::get('customer_id');
        
        // Slug oluştur
        $slug = \Illuminate\Support\Str::slug(trim($request->name));
        
        // Slug ile kontrol et (customer_id ile birlikte, approved durumu fark etmez)
        $existingKeywordQuery = Keyword::where('slug', $slug);
        if ($customerId && $customerId > 0) {
            $existingKeywordQuery->where('customer_id', $customerId);
        }
        $existingKeyword = $existingKeywordQuery->first();
        
        if ($existingKeyword) {
            // Zaten var olan keyword'ü döndür
            return $this->success([
                'keyword' => $existingKeyword,
                'is_existing' => true
            ], __('menu.keyword_already_exists'), 200);
        }

        // Role bilgisini al
        $role = \App\Models\Role::find($adminUser->role_id);
        $isSudo = $adminUser->role_id == 1;
        
        // Approved değerini belirle
        $approved = 1; // Varsayılan olarak approved
        if (!$isSudo && $role) {
            // Sudo değilse role.keyword değerine göre ayarla
            if ($role->keywords <= 2) {
                $approved = 0; // Onay bekliyor
            } else if ($role->keywords == 3) {
                $approved = 1; // Otomatik onaylı
            }
        }

        // Yeni keyword oluştur
        $keyword = Keyword::create([
            'name' => trim($request->name),
            'slug' => $slug,
            'approved' => $approved,
            'customer_id' => $customerId ?: 0
        ]);

        return $this->success([
            'keyword' => $keyword,
            'is_existing' => false
        ], __('menu.keyword_created_new'), 200);
    }

    /**
     * Keyword sil (SWAL ile)
     */
    public function destroy($id)
    {
        $this->checkSudo();

        // DEMO_MODE: silme yapma, sadece success dön
        if (env('DEMO_MODE')) {
            return redirect()->route('keywords.index')->with('success', __('menu.keyword_deleted'));
        }

        try {
            $keyword = Keyword::findOrFail($id);
            // Pivot tablodan ilişkileri sil
            DB::table('keywordables')->where('keyword_id', $keyword->id)->delete();
            $keyword->delete();
            
            return redirect()->route('keywords.index')
                ->with('success', __('menu.keyword_deleted'));
        } catch (\Exception $e) {
            return redirect()->route('keywords.index')
                ->with('error', __('menu.keyword_delete_error') . ': ' . $e->getMessage());
        }
    }

    /**
     * Keyword approved durumunu değiştir (1/0)
     */
    public function toggleApproved($id)
    {
        try {
            $keyword = Keyword::findOrFail($id);
            if($keyword->customer_id != Session::get('customer_id')){
                return $this->error([], __('menu.keyword_no_permission'), 403);
            }

            // DEMO_MODE: güncelleme yapma, sadece mevcut değeri döndür
            if (env('DEMO_MODE')) {
                $displayApproved = $keyword->approved == 1 ? 0 : 1;
                return $this->success(['keyword' => $keyword, 'approved' => $displayApproved], __('menu.keyword_updated'), 200);
            }

            $keyword->approved = $keyword->approved == 1 ? 0 : 1;
            $keyword->save();
            
            return $this->success([
                'keyword' => $keyword,
                'approved' => $keyword->approved
            ], __('menu.keyword_updated'), 200);
        } catch (\Exception $e) {
            return $this->error([], __('menu.keyword_update_error'), 500);
        }
    }
}
