<?php

namespace App\Http\Controllers;

use App\Http\Services\CategoryServices;
use App\Models\CategoryImage;
use App\Traits\HttpResponses;
use Exception;
use Illuminate\Http\Request;
use App\Http\Controllers\Helpers\GeneralHelper;
use App\Models\Category;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Facades\Session;
use App\Models\Customer;
use App\Models\WebSite;
use Illuminate\Support\Facades\DB;


//use App\Http\Resources\CategoryResource;

class CategoryController extends Controller
{
    use HttpResponses;
    private $service ;
    public function __construct(CategoryServices $service){
        $this->service =  $service;
    }

    public function index(Request $request)
    {
        // Session'dan customer_id ve website_id al
        $selectedCustomerId = Session::get('customer_id');
        $selectedWebsiteId = Session::get('website_id');

        // Customer ve website listelerini al
     //   $customers = Customer::orderBy('name')->get();
        $websites = [];
        if ($selectedCustomerId) {
            $websites = WebSite::where('customer_id', $selectedCustomerId)->get();
        }

        // Kategorileri getir - customer ve website filtresi ile
        $cats = $this->service->getCategories(0, $selectedCustomerId, $selectedWebsiteId);
        $parentId = $request->get('parent_id', 0);

        // Icon Media ilişkilerini yükle
        $categories = $cats['data']->load('iconMedia');

        return view('admin_panel.categories.index',[
            'categories'=>$categories,
            'count'=>$cats['count'],
            'selectedLink'=>'categories',
            'openParentId'=>$parentId,
           
            'websites' => $websites,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedWebsiteId' => $selectedWebsiteId,
        ]);
    }

    public function create($parent_id = 0)
    {
        // Session'dan customer_id ve website_id al
        $selectedCustomerId = Session::get('customer_id');
        $selectedWebsiteId = Session::get('website_id');

        // Websites listesini al
        $websites = [];
        if ($selectedCustomerId) {
            $websites = WebSite::where('customer_id', $selectedCustomerId)->get();
        }

        $cats = $this->service->getCategories(0, $selectedCustomerId, $selectedWebsiteId);
        $parentCategory = $parent_id > 0 ? Category::find($parent_id) : null;
        $parentCategoryPath = null;
        if ($parentCategory) {
            $parentTree = Category::getParentTree($parentCategory->id);
            $parentCategoryPath = $parentTree ? $parentTree->pluck('name')->implode(' > ') : $parentCategory->name;
        }

        // Count hesaplama - customer_id, website_id ve parent_id ile
        $count = 0;
        if ($selectedCustomerId && $selectedWebsiteId) {
            $countQuery = Category::where('customer_id', $selectedCustomerId)
                ->where('website_id', $selectedWebsiteId)
                ->where('parent_id', $parent_id);
            $count = $countQuery->count();
        }

        return view('admin_panel.categories.create',[
            'categories'=>$cats['data'],
            'count'=>$cats['count'],
            'parent_id'=>$parent_id,
            'parentCategory'=>$parentCategory,
            'parentCategoryPath' => $parentCategoryPath,
            'websites' => $websites,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedWebsiteId' => $selectedWebsiteId,
            'category_count' => $count, // Count select için
            'selectedLink'=>'categories'
        ]);
    }


