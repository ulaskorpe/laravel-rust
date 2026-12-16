<?php

namespace App\Http\Controllers;
use App\Contracts\CrudControllerInterface;
use App\Http\Services\ProductServices;
use Illuminate\Http\Request;
use App\Models\Product;
use Exception;
use App\Traits\HttpResponses;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Helpers\GeneralHelper;
use App\Models\ProductImage;
use App\Models\ProductMedia;
//use App\Mail\UserCreatedEmail;
///use App\Models\User;
use App\Models\Category;
use App\Models\Customer;
use App\Models\WebSite;
use Illuminate\Support\Facades\DB;


class ProductController extends Controller implements CrudControllerInterface
{
    use HttpResponses;
    private $service ;
    public function __construct(ProductServices $service){
        $this->service =  $service;
    }


    public function index($cat_id=null)

    {
        $request = request();
        $customerId = Session::get('customer_id');
        $websiteId = Session::get('website_id');

        $products = Product::with('category','user','customer','website','images');

        // Session'daki customer_id ve website_id'ye göre filtreleme
        if ($customerId) {
            $products->where('customer_id', $customerId);
        }

        if ($websiteId) {
            $products->where('website_id', $websiteId);
        }

        // Kategori filtresi - sadece seçilen kategori
        if($cat_id){
            $products->where('category_id', (int) $cat_id);
        }

        // Onay bekleyen ürünler filtresi
        $pendingApproval = $request->has('pending') && $request->get('pending') == '1';
        if($pendingApproval){
            $products->whereNull('verified');
        }
        $products =  $products->orderBy('updated_at','DESC')->get();

        $products->each(function ($product) {
            if ($product->category) {
                $product->category->append('parent_tree');
            }
        });


        // Seçili kategori bilgisini view'a gönder
        $selectedCategory = $cat_id ? Category::find($cat_id) : null;
        
        // Root kategorileri al (selectbox için)
        $rootCategories = Category::where('type', 'product')
            ->where('parent_id', 0);
        if ($customerId) {
            $rootCategories->where('customer_id', $customerId);
        }
        if ($websiteId) {
            $rootCategories->where('website_id', $websiteId);
        }
        $rootCategories = $rootCategories->orderBy('count')->get();

        return view('admin_panel.products.index',[
            'products'=>$products,
            'selectedLink'=>'products-index',
            'selectedCategory'=>$selectedCategory,
            'cat_id'=>$cat_id,
            'pendingApproval'=>$pendingApproval,
            'selectedCustomerId' => $customerId,
            'selectedWebsiteId' => $websiteId,
            'rootCategories' => $rootCategories
        ]);
    }

    public function check_slug($slug,$id=0 ){
        $ch = Product::where('slug','=',$slug)->where('id','<>',$id) ->first();
            if($ch){
                return response()->json(__('products.slug_exists'));
            }


        return response()->json("ok");
        }
    public function create(){
        // Formdan veya session'dan customer/website (validation hatası sonrası old() kullanılır)
        $selectedCustomerId = old('customer_id') ?? Session::get('customer_id');
        $selectedWebsiteId = old('website_id') ?? Session::get('website_id');

        $customers = Customer::orderBy('name')->get();

        // Parent_id = 0 olan kategorileri getir (customer + website seçiliyse)
        $rootCategories = collect();
        if ($selectedCustomerId && $selectedWebsiteId) {
            $rootCategories = Category::where('type', 'product')
                ->where('parent_id', 0)
                ->where('customer_id', $selectedCustomerId)
                ->where('website_id', $selectedWebsiteId)
                ->orderBy('count')
                ->get();
        }

        return view('admin_panel.products.create', [
            'selectedLink' => 'products-index',
            'customers' => $customers,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedWebsiteId' => $selectedWebsiteId,
            'rootCategories' => $rootCategories
        ]);
    }

