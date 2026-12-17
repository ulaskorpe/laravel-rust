<?php

namespace App\Http\Controllers;
use Auth;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Page;
//use App\Http\Requests\LoginUserRequest;
use Illuminate\Support\Facades\Session;
// use Illuminate\Support\Facades\Log;
// use Illuminate\Support\Facades\Mail;

// use App\Mail\ProductUpdatedMail;
// use App\Mail\UserCreatedEmail;
use App\Traits\HttpResponses;
use App\Models\Product;
use App\Models\Blog;
use App\Models\FAQ;
use App\Models\Category;
use Faker\Factory as Faker;
use App\Models\SysLog;
use App\Http\Services\CategoryServices;
use App\Http\Services\FrontEndServices;
use Illuminate\Support\Str;
use App\Models\Post;
use App\Models\Keyword;
use Illuminate\Support\Facades\DB;
class HomeController extends Controller
{

    use HttpResponses;

    private $faker ;
    private $frontEndService;
    public function __construct() {
        $this->faker = Faker::create();
        $this->frontEndService = new FrontEndServices();
    }


    public function sysLog($key=null){
        $clientIp =  $_SERVER['REMOTE_ADDR'] ;// $request->ip(); // Kullanıcının IP adresi
    //   appSysLog('incomingMessage', $clientIp ,json_encode(  $clientIp, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if (in_array($clientIp, ['192.168.56.1', '213.74.71.139','94.120.123.72'])) {
        // if ($clientIp === '192.168.56.1') {

                $data = SysLog::where('title','LIKE','%'.$key.'%')
                ->orWhere('type','LIKE','%'.$key.'%')
                ->orWhere('data','LIKE','%'.$key.'%')
                ->orderBy('id','DESC')->limit(100)->get();

            // Sadece bu IP için çalışacak kısım
            // return response()->json([
            //     'status' => 'ok',
            //     'message' => 'İzin verilen IP: ' . $clientIp,
            // ]);
            return view('sys_log_list',compact('data'));
        }

