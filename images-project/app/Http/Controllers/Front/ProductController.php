<?php

namespace App\Http\Controllers\Front;

use App\Http\Controllers\Controller;
use App\Mail\ProductWinMail;
use App\Models\Comment;
use App\Models\ProductBid;
use Illuminate\Http\Request;
use App\Traits\HttpResponses;
use Exception;
use App\Models\Product;
use App\Models\Category;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use App\Http\Services\ProductServices;
use App\Http\Controllers\Helpers\GeneralHelper;
use App\Models\ProductImage;

use Illuminate\Database\Eloquent\ModelNotFoundException;
class ProductController extends Controller
{


    use HttpResponses;
    private $service;
    
    public function __construct(ProductServices $service){
        $this->service = $service;
    }


    public function product_bids($product_id,$page=0){
        $per_page=10;
        $bids = ProductBid::where('product_id','=',$product_id)->orderBy('id','DESC');
        $page_count = ceil($bids->count() / $per_page);
        $bids = $bids->offset(($page*$per_page))->limit($per_page)->get();
      //  return $bids;
      //  return $page."::".$product_id.":".$page_count."::".$bids->count();
      return view('front.partials.product_bids',compact('bids','page_count','page','product_id'));
    }

public function comment_post(Request $request){
    if(Auth::id()){
        try{

            $msg = ($request['comment_id']>0) ? 'Yanıtınız':'Yorumunuz';
            $comment = new Comment();
            $comment->product_id = $request['product_id'];
            $comment->comment_id = $request['comment_id'];
            $comment->comment = $request['comment'];
            $comment->user_id = Auth::id();
                $comment->verified =0;
                $comment->save();


             return  $this->success([''], $msg.' için teşekkür ederiz',201);


         }catch (Exception $e){
            // return response()->json(['error' => $e->getMessage()], 500);
             return  $this->error([''], $e->getMessage() ,500);
         }
    }
}

public function product_make_comment($product_id,$comment_id=0){
    $comment = ($comment_id>0)? Comment::find($comment_id):null;
    $product= Product::find($product_id);
    return view('front.partials.make_comment',compact( 'product_id','comment','product'));
}
public function product_comments($product_id,$page=0){
 
    $per_page=10;
    $comments = Comment::with('answers')->where('product_id','=',$product_id)->where('comment_id','=',0)->orderBy('id','DESC');
    $page_count = ceil($comments->count() / $per_page);
    $comments = $comments->offset(($page*$per_page))->limit($per_page)->get();
  //  return $bids;
  //  return $page."::".$product_id.":".$page_count."::".$bids->count();
  return view('front.partials.product_comments_inner',compact('comments','page_count','page','product_id'));
}
    public function product_detail($slug,$id){
        try {
            $product = Product::with('images','user','bids','category','comments')->where('slug', $slug)->findOrFail($id);


            $title = $product['title'];
            $cat_array = [];
            foreach($product->category()->first()->parentTree() as $ca){
                $cat_array[]=['name'=>$ca['name'],'slug'=>$ca['slug']];
            }
            $similar = Product:: whereNotNull('verified')->where('id','<>',$product['id'])
            ->inRandomOrder()->limit(8)->get();

            if(!Auth::id()){
                Session::put('return_link',route('product_detail',[$product['slug'],$product['id']]));
            }else{
                Session::forget('return_link');
            }
            return view('front.product_detail',compact('product','cat_array','title','similar' ));
        } catch (ModelNotFoundException $e) {
            // Automatically return a 404 page
          //  abort(404);
          return view('front.not_found');
        }


    }

    private function product_win(Product $product){
         $product->update(['winner_id'=> Auth::id()]);

         Mail::to($product->winner()->first()->email)->send(new ProductWinMail());
    }

    public function make_offer(Request $request){
        if(Auth::id()){
            try{
                $product = Product::find($request['product_id']);
                if($product['new_price']+$request['users_bid']<$product['buy_now_price']){
                    $bid =$request['users_bid'];
                    $new_price =  (($product['new_price']>0)?$product['new_price']:$product['current_price'])+$request['users_bid'];
                    $msg = $new_price . " TL  Teklifiniz başarı ile alınmıştır ,teşekkür ederiz";


                }else{
                    $new_price = $product['buy_now_price'];
                    $bid = $product['buy_now_price']-$product['new_price'];
                    $msg = $new_price. " TL Teklifiniz ile ürünü kazandınız ,tebrik ederiz";
                    $this->product_win($product);


                }


                     $pb = new ProductBid();
                     $pb->product_id = $request['product_id'];
                     $pb->user_id = Auth::id();
                     $pb->bid_price = $bid;
                     $pb->save();


                     $product->new_price = $new_price;
                     $product->save();


                 return  $this->success([''], $msg,201);


             }catch (Exception $e){
                // return response()->json(['error' => $e->getMessage()], 500);
                 return  $this->error([''], $e->getMessage() ,500);
             }
        }
    }

    // Kullanıcının kendi ürünlerini göster
    public function index(Request $request, $cat_id = null){
        if(!Auth::id()){
            return redirect()->route('user-login');
        }
        
        // Route'dan cat_id al (category/{cat_id} veya query string)
        $cat_id = $request->route('cat_id') ?? $cat_id;
        
        $products = Product::with('category')->where('user_id', Auth::id());
        
        // Kategori filtresi - recursive olarak tüm alt kategoriler dahil
        if($cat_id){
            $categoryService = new \App\Http\Services\CategoryServices();
            $categoryIds = $categoryService->getAllChildIds($cat_id, 'product');
            $products->whereIn('category_id', $categoryIds);
        }
        
        $products = $products->orderBy('updated_at', 'DESC')->get();
        
        // Seçili kategori bilgisini view'a gönder
        $selectedCategory = $cat_id ? Category::find($cat_id) : null;
        
        return view('front.user_products.index', [
            'products' => $products,
            'selectedCategory' => $selectedCategory,
            'cat_id' => $cat_id
        ]);
    }