    /**
     * Seçilen customer'a ait website listesini JSON döner (create formu AJAX için)
     */
    public function getWebsitesByCustomer($customerId)
    {
        $websites = WebSite::where('customer_id', $customerId)->orderBy('domain')->get();
        $results = $websites->map(function ($website) {
            return ['id' => $website->id, 'domain' => $website->domain];
        });
        return response()->json($results);
    }

    /**
     * Kategorinin alt kategorilerini getir (ajax için). Create formunda request'ten customer_id/website_id alınır.
     */
    public function getCategoryChildren(Request $request, $category_id)
    {
        try {
            $selectedCustomerId = $request->input('customer_id') ?: Session::get('customer_id');
            $selectedWebsiteId = $request->input('website_id') ?: Session::get('website_id');

            $query = Category::where('type', 'product')
                ->where('parent_id', $category_id);

            if ($selectedCustomerId) {
                $query->where('customer_id', $selectedCustomerId);
            }

            if ($selectedWebsiteId) {
                $query->where('website_id', $selectedWebsiteId);
            }

            $children = $query->orderBy('count')->get();

            return response()->json([
                'success' => true,
                'categories' => $children
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function store(Request $request){


      //  return $request;
        try{
            // DEMO_MODE: ürün ekleme ve count güncelleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return $this->success(['id' => 0, 'redirect' => route('Products.index')], __('products.created_success'), 201);
            }

            // Formdan gelen customer_id ve website_id öncelikli, yoksa session
            $customerId = $request->input('customer_id') ?: Session::get('customer_id');
            $websiteId = $request->input('website_id') ?: Session::get('website_id');

            // Create modunda customer_id ve website_id zorunlu
            if (!$customerId || !$websiteId) {
                return $this->error([''], __('products.customer_website_required'), 422);
            }

            // Website'ın seçilen customer'a ait olduğunu doğrula
            $website = WebSite::where('id', $websiteId)->where('customer_id', $customerId)->first();
            if (!$website) {
                return $this->error([''], __('products.website_belongs_to_customer_required'), 422);
            }

            // Slug'ı title'dan oluştur (eğer gönderilmediyse)
            $slug = $request['slug'] ?? '';
            if (empty($slug) && !empty($request['title'])) {
                $slug = \Illuminate\Support\Str::slug($request['title']);
            }

           

            // Slug kontrolü - aynı slug varsa randomNumber ekle
            $originalSlug = $slug;
            $maxAttempts = 100; // Sonsuz döngüyü önlemek için
            $attempts = 0;

            while (Product::where('slug', $slug)->exists() && $attempts < $maxAttempts) {
                $randomNumber = rand(1000, 9999);
                $slug = $originalSlug . '-' . $randomNumber;
                $attempts++;
            }


            // Eğer hala duplicate varsa (çok nadir durum), counter ekle
            if (Product::where('slug', $slug)->exists()) {
                $counter = 1;
                while (Product::where('slug', $slug)->where('customer_id', $customerId)->where('website_id', $websiteId)->exists() && $counter < 1000) {
                    $slug = $originalSlug . '-' . rand(1000, 9999) . '-' . $counter;
                    $counter++;
                }
            }


            // Count hesaplama - seçilen kategoriye göre
            $categoryId = $request['selected_category_id'] ?? 0;
            $requestedCount = $request['count'] ?? 1;

            $product = new Product();
            $product->title = $request['title'];
            $product->slug = $slug;
            $product->start_price = $request['start_price'];
            $product->current_price = 0;
            $product->buy_now_price = 0;
            $product->bid_price = 0;
            $product->description = $request['product'];
            $product->category_id = $categoryId;
            $product->user_id = Auth::user()->id;
            $product->youtube_link = $this->youtube_post($request['youtube_link']);
            $product->winner_id = 0;
            // Onay durumu: checkbox işaretliyse verified = now(), verified_by = giriş yapan kullanıcı
            if (!empty($request['verified'])) {
                $product->verified = now();
                $product->verified_by = Auth::user()->id;
            } else {
                $product->verified = null;
                $product->verified_by = 0;
            }
            $product->prologue = $request['prologue'];
            $product->customer_id = $customerId;
            $product->website_id = $websiteId;
            $product->count = $requestedCount;
            $product->save();

 

            // Count güncelleme - aynı kategorideki ürünlerin count'unu artır
            Product::where('category_id', $categoryId)
                ->where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->where('id', '!=', $product->id)
                ->where('count', '>=', $requestedCount)
                ->increment('count', 1);

            // Ürün eklendikten sonra düzenleme sayfasına yönlendir (/products/Products/{id}/edit)
            $editUrl = route('Products.edit', ['product' => $product->id]);

            //appSysLog('Product created', $editUrl,$product,true);

            return $this->success(['id' => $product->id, 'redirect' => $editUrl], __('products.created_success'), 201);
        }catch (Exception $e){
            return  $this->error([''], $e->getMessage() ,500);
        }
    }
    public function show($id){

    }


    private function youtube_post( $video_link ){
        $host = parse_url($video_link, PHP_URL_HOST);
        $validHosts = ['www.youtube.com', 'youtube.com', 'youtu.be'];

        if (in_array($host, $validHosts)) {
            parse_str(parse_url($video_link, PHP_URL_QUERY), $params);
            $videoId = $params['v'] ?? null;
            return $videoId;

        }

        return null;
    }
    public function edit($id,$tab=0){
        // Comments şimdilik ignore ediliyor
        $product = Product::with('images','user','verified_by','category','bids.user','customer','website')->find($id);
        
        // ProductMedia kayıtlarını count'a göre sırala
        if ($product && $product->images) {
            $product->images = $product->images->sortBy('count');
        }
        $categories = \App\Models\Category::where('type','product')->orderBy('count')->get();
        $selectedLink = 'products-index';

        // Session'dan customer_id ve website_id al
        $selectedCustomerId = $product->customer_id ;
        $selectedWebsiteId = $product->website_id ;

        // Root kategorileri al (parent_id = 0)
        $rootCategories = \App\Models\Category::where('type','product')
            ->where('parent_id', 0);
           
        if ($selectedCustomerId) {
            $rootCategories->where('customer_id', $selectedCustomerId);
        }
        if ($selectedWebsiteId) {
            $rootCategories->where('website_id', $selectedWebsiteId);
        }

        $rootCategories = $rootCategories ->orderBy('count')->get();
        

        // Mevcut kategorinin parent tree'sini al (Türkiye > İstanbul > Bakırköy gibi)
        $categoryTree = [];
        if ($product->category_id) {
            $categoryTree = \App\Models\Category::getParentTree($product->category_id);
        }

        
        return view('admin_panel.products.update',[
            'product'=>$product,
            'tab'=>$tab,
            'categories'=>$categories,
            'rootCategories'=>$rootCategories,
            'categoryTree'=>$categoryTree,
            'selectedLink'=>$selectedLink,
            'product_txt'=>str_replace("\"","'",($product['description'])),
            'youtube_link'=>  (!empty($product['youtube_link'])) ? GeneralHelper::makeYouTube($product['youtube_link']) : ''
        ]);
    }
    public function update(Request $request ){
        try{
            $product = Product::find($request['id']);
            if(!$product){
                return $this->error([''], __('products.not_found'), 404);
            }

            // DEMO_MODE: hiçbir güncelleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return $this->success([''], __('products.updated_success'), 200);
            }

            // customer_id ve website_id kontrolü - sadece aynı customer/website'den gelen istekler
            $customerId = Session::get('customer_id');
            $websiteId = Session::get('website_id');

            if ($customerId && $product->customer_id != $customerId) {
                return $this->error([''], __('products.no_permission_update'), 403);
            }

            if ($websiteId && $product->website_id != $websiteId) {
                return $this->error([''], __('products.no_permission_update'), 403);
            }

            // Slug kontrolü - eğer slug değiştiyse ve duplicate varsa randomNumber ekle
            $newSlug = $request['slug'] ?? $product->slug;
            if ($newSlug != $product->slug) {
                $originalSlug = $newSlug;
                $maxAttempts = 100;
                $attempts = 0;

                while (Product::where('slug', $newSlug)->where('id', '!=', $product->id)->exists()
                 && $attempts < $maxAttempts) {
                    $randomNumber = rand(1000, 9999);
                    $newSlug = $originalSlug . '-' . $randomNumber;
                    $attempts++;
                }

                // Eğer hala duplicate varsa, counter ekle
                if (Product::where('slug', $newSlug)->where('id', '!=', $product->id)->exists()) {
                    $counter = 1;
                    while (Product::where('slug', $newSlug)->where('id', '!=', $product->id)->exists() && $counter < 1000) {
                        $newSlug = $originalSlug . '-' . rand(1000, 9999) . '-' . $counter;
                        $counter++;
                    }
                }

                // Slug değiştiyse dosya klasörünü yeniden adlandır

            }


            $oldCategoryId = $product->category_id;
            $oldCount = $product->count;
            $newCategoryId = $request['selected_category_id'];
            $newCount = $request['count'] ?? $oldCount;

            // Kategori değiştiyse veya count değiştiyse
            if ($oldCategoryId != $newCategoryId || $oldCount != $newCount) {
                // Eski kategori != yeni kategori ise
                if ($oldCategoryId != $newCategoryId) {
                    // Eski kategorideki product kayıtları için: old_count >= count olanlar count.decrement(1)
                    Product::where('category_id', $oldCategoryId)
                        ->where('customer_id', $customerId)
                        ->where('website_id', $websiteId)
                        ->where('id', '!=', $product->id)
                        ->where('count', '>=', $oldCount)
                        ->decrement('count', 1);

                    // Yeni kategorideki product kayıtları için: new_count >= count olanlar count.increment(1)
                    if ($newCategoryId) {
                        Product::where('category_id', $newCategoryId)
                            ->where('customer_id', $customerId)
                            ->where('website_id', $websiteId)
                            ->where('id', '!=', $product->id)
                            ->where('count', '>=', $newCount)
                            ->increment('count', 1);
                    }
                } else {
                    // Aynı kategoride ve sadece sırası değişmiş ise, sıralamayı yeniden oluştur
                    if ($oldCount != $newCount) {
                        // Eski pozisyondan yeni pozisyona taşıma
                        if ($oldCount < $newCount) {
                            // Aşağı taşıma: eski pozisyon ile yeni pozisyon arasındaki ürünlerin count'unu azalt
                            Product::where('category_id', $newCategoryId)
                                ->where('customer_id', $customerId)
                                ->where('website_id', $websiteId)
                                ->where('id', '!=', $product->id)
                                ->where('count', '>', $oldCount)
                                ->where('count', '<=', $newCount)
                                ->decrement('count', 1);
                        } else {
                            // Yukarı taşıma: yeni pozisyon ile eski pozisyon arasındaki ürünlerin count'unu artır
                            Product::where('category_id', $newCategoryId)
                                ->where('customer_id', $customerId)
                                ->where('website_id', $websiteId)
                                ->where('id', '!=', $product->id)
                                ->where('count', '>=', $newCount)
                                ->where('count', '<', $oldCount)
                                ->increment('count', 1);
                        }
                    }
                }
            }

            $product->title = $request['title'];
            $product->slug = $newSlug;
            $product->category_id = $newCategoryId;
            $product->description = $request['product'];
            $product->start_price = $request['start_price'];
            $product->buy_now_price = $request['buy_now_price'];
            $product->bid_price = $request['bid_price'];
            $product->youtube_link = $this->youtube_post($request['youtube_link']);
            // Onay durumu: checkbox işaretliyse verified = now(), verified_by = giriş yapan kullanıcı
            if (!empty($request['verified'])) {
                $product->verified = now();
                $product->verified_by = Auth::user()->id;
            } else {
                $product->verified = null;
                $product->verified_by = 0;
            }
            $product->prologue = $request['prologue'];
            $product->count = $newCount;
             $product->save();

          return  $this->success([''], __('products.updated_success'), 200);
        }catch (Exception $e){
           // return response()->json(['error' => $e->getMessage()], 500);
            return  $this->error([''], $e->getMessage() ,500);
        }
    }

    public function update_product_images(Request $request){
        try{
            $productId = $request->input('id');
            if (!$productId) {
                return $this->error([''], 'Ürün ID bulunamadı', 400);
            }

            // DEMO_MODE: dosya yükleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return $this->success([''], __('products.images_updated'), 200);
            }

            $product = Product::find($productId);
            if (!$product) {
                return $this->error([''], 'Ürün bulunamadı', 404);
            }

            // Image server'a yükleme işlemi
            $result = $this->service->upload_multi_files($request, $product);
            
            if (isset($result['error'])) {
                Log::error('Product Images Upload Error', [
                    'error' => $result['error'],
                    'product_id' => $productId,
                    'request_files' => array_keys($request->allFiles())
                ]);
                return $this->error([''], $result['error'], 500);
            }
            
            if (isset($result['success']) && $result['success']) {
                return $this->success([''], $result['message'] ?? __('products.images_updated'), 200);
            }

            return $this->error([''], __('products.images_updated_error'), 500);
        }catch (\Exception $e){
            Log::error('Product Images Upload Exception', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'request_data' => $request->except(['product_images'])
            ]);
            return $this->error([''], $e->getMessage() ,500);
        }
    }