        // Diğer IP’ler için
        return response()->json([
            'status' => 'forbidden',
            'message' => 'Bu işlem için yetkiniz yok. IP: ' . $clientIp,
        ], 403);
    }


    public function index(){
           return "UNDER CONSTRUCTION";
       
         $home = Post::where('type_id','=',59)
         
         ->where('lang','=',session()->get('selectedLang'))->first();
         $about_us = Post::where('type_id','=',7)
         ->where('lang','=',session()->get('selectedLang'))
         ->first();
         $services = Post::where('type_id','=',56)
         ->where('lang','=',session()->get('selectedLang'))
         ->where('show_post','=',1)->limit(3)
         ->orderBy('count')->get();

         $packages = Post::where('type_id','=',54)
         ->where('lang','=',session()->get('selectedLang'))
         ->where('show_post','=',1)->limit(3)
         ->orderBy('count')->get();
 
         $templates = Post::where('type_id','=',61)
         ->where('lang','=',session()->get('selectedLang'))
         ->where('show_post','=',1)->limit(3)
         ->orderBy('count')->get();

 
         $blogs = Post::where('type_id','=',13)
         ->where('lang','=',session()->get('selectedLang'))
         ->where('show_post','=',1)->limit(3)
         ->orderBy('count')->get();


         $seo = Post::where('type_id','=',46)
         ->where('lang','=',session()->get('selectedLang'))
         ->first();
        return view('front.index' ,  compact('home','services','seo','about_us','packages','templates','blogs'));
        
           /// return response()->redirectTo('/login');
    }

    public function detail($slug,$id){
        $post = Post::with('keywords')->find($id);
      
        // Benzer template'leri tag'lere göre getir
        $similarTemplates = collect();
        if($post->type_id == 61){
            // Post'un keyword'lerini al
            $postKeywords = $post->getRelation('keywords');
            
            if($postKeywords->count() > 0){
                // Keyword ID'lerini al
                $keywordIds = $postKeywords->pluck('id')->toArray();
                
                // Bu keyword'lere sahip diğer template'leri bul (mevcut post hariç)
                $similarTemplates = Post::where('type_id', 61)
                    ->where('lang', session()->get('selectedLang'))
                    ->where('show_post', 1)
                    ->where('id', '!=', $post->id)
                    ->whereHas('keywords', function($query) use ($keywordIds) {
                        $query->whereIn('keywords.id', $keywordIds);
                    })
                    ->where('id', '!=', $post->id)
                    ->inRandomOrder()
                    ->limit(4)
                    ->get();
            }
            
            // Eğer benzer template bulunamazsa, rastgele 4 template getir
            if($similarTemplates->count() == 0){
                $similarTemplates = Post::where('type_id', 61)
                    ->where('lang', session()->get('selectedLang'))
                    ->where('show_post', 1)
                    ->where('id', '!=', $post->id)

                    ->inRandomOrder()
                    ->limit(4)
                    ->get();
            }
            
            return view('front.template_detail',compact('post', 'similarTemplates'));
        }else if($post->type_id == 56){
            // Benzer service'leri getir (rastgele 4 service)
            $similarServices = Post::where('type_id', 56)
                ->where('lang', session()->get('selectedLang'))
                
                ->where('show_post', 1)
                ->where('id', '!=', $post->id)
                ->inRandomOrder()
                ->limit(4)
                ->get();
            
            return view('front.service_detail',compact('post', 'similarServices'));

        }else if($post->type_id == 54){
            // Benzer service'leri getir (rastgele 4 service)
            $similarPackages = Post::where('type_id', 54)
                ->where('lang', session()->get('selectedLang'))
                
                ->where('show_post', 1)
                ->where('id', '!=', $post->id)
                ->inRandomOrder()
                ->limit(4)
                ->get();
            
            return view('front.package_detail',compact('post', 'similarPackages'));            
        }else if($post->type_id == 60){
            // Benzer package'leri getir (rastgele 4 package)
            $similarPackages = Post::where('type_id', 60)
                ->where('lang', session()->get('selectedLang'))
                ->where('show_post', 1)
                ->where('id', '!=', $post->id)
                ->inRandomOrder()
                ->limit(4)
                ->get();
            
            return view('front.package_detail',compact('post', 'similarPackages'));
        }else if($post->type_id == 13){
            return view('front.blog_detail',compact('post'));
        }
        return view('front.detail',compact('post'));
    }
 
    public function about(){

     
        $about_us = Post::where('type_id','=',7)
        ->where('lang','=',session()->get('selectedLang'))
        ->first();
         $keywords = $about_us->keywords;
         $description = $about_us->description;
        $packages = Post::where('type_id','=',54)
        ->where('lang','=',session()->get('selectedLang'))
        ->where('show_post','=',1)->limit(3)
        ->orderBy('count')->get();
        return view('front.about_us',compact('about_us','packages'
        ,'keywords','description'));
    }
    public function category_detail($slug,$id){
        return $slug;
    }

    public function product_detail($slug,$id){
        return $slug;
    }


    public function products_list($slug=null, $cat_id=null, $page=0, $key=null){
       

        $categories = $this->frontEndService->getCategories();
        // Route parametrelerini düzelt: slug parametresi kullanılmıyor, 
        // ilk parametre cat_id olarak yorumlanabilir
        // Eğer slug sayısal ise, muhtemelen cat_id'dir
        // Eğer slug "all-products" ise, slug'ı null yap
        if($slug == 'all-products'){
            $slug = null;
        } elseif($slug && is_numeric($slug) && !$cat_id){
            $cat_id = (int)$slug;
            $slug = null;
        }
        
        // cat_id ve page parametrelerini düzelt
        if($cat_id && is_numeric($cat_id)){
            $cat_id = (int)$cat_id;
        } else {
            $cat_id = null;
        }
        
 
        
        // page parametresini integer'a çevir
        $currentPage = max(1, (int)$page);
        if($currentPage == 0) $currentPage = 1;
        
        // key parametresini decode et ve temizle
        if($key){
            // URL decode işlemi (rawurldecode slash ve diğer özel karakterleri doğru handle eder)
            $key = rawurldecode($key);
            // Özel karakterleri temizle
            $key = trim($key);
            // Boş string kontrolü
            if(empty($key)){
                $key = null;
            }
            // Laravel Eloquent LIKE sorgularında zaten escape ediliyor, ekstra escape gerekmez
        } else {
            $key = null;
        }
        
        // Ürün sorgusu başlat
        $productsQuery = Product::with('category', 'user')
            ->whereNotNull('verified');
        
        $category = null;
        $parentTree = null;
        $children = collect([]);
        $title = 'Tüm Ürünler';
        
        if($slug && $slug != 'all-products'){
            $category = Category::where('slug', $slug)
                ->where('type', 'product')
                ->where('show', 1)
                ->first();
                if($category){
                    $cat_id = $category->id;
                }
        }
        // cat_id varsa kategori filtresi uygula
        if($cat_id){
            $category = Category::where('id', $cat_id)
                ->where('type', 'product')
                ->where('show', 1)
                ->first();
            
            if($category){
                // Kategoriye ait tüm alt kategorileri recursive olarak al
                $categoryService = new CategoryServices();
                $categoryIds = $categoryService->getAllChildIds($cat_id, 'product');
                
                // Bu kategorilere ait ürünleri filtrele
                $productsQuery->whereIn('category_id', $categoryIds);
                
                // Parent tree'i al
                $parentTree = $category->parentTree();
                
                // Alt kategorileri yükle (sidebar için) - sadece gösterilen kategoriler
                $children = Category::where('parent_id', $cat_id)
                    ->where('type', 'product')
                    ->where('show', 1)
                    ->orderBy('rank')
                    ->get();
                
                $title = $category->name . ' - Ürünler';
            }
        }
        
        // Keyword arama filtresi
        if($key && trim($key) != ''){
            $productsQuery->where(function($query) use ($key) {
                $query->where('title', 'LIKE', '%' . $key . '%')
                    ->orWhere('description', 'LIKE', '%' . $key . '%')
                    ->orWhere('prologue', 'LIKE', '%' . $key . '%');
            });
            
            if($title == 'Tüm Ürünler'){
                $title = 'Tüm Ürünler';
            } else {
                $title = $category ? $category->name : 'Tüm Ürünler';
            }
        }
        
        // Sıralama parametresini al
        $sort = request('sort', 'newest');
        
        // Sıralama uygula
        switch($sort) {
            case 'oldest':
                $productsQuery->orderBy('updated_at', 'ASC');
                break;
            case 'price_low':
                $productsQuery->orderBy('start_price', 'ASC');
                break;
            case 'price_high':
                $productsQuery->orderBy('start_price', 'DESC');
                break;
            case 'newest':
            default:
                $productsQuery->orderBy('updated_at', 'DESC');
                break;
        }
        
        // Sayfalama uygula (24 ürün per sayfa)
        $perPage = 24;
        
        // Ürünleri sayfalama ile getir
        $products = $productsQuery->paginate($perPage, ['*'], 'page', $currentPage);
        
        // Pagination için base URL'i ayarla
        // Route parametreleriyle çalışması için view'da URL'leri manuel oluşturmamız gerekecek
        
        return view('front.products.index', [
            'products' => $products,
            'category' => $category,
            'parentTree' => $parentTree,
            'children' => $children,
            'title' => $title,
            'categories' => $categories,
            'key' => $key,
            'cat_id' => $cat_id,
            'slug' => $slug
        ]);
    }
    public function blogs($key=null,$page=0){
        $query = Post::where('type_id', 13)
            ->where('lang', session()->get('selectedLang'))
            ->where('show_post', 1)
            ->with('keywords');

        // Request'ten key parametresini al (URL'den veya query string'den)
        $searchKey = request('key', $key);
        
        // Tag filtresi - eğer key bir tag ise
        if($searchKey && trim($searchKey) != ''){
            // Önce keyword tablosunda bu tag'i ara
            $keyword = Keyword::where('name', $searchKey)->orWhere('slug', $searchKey)->first();
            
            if($keyword){
                // Bu tag'e sahip blog'ları getir
                $query->whereHas('keywords', function($q) use ($keyword) {
                    $q->where('keywords.id', $keyword->id);
                });
            } else {
                // Tag bulunamazsa, normal arama yap
                $query->where(function($q) use ($searchKey) {
                    $q->where('title', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('description', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('prologue', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('content', 'LIKE', '%' . $searchKey . '%');
                });
            }
        }

        // Sıralama
        $query->orderBy('created_at', 'DESC');

        // Sayfalama (12 blog per sayfa)
        $perPage = 12;
        $currentPage = request('page', $page > 0 ? $page : 1);
        $blogs = $query->paginate($perPage, ['*'], 'page', $currentPage);

        // Tüm keyword'leri getir (sağ taraftaki tag cloud için)
        $allKeywords = Keyword::whereHas('posts', function($q) {
            $q->where('type_id', 13)
                ->where('lang', session()->get('selectedLang'))
                ->where('show_post', 1);
        })->get();

        return view('front.blogs', compact('blogs', 'searchKey', 'allKeywords'));
    }

    public function blog_detail($slug,$id){
      
        $post = Post::with('keywords')->find($id);
        $keywords = $post->keywords;
        $description = $post->description;
        // Benzer blog'ları getir (rastgele 3 blog)
        $similarBlogs = Post::where('type_id', 13)
            ->where('lang', session()->get('selectedLang'))
            ->where('show_post', 1)
            ->where('id', '!=', $post->id)
            ->inRandomOrder()
            ->limit(3)
            ->get();
        
            
        return view('front.blog_detail',compact('post', 'similarBlogs'
        ,'keywords','description'));
    }
    public function faqs(){
        return view('front.sss');
    }
    public function faqin($q=''){
 
        $faqs = FAQ::where('id','>',0);
        if($q!=''){
            $faqs = $faqs->where('question','LIKE',"%{$q}%");
        }
       $faqs = $faqs->orderBy('rank')->get();
         
        return view('front.partials.faqin',['faqs'=>$faqs]);
    }

    public function fetch_page($page_id){

        $page = Page::with('images')->find($page_id);
        return response()->json(['title'=>$page['title'],
        'body'=>$page['content']
        ,'icon'=>$page['icon'],
        'slug'=>$page['slug'],
        'images'=>$page->images()->get()]);
    }

 

    public function help(){
        return view('front.help');
    }

    public function services($key=null, $page=0){
        $query = Post::where('type_id', 56)
            ->where('lang', session()->get('selectedLang'))
            ->where('show_post', 1);

        // Request'ten key parametresini al (URL'den veya query string'den)
        $searchKey = request('key', $key);
        
        // Tag filtresi - eğer key bir tag ise
        if($searchKey && trim($searchKey) != ''){
            // Önce keyword tablosunda bu tag'i ara
            $keyword = Keyword::where('name', $searchKey)->orWhere('slug', $searchKey)->first();
            
            if($keyword){
                // Bu tag'e sahip service'leri getir
                $query->whereHas('keywords', function($q) use ($keyword) {
                    $q->where('keywords.id', $keyword->id);
                });
            } else {
                // Tag bulunamazsa, normal arama yap
                $query->where(function($q) use ($searchKey) {
                    $q->where('title', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('description', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('prologue', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('content', 'LIKE', '%' . $searchKey . '%');
                });
            }
        }

        // Sıralama
        $query->orderBy('count', 'ASC');

        // Sayfalama (12 service per sayfa)
        $perPage = 12;
        $currentPage = request('page', $page > 0 ? $page : 1);
        $services = $query->paginate($perPage, ['*'], 'page', $currentPage);

        return view('front.services', compact('services', 'searchKey'));
    }

    public function templates($key=null, $page=0){
        $query = Post::where('type_id', 61)
            ->where('lang', session()->get('selectedLang'))
            ->where('show_post', 1)
            ->with('keywords');

        // Request'ten key parametresini al (URL'den veya query string'den)
        $searchKey = request('key', $key);
        
        // Tag filtresi - eğer key bir tag ise
        if($searchKey && trim($searchKey) != ''){
            // Önce keyword tablosunda bu tag'i ara
            $keyword = Keyword::where('name', $searchKey)->orWhere('slug', $searchKey)->first();
            
            if($keyword){
                // Bu tag'e sahip template'leri getir
                $query->whereHas('keywords', function($q) use ($keyword) {
                    $q->where('keywords.id', $keyword->id);
                });
            } else {
                // Tag bulunamazsa, normal arama yap
                $query->where(function($q) use ($searchKey) {
                    $q->where('title', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('description', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('prologue', 'LIKE', '%' . $searchKey . '%')
                        ->orWhere('content', 'LIKE', '%' . $searchKey . '%');
                });
            }
        }

        // Sıralama
        $query->orderBy('count', 'ASC');

        // Sayfalama (12 template per sayfa)
        $perPage = 12;
        $currentPage = request('page', $page > 0 ? $page : 1);
        $templates = $query->paginate($perPage, ['*'], 'page', $currentPage);

        // Tüm keyword'leri getir (sağ taraftaki tag cloud için)
        $allKeywords = Keyword::whereHas('posts', function($q) {
            $q->where('type_id', 61)
                ->where('lang', session()->get('selectedLang'))
                ->where('show_post', 1);
        })->get();

        return view('front.templates', compact('templates', 'searchKey', 'allKeywords'));
    }

    public function checkDemo(){
        return view('front.check_demo');
    }

    public function changeLang($lang){
        // Lang değerini kontrol et ve session'a kaydet
        if(in_array(strtoupper($lang), ['TR', 'EN'])){
            session()->put('selectedLang', strtoupper($lang));
        }
        
        // Önceki sayfaya geri dön veya ana sayfaya yönlendir
        return redirect()->back();
    }
 

    private function createToken(User $user){
        $token = $user->createToken('API Token of'.$user->name)->plainTextToken;
        Session::put('token',$token);
        return $token;
    }
 

}
