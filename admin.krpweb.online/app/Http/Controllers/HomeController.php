<?php

namespace App\Http\Controllers;
use Auth;
use App\Models\User;
use Illuminate\Http\Request;
use App\Models\Page;
//use App\Http\Requests\LoginUserRequest;
use Illuminate\Support\Facades\Session;
// use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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
use App\Mail\TestMail;
use App\Models\Media;
use App\Models\Patient;
use App\Models\Type;
use App\Models\Newsletter;
use App\Mail\KRPMail;

use Exception;

class HomeController extends Controller
{

    use HttpResponses;

    private $faker ;
    private $frontEndService;
    public function __construct() {
        $this->faker = Faker::create();
        $this->frontEndService = new FrontEndServices();
    }

    private function validateemail($email){
        if(!filter_var($email, FILTER_VALIDATE_EMAIL)){

            return false;
        }
        return true;
    }

 
public function sendEmail(){
 
//     $mail_array = ['christina.karadai99@gmail.com','medineurer79@gmail.com','emelciritci@icloud.com','ilaydayazkan@gmail.com','sema.bozyol@icloud.com','fraffry96@hotmail.it','cigdem.tor@hotmail.com','selin.akdeniz90@hotmail.com','melekidriz@gmail.com','esmm184@gmail.com','demir.e@live.nl','seqerim58@hotmail.com','olga.pikina@gmail.com','esra9@freenet.de','akpinardoene@gmail.com','aysel_ocakoglu@outlook.com','benimsin64@googlemail.com','ezlem@hotmail.de','yelizmuneaksoy@gmail.com','bhasan0987@gmail.com','zc.15041980@gmail.com','sd01781685455@gmail.com','yagmur-damlasi34@hotmail.com','tuba_kir_@hotmail.com','sevgi38karakimse@hotmail.com','ferda_yildirim@yahoo.com','elif-kanat@outlook.com','fatma.uen@gmail.com','sefamelekberat11100@gmail.com','turkan.asya@hotmail.com','metin_58_77@homail.fr','arzuoe11@gmail.com','oetzi62@web.de','fabbuyfab@gmail.com','zahedaslam@yahoo.com','sanja.fures65@gmail.com','ana.dzepinaana@gmail.com','visnjasabo6@gmail.com','jaukdamir087@gmail.com','dejan1stanisic@gmail.com','aneldrinic8@gmail.com','alanvidovic1974@gmail.com','predragkosjer@gmail.com','liki80@live.at','ardi_berisha_3@hotmail.com','omerbislimi202@gmail.com','kijev15@gmail.com','zdravkolovric23@gmail.com','marjan.jerkovic13@gmail.com','sokolovac@net.hr',
// ];
$mail_array = ['ulash6@yahoo.com'];
 
    foreach($mail_array as $mail){
 
 
 try {
   dd( Mail::to($mail)->send(new KRPMail()));

    // başarılıysa
    // $ch = Newsletter::where('email','=',$mail)->first();
    // if($ch){
    //     $ch->sent_at = now();
    //     $ch->save();
    // }

} catch (Exception $e) {

    // hata mesajı
    dd($e->getMessage());

    // detaylı debug istersen:
    // dd([
    //     'message' => $e->getMessage(),
    //     'file' => $e->getFile(),
    //     'line' => $e->getLine(),
    // ]);
}
 
        
        }

    return view('email.krp-flyer',['flyerLink'=>'https://krpweb.online/','imageUrl'=>asset('images/krp-flyer-00.png')]);
}
 
    public function patients(){
//where('email','=','nastiya.nurmetova@hotmail.com')->
    $emails = Newsletter::where('sent_at','=',null)->offset(0)
        ->limit(50)
        ->get();
$array = [];
        foreach($emails as $email){
             echo "'".$email->email."',";
        }

       // return $array;
        // $patients = Patient::where('email','!=','')
        // ->offset(0)
        // ->limit(5000)
        // ->get();

        // $i=0;
        // foreach($patients as $patient){
            
        //     $email = strtolower(trim($patient->email));
        //     $ch= Newsletter::where('email','=',$email)->count();
        //     if($this->validateemail($email) && $ch == 0){   
        //         $i++;   
        //             $nl = new Newsletter();
        //             $nl->customer_id = 6;
        //             $nl->website_id = 6;
        //             $nl->email = $email;
        //             $nl->name = $patient->name;
        //             $nl->save();
        //     }
        // }
        // return $i;
    }

    /**
     * Test mail gönderir. TestMail mailable ve email/test_mail.blade.php kullanılır.
     * Deneme maillerinin gideceği adresleri aşağıdaki diziye ekleyin.
     */
    public function testEmail()
    {
        $emails = [
            'ulaskorpe@gmail.com',
            // 'ulaskorpe@yandex.com',
            // 'ulaskorpe@hotmail.com',
        ];

    
        foreach ($emails as $email) {
            try {
                Mail::to($email)->send(new TestMail());
            } catch (\Throwable $e) {
              //  return redirect()->back()->with('error', __('Deneme maili gönderilirken hata: ') . $e->getMessage());
              return $e->getMessage();
            }
        }

        //return redirect()->back()->with('success', count($emails) . ' adrese deneme maili gönderildi.');
    }


    