    public function destroy(Request $request)
    {
        $product = Product::find($request->input('id') ?? $request->route('product'));

        if(!$product){
            return redirect()->route('Products.index')->with('error', __('products.not_found'));
        }

        // DEMO_MODE: silme yapma, sadece success dön
        if (env('DEMO_MODE')) {
            return redirect()->route('Products.index')->with('success', __('products.deleted_success'));
        }

        // customer_id ve website_id kontrolü
        $customerId = $product->customer_id; //Session::get('customer_id');
        $websiteId = $product->website_id; //Session::get('website_id');

        if ($customerId && $product->customer_id != $customerId) {
            return redirect()->route('Products.index')->with('error', __('products.no_permission_delete'));
        }

        if ($websiteId && $product->website_id != $websiteId) {
            return redirect()->route('Products.index')->with('error', __('products.no_permission_delete'));
        }

      //  $this->service->deleteProduct($product);
        $product->delete();
        return redirect()->route('Products.index')->with('success', __('products.deleted_success'));
    }
    public function show_product_images( $product_id,$img_id=0,$rank=0 ){
        $product = Product::find($product_id);

        if (!$product) {
            return '<div class="alert alert-danger">' . __('products.not_found') . '</div>';
        }

        if($img_id>0 && $rank>0){
            $img = ProductMedia::find($img_id);

            if ($img) {
                $oldCount = $img->count;
                if($rank > $oldCount){
                    ProductMedia::where('id', '!=', $img['id'])
                        ->where('count','>',$oldCount)
                        ->where('product_id','=',$img['product_id'])
                        ->where('count','<=',$rank)->decrement('count',1);
                }else{
                    ProductMedia::where('count','<',$oldCount)
                        ->where('count','>=',$rank)
                        ->where('product_id','=',$img['product_id'])
                        ->where('id', '!=', $img['id'])
                        ->increment('count',1);
                }
                $img->count = $rank;
                $img->save();
            }
        }

        $images = ProductMedia::where('product_id','=',$product_id)->orderBy('count')->get();
        $count = $images->count();

        return view('admin_panel.products.tabs.images_list',[
            'product' => $product,
            'count' => $count,
            'images' => $images
        ]);
    }

