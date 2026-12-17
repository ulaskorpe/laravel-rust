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
//use App\Mail\UserCreatedEmail;
///use App\Models\User;
use App\Models\Category;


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

        $products = Product::with('category','user','images');

        // Session'daki customer_id ve website_id'ye göre filtreleme
        if ($customerId) {
            $products->where('customer_id', $customerId);
        }

        if ($websiteId) {
            $products->where('website_id', $websiteId);
        }

        // Kategori filtresi - recursive olarak tüm alt kategoriler dahil
        if($cat_id){
            $categoryService = new \App\Http\Services\CategoryServices();
            $categoryIds = $categoryService->getAllChildIds($cat_id);
            $products->whereIn('category_id', $categoryIds);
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

        return view('admin_panel.products.index',[
            'products'=>$products,
            'selectedLink'=>'products-index',
            'selectedCategory'=>$selectedCategory,
            'cat_id'=>$cat_id,
            'pendingApproval'=>$pendingApproval,
            'selectedCustomerId' => $customerId,
            'selectedWebsiteId' => $websiteId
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
        $selectedCustomerId = Session::get('customer_id');
        $selectedWebsiteId = Session::get('website_id');

        // Parent_id = 0 olan kategorileri getir (count'a göre sırala)
        $rootCategories = Category::where('type', 'product')
            ->where('parent_id', 0);

        if ($selectedCustomerId) {
            $rootCategories->where('customer_id', $selectedCustomerId);
        }

        if ($selectedWebsiteId) {
            $rootCategories->where('website_id', $selectedWebsiteId);
        }

        $rootCategories = $rootCategories->orderBy('count')->get();

        return view('admin_panel.products.create', [
            'selectedLink' => 'products-index',
            'selectedCustomerId' => $selectedCustomerId,
            'selectedWebsiteId' => $selectedWebsiteId,
            'rootCategories' => $rootCategories
        ]);
    }

    /**
     * Kategorinin alt kategorilerini getir (ajax için)
     */
    public function getCategoryChildren($category_id)
    {
        try {
            $selectedCustomerId = Session::get('customer_id');
            $selectedWebsiteId = Session::get('website_id');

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
            $customerId = Session::get('customer_id');
            $websiteId = Session::get('website_id');

            // Create modunda customer_id ve website_id zorunlu
            if (!$customerId || !$websiteId) {
                return $this->error([''], __('products.customer_website_required'), 422);
            }

            // Slug'ı title'dan oluştur (eğer gönderilmediyse)
            $slug = $request['slug'] ?? '';
            if (empty($slug) && !empty($request['title'])) {
                $slug = \Illuminate\Support\Str::slug($request['title']);
            }

            // Slug boşsa hata ver
            if (empty($slug)) {
                return $this->error([''], __('products.validation_slug_required'), 422);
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
                while (Product::where('slug', $slug)->exists() && $counter < 1000) {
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
            $product->verified_by = Auth::user()->id;
            $product->youtube_link = $this->youtube_post($request['youtube_link']);
            $product->winner_id = 0;
            $product->verified = now();
            $product->prologue = $request['prologue'];
            $product->customer_id = $customerId;
            $product->website_id = $websiteId;
            $product->count = $requestedCount;
            $product->save();


            // $product= Product::create([
            //     'title'=>$request['title'],
            //     'slug'=>$slug,
            //     'start_price'=>$request['start_price'],
            //     'current_price'=>0,
            //     'buy_now_price'=>0,
            //     'bid_price'=>0,
            //     'description'=>$request['product'],
            //     'category_id'=>$categoryId,
            //     'user_id'=>Auth::user()->id,
            //     'verified_by'=>Auth::user()->id,
            //     'youtube_link'=>$this->youtube_post($request['youtube_link']),
            //     'winner_id'=>0,
            //     'verified'=>now(),
            //     'prologue'=>$request['prologue'],
            //     'customer_id'=>$customerId,
            //     'website_id'=>$websiteId,
            //     'count'=>$requestedCount,

            // ]);

            // Count güncelleme - aynı kategorideki ürünlerin count'unu artır
            Product::where('category_id', $categoryId)
                ->where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->where('id', '!=', $product->id)
                ->where('count', '>=', $requestedCount)
                ->increment('count', 1);

            // Image ProductMedia kaydını oluştur (product_id ile)
            if(!empty($request->file('icon'))){

                $imageMediaId = $this->service->create_image($request, 'icon', $product->id);
                if ($imageMediaId && $imageMediaId > 0) {
                    appSysLog('info-img'.$imageMediaId."::".$product->id, 'store: ProductMedia kaydı oluşturuldu', $imageMediaId, true);
                    // ProductMedia kaydını product_id ile güncelle (eğer henüz set edilmemişse)
                    \App\Models\ProductMedia::where('id', $imageMediaId)->update(['product_id' => $product->id, 'count' => 0]);
                }
            }

            return  $this->success([''], __('products.created_success'), 201);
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
        $categories = \App\Models\Category::where('type','product')->orderBy('count')->get();
        $selectedLink = 'products-index';

        // Session'dan customer_id ve website_id al
        $selectedCustomerId = Session::get('customer_id');
        $selectedWebsiteId = Session::get('website_id');

        // Root kategorileri al (parent_id = 0)
        $rootCategories = \App\Models\Category::where('type','product')
            ->where('parent_id', 0)
            ->orderBy('count');

        if ($selectedCustomerId) {
            $rootCategories->where('customer_id', $selectedCustomerId);
        }
        if ($selectedWebsiteId) {
            $rootCategories->where('website_id', $selectedWebsiteId);
        }

        $rootCategories = $rootCategories->get();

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

                while (Product::where('slug', $newSlug)->where('id', '!=', $product->id)->exists() && $attempts < $maxAttempts) {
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

            // Eski icon ProductMedia kaydını sil




            $oldCategoryId = $product->category_id;
            $oldCount = $product->count;
            $newCategoryId = $request['selected_category_id'];
            $newCount = $request['count'] ?? $oldCount;

            // Kategori değiştiyse veya count değiştiyse
            if ($oldCategoryId != $newCategoryId || $oldCount != $newCount) {
                // Eski kategorideki ürünlerin count'unu düzenle
                if ($oldCategoryId != $newCategoryId) {
                    Product::where('category_id', $oldCategoryId)
                        ->where('customer_id', $customerId)
                        ->where('website_id', $websiteId)
                        ->where('count', '>', $oldCount)
                        ->decrement('count');
                }

                // Yeni kategorideki ürünlerin count'unu düzenle
                if ($newCategoryId) {
                    // Aynı count'a sahip ürünler varsa, onların count'unu artır
                    Product::where('category_id', $newCategoryId)
                        ->where('customer_id', $customerId)
                        ->where('website_id', $websiteId)
                        ->where('id', '!=', $product->id)
                        ->where('count', '>=', $newCount)
                        ->increment('count');
                }
            }

            $product->title = $request['title'];
            $product->slug = $newSlug;
            $product->category_id = $newCategoryId;
            $product->description = $request['product'];
            $product->start_price = $request['start_price'];
            $product->buy_now_price = $request['buy_now_price'];
            $product->bid_price = $request['bid_price'];
            $product->youtube_link = $request['youtube_link'];
            $product->verified = (!empty($request['verified']))? ((!empty($product['verified']))?$product['verified'] : now()) : null;
            $product->verified_by = (!empty($request['verified']))? ((!empty($product['verified_by']))?$product['verified_by'] : Auth::user()->id) : 0;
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
            $product = Product::find($request['id']);

            if (!$product) {
                return $this->error([''], 'Ürün bulunamadı', 404);
            }

            // Debug: Dosya kontrolü
            $hasMultipleFiles = $request->hasFile('multiple_files');
            $hasProductImages = $request->hasFile('product_images');
            $productImages = $request->file('product_images');

            // Log için (production'da kaldırılabilir)
            Log::info('Product Images Upload', [
                'product_id' => $product->id,
                'has_multiple_files' => $hasMultipleFiles,
                'has_product_images' => $hasProductImages,
                'product_images_count' => $productImages ? (is_array($productImages) ? count($productImages) : 1) : 0,
                'all_files' => $request->allFiles()
            ]);

            $this->service->upload_multi_files($request,$product);

            return $this->success([''], __('products.images_updated'), 200);
        }catch (Exception $e){
            Log::error('Product Images Upload Error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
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

        // customer_id ve website_id kontrolü
        $customerId = Session::get('customer_id');
        $websiteId = Session::get('website_id');

        if ($customerId && $product->customer_id != $customerId) {
            return redirect()->route('Products.index')->with('error', __('products.no_permission_delete'));
        }

        if ($websiteId && $product->website_id != $websiteId) {
            return redirect()->route('Products.index')->with('error', __('products.no_permission_delete'));
        }

        $this->service->deleteProduct($product);
        $product->delete();
        return redirect()->route('Products.index')->with('success', __('products.deleted_success'));
    }
    public function show_product_images( $product_id,$img_id=0,$rank=0 ){
        $product = Product::find($product_id);

        if (!$product) {
            return '<div class="alert alert-danger">' . __('products.not_found') . '</div>';
        }

        if($img_id>0 && $rank>0){
            $img = ProductImage::find($img_id);

            if ($img) {
                if($rank>$img['rank']){
                    ProductImage::where('id', '!=', $img['id'])
                        ->where('rank','>',$img['rank'])
                        ->where('product_id','=',$img['product_id'])
                        ->where('rank','<=',$rank)->decrement('rank',1);
                }else{
                    ProductImage::where('rank','<',$img['rank'])
                        ->where('rank','>=',$rank)
                        ->where('product_id','=',$img['product_id'])
                        ->where('id', '!=', $img['id'])
                        ->increment('rank',1);
                }
                $img->rank = $rank;
                $img->save();
            }
        }

        $images = ProductImage::where('product_id','=',$product_id)->orderBy('rank')->get();
        $count = $images->count();

        return view('admin_panel.products.tabs.images_list',[
            'product' => $product,
            'count' => $count,
            'images' => $images
        ]);
    }

    public function delete_product_image($img_id){
        try {
            $img = ProductImage::find($img_id);

            if (!$img) {
                return response()->json("error", 404);
            }

            $product = $img->product()->first();
            if ($product) {
                $basePath = public_path('files/products/'.$product->slug."/");
                @unlink($basePath . $img->image);
                @unlink($basePath . $img->image200);
                @unlink($basePath . $img->image50);
            }

            ProductImage::where('product_id','=',$img['product_id'])
                ->where('rank','>=',$img['rank'])
                ->decrement('rank',1);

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

    public function getCount($category_id){
        try {
            $customerId = Session::get('customer_id');
            $websiteId = Session::get('website_id');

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
}