    // Ürün oluşturma sayfası
    public function create(){
        if(!Auth::id()){
            return redirect()->route('user-login');
        }
        
        $categories = Category::where('type', 'product')->where('show', 1)->orderBy('rank')->get();
        
        return view('front.user_products.create', [
            'categories' => $categories
        ]);
    }

    // Ürün kaydetme
    public function store(Request $request){
        if(!Auth::id()){
            return redirect()->route('user-login');
        }
        
        try{
            // Slug klasörünü önce oluştur
            $slug = $request['slug'];
            $slugPath = public_path("files/products/" . $slug);
            if (!file_exists($slugPath)) {
                mkdir($slugPath, 0755, true);
            }
            
            // Icon oluştur (klasör artık var)
            $icon = $this->service->create_icon($request, $slug);
            
            $product = Product::create([
                'title' => $request['title'],
                'slug' => $slug,
                'start_price' => $request['start_price'],
                'current_price' => $request['start_price'],
                'buy_now_price' => $request['buy_now_price'],
                'bid_price' => $request['bid_price'],
                'description' => $request['product'],
                'category_id' => $request['selected_category_id'],
                'user_id' => Auth::id(),
                'youtube_link' => $request['youtube_link'],
                'icon' => $icon,
                'winner_id' => 0,
                'verified' => null, // Kullanıcı ürünleri admin onayı bekler
                'prologue' => $request['prologue'],
            ]);
            
            $this->service->upload_multi_files($request, $product);
            
            if ($request->ajax() || $request->wantsJson()) {
                return $this->success(['redirect' => route('user-products.index')], "Ürün Eklendi", 201);
            }
            
            return redirect()->route('user-products.index')->with('success', 'Ürün başarıyla eklendi.');
        }catch (Exception $e){
            \Log::error('Product store error: ' . $e->getMessage());
            \Log::error('Stack trace: ' . $e->getTraceAsString());
            return $this->error([''], $e->getMessage(), 500);
        }
    }

    // Ürün düzenleme sayfası
    public function edit($id, $tab = 0){
        if(!Auth::id()){
            return redirect()->route('user-login');
        }
        
        $product = Product::with('images', 'category')->where('user_id', Auth::id())->find($id);
        
        if(!$product){
            return redirect()->route('user-products.index')->with('error', 'Ürün bulunamadı');
        }
        
        $categories = Category::where('type', 'product')->where('show', 1)->orderBy('rank')->get();
        
        return view('front.user_products.update', [
            'product' => $product,
            'tab' => $tab,
            'categories' => $categories,
            'product_txt' => str_replace("\"", "'", ($product['description'])),
            'youtube_link' => (!empty($product['youtube_link'])) ? GeneralHelper::makeYouTube($product['youtube_link']) : ''
        ]);
    }

    // Ürün güncelleme
    public function update(Request $request, $id){
        if(!Auth::id()){
            return redirect()->route('user-login');
        }
        
        try{
            $product = Product::where('user_id', Auth::id())->find($id);
            
            if(!$product){
                return $this->error([''], 'Ürün bulunamadı', 404);
            }
            
            if($request['slug'] != $product['slug']){
                rename(public_path('files/products/'.$product->slug."/"), public_path('files/products/'.$request['slug']."/"));
            }
            
            $icon = $this->service->create_icon($request, $request['slug']);
            
            if(!empty($icon)){
                if(!empty($product->icon)){
                    @unlink(public_path('files/products/'.$request['slug']."/".$product->icon));
                    @unlink(public_path('files/products/'.$request['slug']."/100h".$product->icon));
                    @unlink(public_path('files/products/'.$request['slug']."/500x500".$product->icon));
                    @unlink(public_path('files/products/'.$request['slug']."/1000w".$product->icon));
                }
                $product->icon = $icon;
            }
            
            $product->title = $request['title'];
            $product->slug = $request['slug'];
            $product->category_id = $request['selected_category_id'];
            $product->description = $request['product'];
            $product->start_price = $request['start_price'];
            $product->buy_now_price = $request['buy_now_price'];
            $product->bid_price = $request['bid_price'];
            $product->youtube_link = $request['youtube_link'];
            $product->prologue = $request['prologue'];
            $product->save();
            
            $this->service->upload_multi_files($request, $product);
            
            if ($request->ajax() || $request->wantsJson()) {
                return $this->success(['redirect' => route('user-products.index')], "Ürün Güncellendi", 200);
            }
            
            return redirect()->route('user-products.index')->with('success', 'Ürün başarıyla güncellendi.');
        }catch (Exception $e){
            return $this->error([''], $e->getMessage(), 500);
        }
    }

    // Ürün silme
    public function destroy($id){
        if(!Auth::id()){
            return redirect()->route('user-login');
        }
        
        try{
            $product = Product::where('user_id', Auth::id())->find($id);
            
            if(!$product){
                return redirect()->route('user-products.index')->with('error', 'Ürün bulunamadı');
            }
            
            $this->service->deleteProduct($product);
            $product->delete();
            
            return redirect()->route('user-products.index')->with('success', 'Ürün başarıyla silindi.');
        }catch (Exception $e){
            return redirect()->route('user-products.index')->with('error', $e->getMessage());
        }
    }
}