    public function delete_product_image($img_id){
        try {
            // DEMO_MODE: silme yapma, sadece ok dön
            if (env('DEMO_MODE')) {
                return response()->json("ok");
            }

            $img = ProductMedia::find($img_id);

            if (!$img) {
                return response()->json("error", 404);
            }

            $product = $img->product;
            if (!$product) {
                return response()->json("error", 404);
            }

            // Image server'dan silme işlemi
            try {
                \App\Http\Controllers\MediaController::deleteFromImageServer($img->id);
            } catch (\Exception $e) {
                Log::error('ProductMedia silme hatası (IMAGE_SERVER): ' . $e->getMessage());
            }

            // Count'u güncelle - silinen resimden sonraki resimlerin count'unu azalt
            ProductMedia::where('product_id','=',$img['product_id'])
                ->where('count','>',$img['count'])
                ->decrement('count',1);

            $img->delete();
            return response()->json("ok");
        } catch (Exception $e) {
            return response()->json("error: " . $e->getMessage(), 500);
        }
    }

    public function show_image($type='image',$id){

        if($type=='image'){
            $image = ProductImage::find($id);

            $img= 'files/products/'.$image->product()->first()->slug.'/'.$image->image;
        }else{
            $image = Product::find($id);

            $img= 'files/products/'.$image->slug.'/'.substr($image->icon,3);
        }

        return view('admin.panel.products.show_image',[
            'img'=>$img]);
    }