    public function pushNotify(Request $request)
    {

        $firestore = app('firebase.firestore')->database();

        $firestore->collection('notifications')->add([
            'user_id' => auth()->user()->id,
            'customer_id' => auth()->user()->customer_id,
            'notification_text'=>'HELLOOOO'
        ]);

       

        $payload = [
            'title'   => $request->input('title', 'Bildirim'),
            'message' => $request->input('message', 'Push-notify route tetiklendi.'),
            'type'    => $request->input('type', 'info'),
            'created_at' => now()->format('d.m.Y H:i'),
        ];
        if ($request->wantsJson() || $request->ajax() || $request->hasHeader('X-Requested-With')) {
            return response()->json($payload);
        }
     //   return redirect()->route('dashboard')->with('push_notify', $payload);
    }


    private function getImages($limit=3, $customerId, $websiteId){
        $images = Media::where('customer_id','=', $customerId)->where('website_id','=', $websiteId)
        ->where('post_id', '!=', 0)
        ->whereNotNull('post_id')
        ->inRandomOrder()
        ->limit($limit)
        ->get();
        return $images;
    }

    /**
     * type.fields CSV parçası; DB'de 'title' şeklinde tırnaklı gelebilir — karşılaştırma ve array key için sade alan adı
     */
    private function normalizeFieldName(string $field): string
    {
        $field = trim($field);

        return trim($field, "'\"");
    }

        private function attachRandomImages(Post $post, $limit=3): void
        {
         $images = $this->getImages($limit, $post->customer_id, $post->website_id);
         $i=1;
          foreach($images as $image){
               Media::create([
                'customer_id' => $post->customer_id,
                'website_id' => $post->website_id,
                'post_id' => $post->id,
                'path' => $image->path,
                'name' => $image->name,
                'mime_type' => $image->mime_type,
                'size' => $image->size,
                'user_id' => $image->user_id,
                'count' => $i ,
               ]);
               $i++;
            }
        }

    public function generateContent($type_id , $limit =10){

        $clientIp =  $_SERVER['REMOTE_ADDR'] ;// $request->ip(); // Kullanıcının IP adresi
     
        if (in_array($clientIp, ['178.233.216.243','127.0.0.1'])) { 
        
                $langs = ['TR','EN'];
                $faker_tr = Faker::create('tr_TR');
                $faker_en = Faker::create('en_US');
                $limit = 6;
               $given_types = [$type_id];

                
               $types = Type::whereIn('id', $given_types)->get();

               foreach ($types as $type) { 
        
                $fields = array_map(
                    fn ($f) => $this->normalizeFieldName((string) $f),
                    explode(',', (string) $type->fields)
                );
                $fields = array_values(array_filter($fields, fn ($f) => $f !== ''));

                foreach($langs as $lang){
                    logger()->info('Creating posts for type '.$type->name.' and language '.$lang.' with limit '.$limit);
        
                    $faker = $lang == 'TR' ? $faker_tr : $faker_en;
                    $ch = Post::where('type_id','=',$type->id)->where('lang','=',$lang)->count();
                    for($i = 0; $i <$limit; $i++){
                    $array = [
                        'type_id' => $type->id,
                        'customer_id' => $type->customer_id,
                        'website_id' => $type->website_id,
                        'lang' => $lang,
                    ];
        
                 
                    foreach($fields as $field){
                   //     $this->info('Field: '.$field);
                       
                        if($field === 'image'){
                            $img = $this->getImages(1, $type->customer_id, $type->website_id)->first();
                            $array['image'] = $img ? (string) $img->id : null;
                        }elseif($field === 'youtube_video'){
                            $array['youtube_video'] = 'Z6IWXixhxQQ';
                        }elseif($field === 'link'){
                            $array['link'] = $faker->url();
                        }elseif($field === 'keywords'){
                            $array['keywords'] = implode(', ', $faker->words(rand(3, 6)));
        
                        }elseif($field === 'prologue' || $field =='description'){
                            $array['prologue'] = $faker->paragraph(rand(6,10 ));
                        }elseif($field === 'content' || $field === 'content_2'){
                            $p = null;
                            for($j = 0; $j < rand(6,10); $j++){
                                $p .= "<p>" . $faker->paragraph(rand(6,10 )) . "</p>";
                            }
                            $array[$field] = $p;
           
                        }elseif($field === 'title' || $field === 'second_title' || $field === 'third_title'){
                            $array['title'] =  implode(' ', $faker->words(rand(8,15)));
                        
                        }elseif($field === 'show_home'){
                            $array['show_home'] = rand(0,1);
                        }elseif($field === 'count'){
                            $array['count'] = $ch+$i+1;
                      
                        }
                    }
               
                    $post = Post::create($array);
                    if($type->has_images && !env('DEMO_MODE') && !empty($post->id)){
                        $this->attachRandomImages($post, rand(2,5));
                    }
                }
                }
            }
                
            }else{
                abort(403);
            }
    }

    public function reorderContent($type_id){
        $lang_array  =['TR','EN'];
        foreach($lang_array as $lang){
        $posts = Post::where('type_id','=',$type_id)
        ->where('lang','=',$lang)
        ->get();
        $i = 1;
        foreach($posts as $post){
            $post->count =$i;
            $post->save();
            $i++;
        }
    }
       //= return redirect()->back()->with('success', 'İçerikler sıralandı.');
    }
    public function sysLog($key=null){
        $clientIp =  $_SERVER['REMOTE_ADDR'] ;// $request->ip(); // Kullanıcının IP adresi
    //   appSysLog('incomingMessage', $clientIp ,json_encode(  $clientIp, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        if (in_array($clientIp, ['192.168.56.1', '213.74.71.139','94.120.123.72','127.0.0.1'])) {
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