    public function store(Request $request)
    {

         try{
            // DEMO_MODE: hiçbir ekleme/dosya yükleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                $parentId = $request->input('parent_id', 0);
                $parentIdInt = $parentId ? (int) $parentId : 0;
                $redirectUrl = route('categories.index');
                if ($parentIdInt > 0) {
                    $redirectUrl .= '?parent_id=' . $parentIdInt;
                }
                if ($request->ajax() || $request->wantsJson()) {
                    return $this->success(['redirect' => $redirectUrl, 'parent_id' => $parentIdInt], __('category.category_added'), 201);
                }
                return redirect($redirectUrl)->with('success', __('category.category_created_successfully'));
            }

            // customer_id her zaman session'dan gelir
            $selectedCustomerId = Session::get('customer_id');
            $selectedWebsiteId = $request->input('website_id');

            // String değerleri integer'a çevir ve null/empty kontrolü yap
            $selectedCustomerId = $selectedCustomerId ? (int) $selectedCustomerId : null;
            $selectedWebsiteId = $selectedWebsiteId ? (int) $selectedWebsiteId : null;

            // customer_id ve website_id kontrolü - null veya 0 ise hata ver
            if (!$selectedCustomerId || $selectedCustomerId <= 0 || !$selectedWebsiteId || $selectedWebsiteId <= 0) {
                if ($request->ajax() || $request->wantsJson()) {
                    return $this->error([''], __('category.customer_website_required'), 400);
                }
                return redirect()->route('categories.index')->with('error', __('category.customer_website_required'));
            }

            // Seçilen website session customer'a ait olmalı
            $websiteBelongsToCustomer = WebSite::where('id', $selectedWebsiteId)
                ->where('customer_id', $selectedCustomerId)
                ->exists();
            if (!$websiteBelongsToCustomer) {
                if ($request->ajax() || $request->wantsJson()) {
                    return $this->error([''], __('category.customer_website_required'), 400);
                }
                return redirect()->route('categories.index')->with('error', __('category.customer_website_required'));
            }

            // Session'a kaydet (filtreleme için)

            // Request'e user_id ekle (create_icon için)
            $request->merge([
                'user_id' => auth()->check() ? auth()->user()->id : 0
            ]);

            // parent_id'yi integer'a çevir
            $parentId = $request->input('parent_id', 0);
            $parentId = $parentId ? (int) $parentId : 0;

            // count'u integer'a çevir
            $count = $request->input('count', 1);
            $count = $count ? (int) $count : 1;




            // Önce category'yi oluştur (icon olmadan)
            $category = Category::create([
                'name'=>$request['name'],
                'slug'=>$request['slug'],
                'icon'=>0, // Önce 0, sonra Media ID ile güncellenecek
                'description'=>$request['description'] ?? null,
                'parent_id'=>intval($parentId),
                'count'=>intval($count),
                'show'=>1, // Default olarak göster
                'customer_id'=>intval($selectedCustomerId),
                'website_id'=>intval($selectedWebsiteId)
            ]);

// return $category;
          //  $category = Category::find(115);

            if ($request->hasFile('image')) {

                // Icon'u Media yapısı ile yükle (eğer yeni dosya yüklendiyse)
                $iconMediaId = $this->service->create_icon($request, 'image', $category->id);

                if ($iconMediaId) {
                    $category->icon = $iconMediaId;
                    $category->save();
                }
            } elseif ($request->hasFile('icon')) {
                // Eski field adı ile de kontrol et
                $iconMediaId = $this->service->create_icon($request, 'icon', $category->id);
                \Illuminate\Support\Facades\Log::info('Category store: create_icon (icon field) sonucu', [
                    'iconMediaId' => $iconMediaId,
                    'category_id' => $category->id
                ]);
                if ($iconMediaId) {
                    $category->icon = $iconMediaId;
                    $category->save();
                }
            }


         //   $this->service->upload_multi_files($request,$category);

        // Üst kategoriyi açık göstermek için parent_id'yi query string olarak gönder
        $redirectUrl = route('categories.index');
        $parentIdInt = (int) $parentId;
        if ($parentIdInt > 0) {
            $redirectUrl .= '?parent_id=' . $parentIdInt;
        }

        // AJAX çağrısı ise JSON response döndür, değilse redirect yap
                if ($request->ajax() || $request->wantsJson()) {
                    return $this->success(['redirect' => $redirectUrl, 'parent_id' => $parentIdInt], __('category.category_added'), 201);
                }

                return redirect($redirectUrl)->with('success', __('category.category_created_successfully'));
    }catch (Exception $e){
        // Hata mesajını logla
        \Illuminate\Support\Facades\Log::error('Category store error', [
            'message' => $e->getMessage(),
            'trace' => $e->getTraceAsString(),
            'request' => $request->all()
        ]);

        // AJAX çağrısı ise JSON response döndür, değilse redirect yap
        if ($request->ajax() || $request->wantsJson()) {
            return $this->error([''], $e->getMessage() ,500);
        }

     //   return redirect()->route('categories.index')->with('error', 'Kategori eklenirken bir hata oluştu: ' . $e->getMessage());
    }
    }
    public function check_slug($slug, $id=0 ,$customer_id=0,$website_id=0){
        // id, customer_id ve website_id integer'a çevir
        $id = $id ? (int) $id : 0;
        $customer_id = $customer_id ? (int) $customer_id : 0;
        $website_id = $website_id ? (int) $website_id : 0;

        // Update işleminde (id > 0) customer_id ve website_id kategori'den al
        if($id > 0) {
            $category = Category::find($id);
            if ($category) {
                $customer_id = $category->customer_id ? (int) $category->customer_id : 0;
                $website_id = $category->website_id ? (int) $category->website_id : 0;
            }
        }

        // customer_id ve website_id zorunlu
        if ($customer_id <= 0 || $website_id <= 0) {
            return response()->json(__('category.customer_website_required'));
        }

        // Sorgu oluştur
        $query = Category::where('slug','=',$slug)
            ->where('customer_id','=',$customer_id)
            ->where('website_id','=',$website_id);

        // Update işleminde mevcut kaydı hariç tut
        if($id > 0) {
            $query->where('id','<>',$id);
        }

        $ch = $query->first();

        if($ch){
            return response()->json(__('category.slug_exists'));
        }

        return response()->json("ok");
    }

    public function edit($id)
    {
        try{
            $category = Category::find($id);
            if($category->customer_id != Session::get('customer_id')){
                abort(403);
                
            }
           
            // parent_id null ise 0 yap
            if($category->parent_id === null){
                $category->parent_id = 0;
                $category->save();
            }

            // Session'dan customer_id ve website_id al
            $selectedCustomerId = Session::get('customer_id') ?: $category->customer_id;
            $selectedWebsiteId = Session::get('website_id') ?: $category->website_id;

            // Websites listesini al
            $websites = [];
            if ($selectedCustomerId) {
                $websites = WebSite::where('customer_id', $selectedCustomerId)->get();
            }

            $cats = $this->service->getCategories(0, $selectedCustomerId, $selectedWebsiteId);

            // Icon Media ilişkisini yükle
            $category->load('iconMedia');

            // Mevcut kategorinin parent_id'sine göre toplam kategori sayısını hesapla
            $parentId = $category->parent_id ?? 0;
            $countQuery = Category::where('parent_id', '=', $parentId);

            // Customer ve website filtresi
            if($selectedCustomerId){
                $countQuery = $countQuery->where('customer_id', $selectedCustomerId);
            }
            if($selectedWebsiteId){
                $countQuery = $countQuery->where('website_id', $selectedWebsiteId);
            }

            $totalCount = $countQuery->count();

            // Mevcut kategorinin count değerini kullan (kendi data setindeki sırası)
            $currentCount = $category->count ?? 1;

            // Count hesaplama - customer_id, website_id ve parent_id ile
            $categoryCount = 0;
            if ($selectedCustomerId && $selectedWebsiteId) {
                $countQuery2 = Category::where('customer_id', $selectedCustomerId)
                    ->where('website_id', $selectedWebsiteId)
                    ->where('parent_id', $category->parent_id ?? 0);
                $categoryCount = $countQuery2->count();
            }

            return view('admin_panel.categories.update',[
                'category'=>$category,
                'categories'=>$cats['data'],
                'count'=>$totalCount,
                'current_count'=>$currentCount,
                'category_count' => $categoryCount, // Count select için
                'parent_id' => $category->parent_id ?? 0, // parent_id view'a gönder
                'selectedLink'=>'categories',
                'websites' => $websites,
                'selectedCustomerId' => $selectedCustomerId,
                'selectedWebsiteId' => $selectedWebsiteId
            ]);

        }catch(Exception $exception){
            return redirect()->route('categories.index')->with('error', $exception->getMessage());
        }
    }

    public function update(Request $request )
    {

        try{
            $category = Category::find($request['id']);
            if (!$category) {
                return $this->error([''], __('category.category_not_found'), 404);
            }

            // DEMO_MODE: hiçbir güncelleme/dosya yükleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return $this->success([''], __('category.category_updated'), 200);
            }

            // customer_id her zaman session'dan gelir
            $selectedCustomerId = Session::get('customer_id');
            $selectedCustomerId = $selectedCustomerId ? (int) $selectedCustomerId : null;
            $selectedWebsiteId = $request->input('website_id');
            $selectedWebsiteId = $selectedWebsiteId ? (int) $selectedWebsiteId : null;

            if (!$selectedCustomerId || $selectedCustomerId <= 0 || !$selectedWebsiteId || $selectedWebsiteId <= 0) {
                return $this->error([''], __('category.customer_website_required'), 400);
            }

            // Seçilen website session customer'a ait olmalı
            $websiteBelongsToCustomer = WebSite::where('id', $selectedWebsiteId)
                ->where('customer_id', $selectedCustomerId)
                ->exists();
            if (!$websiteBelongsToCustomer) {
                return $this->error([''], __('category.customer_website_required'), 400);
            }

            // customer_id her zaman session'dan, website_id form seçimine göre set edilir
            $request->merge([
                'customer_id' => $selectedCustomerId,
                'website_id' => $selectedWebsiteId,
                'user_id' => auth()->check() ? auth()->user()->id : 0
            ]);

            // Icon yükleme kontrolü - image dosyası varsa yükle
            if ($request->hasFile('image')) {
                // Icon'u Media yapısı ile yükle (eğer yeni dosya yüklendiyse)
                $iconMediaId = $this->service->create_icon($request, 'image', $category->id);
                if ($iconMediaId) {
                    $category->icon = $iconMediaId;
                }
            }

           
            // Show değerini kontrol et - JavaScript'ten her zaman gönderiliyor (0 veya 1)
            $showValue = $request->input('show', 0);
            $show = ($showValue == '1' || $showValue == 'on' || $showValue === true || $showValue === 1 || $showValue == 1) ? 1 : 0;

            $category->count = $request['count'];
            $category->parent_id = $request['parent_id'];
            $category->name = $request['name'];
            $category->slug = $request['slug'];
            $category->description = $request['description'];
            $category->show = $show;
            $category->customer_id = $selectedCustomerId;
            $category->website_id = $selectedWebsiteId;
            $category->save();
            

            return $category;
         //   $this->service->upload_multi_files($request,$category);

            return  $this->success([''], __('category.category_updated'), 200);
        }catch (Exception $e){
           // return response()->json(['error' => $e->getMessage()], 500);
            return  $this->error([''], $e->getMessage() ,500);
        }
    }

    public function destroy(Request $request)
    {
        try{
            $category = Category::find($request['id']);
            if(!$category){
                return redirect()->route('categories.index')->with('error', __('category.category_not_found'));
            }

            // DEMO_MODE: show toggle veya silme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                $message = $category->show ? __('category.category_hidden_successfully') : __('category.category_shown_successfully');
                if ($request->ajax() || $request->wantsJson()) {
                    return $this->success(['show' => $category->show ? 0 : 1], $message, 200);
                }
                return redirect()->route('categories.index')->with('success', $message);
            }

            // Sil yerine show toggle yap
            $newShowValue = $category->show ? 0 : 1;
            $category->show = $newShowValue;
            $category->save(); // Observer'da recursive olarak alt kategoriler de güncellenecek

            $message = $newShowValue ? __('category.category_shown_successfully') : __('category.category_hidden_successfully');

            if ($request->ajax() || $request->wantsJson()) {
                return $this->success(['show' => $newShowValue], $message, 200);
            }

            return redirect()->route('categories.index')->with('success', $message);
        }catch (Exception $e){
            // return response()->json(['error' => $e->getMessage()], 500);
             return  $this->error([''], $e->getMessage() ,500);
         }
    }

    public function show_sub_categories($cat_id){

        // Session'dan customer_id ve website_id al
        $selectedCustomerId = Session::get('customer_id');
        $selectedWebsiteId = Session::get('website_id');

        //   return response()->json("ok".$cat_id);
        $cats = $this->service->getCategories($cat_id, $selectedCustomerId, $selectedWebsiteId);
        if($cats['count']){
        // Icon Media ilişkilerini yükle (getCategories zaten with('iconMedia') kullanıyor)
        return view('admin_panel.categories.sub_categories',['categories'=>$cats['data'],'count'=>$cats['count']]);
       }else{
           return __('category.no_subcategories');
       }
       }
    public function show_up_categories($cat_id){

        $category = Category::select('id','name','parent_id')->find($cat_id);
        $parent_id =  $category['parent_id'];
        $array = ['cat_select_'.$category['parent_id']];
        while($parent_id > 0){
            $category = Category::find($parent_id);
            $parent_id =  $category['parent_id'];
            if($parent_id>0){
            array_push($array,'cat_select_'.$parent_id) ;
            }
        }

        return response()->json( ['data'=> $array]);
    }

    public function select_categories($cat_id,$show=true,$current_rank=0,$current_parent_id=null,$current_category_id=null){
        // Session'dan customer_id ve website_id al
        $selectedCustomerId = Session::get('customer_id');
        $selectedWebsiteId = Session::get('website_id');

        $array = [];
        if($cat_id == 0){
         $subs = null;
         $cats= Category::where('parent_id','=',0);

         // Customer ve website filtresi
         if($selectedCustomerId){
             $cats = $cats->where('customer_id', $selectedCustomerId);
         }
         if($selectedWebsiteId){
             $cats = $cats->where('website_id', $selectedWebsiteId);
         }

         $up_categories =['categories'=>$cats->orderBy('count')->get()];
         $count = $cats->count();
         $rank_count = $count;
         $selected_category = null;
        }else{


        $selected_category = Category::select('id','name','parent_id')->find($cat_id);
        // parent_id null ise 0 yap
        $parentId = $selected_category['parent_id'] ?? 0;
        if($parentId === null){
            $parentId = 0;
        }
        $countQuery = Category::where('parent_id','=',$parentId);

        // Customer ve website filtresi
        if($selectedCustomerId){
            $countQuery = $countQuery->where('customer_id', $selectedCustomerId);
        }
        if($selectedWebsiteId){
            $countQuery = $countQuery->where('website_id', $selectedWebsiteId);
        }

        $count = $countQuery->count();

        // Create işlemi için count'a +1 ekle (categories_div.blade.php'de zaten kontrol ediliyor)
        // Update işlemi için count'a +1 ekleme, sadece mevcut count kadar gösterilecek

        $parent_id = $parentId;
        $array[]=[$this->service->find_siblings($selected_category),'selected'=>$selected_category['id']];

        while($parent_id > 0){
            $category = Category::find($parent_id);
            $parent_id = $category['parent_id'] ?? 0;
            if($parent_id === null){
                $parent_id = 0;
            }

            $array[]=[$this->service->find_siblings($category ),'selected'=>$category['id']];
        }

        // Seçilen kategorinin alt kategorilerini al (update işleminde mevcut kategoriyi hariç tut)
        $sub_cats_query = Category::select('id','name','parent_id')->where('parent_id','=',$cat_id);
        if($current_category_id && $current_rank > 0){
            // Update işlemi: mevcut kategoriyi hariç tut (sadece alt kategori select'i için)
            $sub_cats_query->where('id','!=',$current_category_id);
        }

        // Customer ve website filtresi
        if($selectedCustomerId){
            $sub_cats_query = $sub_cats_query->where('customer_id', $selectedCustomerId);
        }
        if($selectedWebsiteId){
            $sub_cats_query = $sub_cats_query->where('website_id', $selectedWebsiteId);
        }

        $subs=['categories'=>$sub_cats_query->orderBy('count')->get(),'count'=>$sub_cats_query->count()];

        // Rank select'i için: seçilen kategorinin alt kategorilerinin toplam sayısı (mevcut kategori dahil)
        $rank_count_query = Category::where('parent_id','=',$cat_id);

        // Customer ve website filtresi
        if($selectedCustomerId){
            $rank_count_query = $rank_count_query->where('customer_id', $selectedCustomerId);
        }
        if($selectedWebsiteId){
            $rank_count_query = $rank_count_query->where('website_id', $selectedWebsiteId);
        }

        $rank_count = $rank_count_query->count();

        $up_categories =  array_reverse($array);

    }

    $data = ['up_categories'=>$up_categories,'sub_categories'=>$subs
    ,'selected_category'=>$selected_category,'count'=>$count,'show'=>$show,'current_rank'=>$current_rank,'rank_count'=>($rank_count ?? $count)];
    //return response()->json($data);
        return view('admin_panel.categories.categories_div',$data);

    }






    public function show_category_images($cat_id,$img_id=0,$rank=0 ){

        // DEMO_MODE: sıra değiştirme (rank update) yapma
        if (!env('DEMO_MODE') && $img_id>0 && $rank>0){
                $img = CategoryImage::find($img_id);

                if($img){
                if($rank>$img['rank']){
                    CategoryImage::where('id', '!=', $img['id'])
                        ->where('rank','>',$img['rank'])
                        ->where('category_id','=',$img['category_id'])
                        ->where('rank','<=',$rank)->decrement('rank',1);
                }else{
                    CategoryImage::where('rank','<',$img['rank'])
                        ->where('rank','>=',$rank)
                        ->where('category_id','=',$img['category_id'])
                        ->where('id', '!=', $img['id'])
                        ->increment('rank',1);
                }
                $img->rank = $rank;
                $img->save();
                }
        }

        $images = CategoryImage::where('category_id','=',$cat_id);
        return view('admin_panel.categories.category_images',[
            'count'=>$images->count(),'images'=>$images->orderBy('rank')->get()]);
    }


    public function delete_category_image($img_id){
        // DEMO_MODE: dosya silme ve db işlemi yapma, sadece ok dön
        if (env('DEMO_MODE')) {
            return response()->json("ok");
        }

        $img = CategoryImage::find($img_id);
        if (!$img) {
            return response()->json("error", 404);
        }

        $category = $img->category()->first();
        if ($category) {
            $basePath = public_path('files/categories/'.$category->slug."/");
            if (is_file($basePath.$img->image)) {
                unlink($basePath.$img->image);
            }
            if (!empty($img->image200) && is_file($basePath.$img->image200)) {
                unlink($basePath.$img->image200);
            }
            if (!empty($img->image50) && is_file($basePath.$img->image50)) {
                unlink($basePath.$img->image50);
            }
        }
        CategoryImage::where('category_id','=',$img['category_id'])
            ->where('rank','>=',$img['rank'])->decrement('rank',1);
        $img->delete();
        return response()->json("ok");
    }

    /**
     * Kategorinin alt kategorisi olup olmadığını kontrol eder
     */
    public function checkHasChildren($category_id)
    {
        try {
            $category = Category::find($category_id);
            
            if (!$category) {
                return response()->json([
                    'has_children' => false,
                    'error' => 'Kategori bulunamadı'
                ], 404);
            }
            
            // Session'dan customer_id ve website_id al
            $selectedCustomerId = Session::get('customer_id');
            $selectedWebsiteId = Session::get('website_id');
            
            $query = Category::where('parent_id', $category_id);
            
            // Customer ve website filtresi
            if ($selectedCustomerId) {
                $query->where('customer_id', $selectedCustomerId);
            }
            
            if ($selectedWebsiteId) {
                $query->where('website_id', $selectedWebsiteId);
            }
            
            $hasChildren = $query->exists();
            
            return response()->json([
                'has_children' => $hasChildren,
                'category_id' => $category_id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'has_children' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Count hesaplama - customer_id, website_id ve parent_id ile
     */
    public function getCountForCategory(Request $request)
    {
        $customerId = $request->input('customer_id');
        $websiteId = $request->input('website_id');
        $parentId = $request->input('parent_id', 0);

        if (!$customerId || !$websiteId) {
            return response()->json(['error' => 'Missing parameters'], 400);
        }

        $count = Category::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->where('parent_id', $parentId)
            ->count();

        return response()->json([
            'count' => $count,
            'has_count' => true
        ]);
    }

    public function show_image($type='image',$id)
    {
        if($type=='image'){
            $image = CategoryImage::find($id);
            $img= 'files/categories/'.$image->category()->first()->slug.'/'.$image->image;
        }else{
            $image = Category::with('iconMedia')->find($id);
            if($image && $image->icon && $image->icon > 0 && $image->iconMedia){
                $img = \App\Http\Controllers\MediaController::getImageServerFileUrl($image->icon, false);
            }else{
                $img = null;
            }
        }

        return view('admin_panel.categories.show_image',[
            'img'=>$img]);
    }



}