    public function delete_bid($bid_id){
        try {
            $bid = \App\Models\ProductBid::find($bid_id);

            if (!$bid) {
                return response()->json(['status' => 'error', 'message' => __('products.bid_not_found')], 404);
            }

            $bid->delete();
            return response()->json(['status' => 'success', 'message' => __('products.bid_deleted')]);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function get_comment($comment_id){
        try {
            $comment = \App\Models\Comment::with('user', 'answers.user')->find($comment_id);

            if (!$comment) {
                return response()->json(['status' => 'error', 'message' => __('products.comment_not_found')], 404);
            }

            return response()->json([
                'status' => 'success',
                'comment' => [
                    'id' => $comment->id,
                    'comment' => $comment->comment,
                    'verified' => $comment->verified,
                    'created_at' => $comment->created_at ? $comment->created_at->format('d.m.Y H:i') : null,
                    'user' => $comment->user ? [
                        'id' => $comment->user->id,
                        'name' => $comment->user->name,
                        'username' => $comment->user->username,
                        'email' => $comment->user->email,
                        'avatar' => $comment->user->avatar
                    ] : null,
                    'answers' => $comment->answers ? $comment->answers->map(function($answer) {
                        return [
                            'id' => $answer->id,
                            'comment' => $answer->comment,
                            'user' => $answer->user ? [
                                'name' => $answer->user->name,
                                'username' => $answer->user->username
                            ] : null,
                            'created_at' => $answer->created_at ? $answer->created_at->format('d.m.Y H:i') : null
                        ];
                    }) : []
                ]
            ]);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function update_comment(Request $request, $comment_id){
        try {
            $comment = \App\Models\Comment::find($comment_id);

            if (!$comment) {
                return response()->json(['status' => 'error', 'message' => __('products.comment_not_found')], 404);
            }

            // DEMO_MODE: güncelleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return response()->json(['status' => 'success', 'message' => __('products.comment_updated')]);
            }

            $comment->comment = $request->input('comment');
            $comment->verified = $request->input('verified', 0);
            $comment->save();

            return response()->json(['status' => 'success', 'message' => __('products.comment_updated')]);
        } catch (Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function approve($product_id){
        try {
            $product = Product::find($product_id);

            if (!$product) {
                return redirect()->route('Products.index', ['pending' => '1'])->with('error', __('products.not_found'));
            }

            $product->verified = now();
            $product->verified_by = Auth::user()->id;
            $product->save();

            return redirect()->route('Products.index', ['pending' => '1'])->with('success', __('products.approved_success'));
        } catch (Exception $e) {
            return redirect()->route('Products.index', ['pending' => '1'])->with('error', $e->getMessage());
        }
    }

    public function getCount(Request $request, $category_id){
        try {
            $customerId = $request->input('customer_id') ?: Session::get('customer_id');
            $websiteId = $request->input('website_id') ?: Session::get('website_id');

            // Seçilen kategoriye göre ürün sayısını al
            $query = Product::where('category_id', $category_id);

            if ($customerId) {
                $query->where('customer_id', $customerId);
            }

            if ($websiteId) {
                $query->where('website_id', $websiteId);
            }

            $maxCount = $query->max('count') ?? 0;
            $productCount = $query->count();

            return response()->json([
                'max_count' => $maxCount,
                'product_count' => $productCount
            ]);
        } catch (Exception $e) {
            return response()->json([
                'max_count' => 0,
                'product_count' => 0,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function delete_youtube_video($product_id){
        try {
            $product = Product::find($product_id);

            if (!$product) {
                return redirect()->route('Products.edit', ['product' => $product_id, 'tab' => 0])
                    ->with('error', __('products.not_found'));
            }

            // DEMO_MODE: güncelleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return redirect()->route('Products.edit', ['product' => $product_id, 'tab' => 0])
                    ->with('success', __('products.delete_video_success'));
            }

            // customer_id ve website_id kontrolü
            $customerId = Session::get('customer_id');
            $websiteId = Session::get('website_id');

            if ($customerId && $product->customer_id != $customerId) {
                return redirect()->route('Products.edit', ['product' => $product_id, 'tab' => 0])
                    ->with('error', __('products.no_permission_update'));
            }

            if ($websiteId && $product->website_id != $websiteId) {
                return redirect()->route('Products.edit', ['product' => $product_id, 'tab' => 0])
                    ->with('error', __('products.no_permission_update'));
            }

            $product->youtube_link = null;
            $product->save();

            return redirect()->route('Products.edit', ['product' => $product_id, 'tab' => 0])
                ->with('success', __('products.delete_video_success'));
        } catch (Exception $e) {
            return redirect()->route('Products.edit', ['product' => $product_id, 'tab' => 0])
                ->with('error', $e->getMessage());
        }
    }

    public function delete_all_product_images($productId){
        try {
            $product = Product::findOrFail($productId);

            // Product'a ait tüm ProductMedia kayıtlarını bul
            $mediaRecords = ProductMedia::where('product_id', $productId)->get();

            if ($mediaRecords->count() == 0) {
                return response()->json([
                    'success' => false,
                    'message' => __('products.no_images_to_delete')
                ], 404);
            }

            $deletedCount = $mediaRecords->count();

            // Tüm ProductMedia kayıtlarını sil - image server'dan da silinecek
            foreach ($mediaRecords as $media) {
                try {
                    \App\Http\Controllers\MediaController::deleteFromImageServer($media->id);
                } catch (\Exception $e) {
                    Log::error('ProductMedia silme hatası (IMAGE_SERVER): ' . $e->getMessage());
                }
                $media->delete();
            }

            return response()->json([
                'success' => true,
                'message' => __('products.all_images_deleted_success', ['count' => $deletedCount])
            ]);
        } catch (Exception $e) {
            Log::error('deleteAllProductImages hatası: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function getWebsiteProductMediaLibrary(Request $request, $websiteId)
    {
        try {
            $perPage = $request->input('per_page', 24);
            $page = $request->input('page', 1);
            $excludeProductId = $request->input('exclude_product_id');

            if (!$websiteId || $websiteId == 0) {
                return response()->json([
                    'success' => false,
                    'error' => 'Geçersiz website ID'
                ], 400);
            }

            // Website'e ait tüm ProductMedia dosyalarını getir
            $mediaQuery = ProductMedia::where('website_id', $websiteId)
                ->whereNotNull('path');

            // Eğer exclude_product_id varsa, o product'a ait resimleri hariç tut
            if ($excludeProductId) {
                $mediaQuery->where(function($query) use ($excludeProductId) {
                    $query->where('product_id', '!=', $excludeProductId)
                          ->orWhereNull('product_id')
                          ->orWhere('product_id', 0);
                });
            }

            $mediaQuery->orderBy('created_at', 'desc');

            // Toplam kayıt sayısı
            $total = $mediaQuery->count();

            // Sayfalama ile getir
            $media = $mediaQuery->skip(($page - 1) * $perPage)
                ->take($perPage)
                ->get();

            // Media dosyalarını formatla
            $formattedMedia = $media->map(function($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'path' => $item->path,
                    'thumb_url' => route('product-media.show', $item->id),
                    'original_url' => route('product-media.show', $item->id) . '?original=1',
                    'mime_type' => $item->mime_type,
                    'size' => $item->size,
                    'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i:s') : null,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $formattedMedia,
                'pagination' => [
                    'current_page' => (int)$page,
                    'per_page' => (int)$perPage,
                    'total' => $total,
                    'last_page' => $total > 0 ? ceil($total / $perPage) : 1,
                    'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
                    'to' => $total > 0 ? min($page * $perPage, $total) : 0
                ]
            ]);
        } catch (Exception $e) {
            Log::error('getWebsiteProductMediaLibrary hatası', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'website_id' => $websiteId
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Resimler yüklenirken bir hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    public function add_media_to_product(Request $request)
    {
        try {
            $productId = $request->input('product_id');
            $mediaIds = $request->input('media_ids', []);

            if (!$productId) {
                return response()->json([
                    'success' => false,
                    'error' => 'Product ID gerekli'
                ], 400);
            }

            if (empty($mediaIds) || !is_array($mediaIds)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Media ID\'leri gerekli'
                ], 400);
            }

            // DEMO_MODE: ekleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return response()->json([
                    'success' => true,
                    'message' => count($mediaIds) . ' resim başarıyla eklendi.',
                    'added_count' => count($mediaIds)
                ]);
            }

            // Product'u kontrol et
            $product = Product::findOrFail($productId);

            // Product'a ait mevcut media'ların maksimum count değerini al
            $maxCount = ProductMedia::where('product_id', $productId)->max('count');
            $currentMediaCount = $maxCount ?? 0;

            // Seçili media kayıtlarının kaynağını bozmadan, hedef product için kopya kayıt oluştur
            $addedCount = 0;
            $startCount = $currentMediaCount + 1;

            DB::transaction(function () use ($mediaIds, $product, $productId, $startCount, &$addedCount) {
                foreach ($mediaIds as $index => $mediaId) {
                    $originalMedia = ProductMedia::find($mediaId);
                    if (!$originalMedia) {
                        continue;
                    }

                    // Media'nın website_id'si product'ın website_id'si ile eşleşmeli
                    if ((int) $originalMedia->website_id !== (int) $product->website_id) {
                        continue;
                    }

                    // Kaynak kaydı değiştirme; aynı dosyaya referans veren yeni ProductMedia kaydı oluştur
                    ProductMedia::create([
                        'user_id' => $originalMedia->user_id,
                        'path' => $originalMedia->path,
                        'name' => $originalMedia->name,
                        'mime_type' => $originalMedia->mime_type,
                        'size' => $originalMedia->size,
                        'customer_id' => $product->customer_id,
                        'website_id' => $product->website_id,
                        'product_id' => $productId,
                        'count' => $startCount + $index,
                    ]);

                    $addedCount++;
                }
            });

            Log::info('addMediaToProduct: Başarılı', [
                'product_id' => $productId,
                'media_ids' => $mediaIds,
                'added_count' => $addedCount
            ]);

            return response()->json([
                'success' => true,
                'message' => $addedCount . ' resim başarıyla eklendi.',
                'added_count' => $addedCount
            ]);
        } catch (Exception $e) {
            Log::error('addMediaToProduct hatası', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Resimler eklenirken bir hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }
}
