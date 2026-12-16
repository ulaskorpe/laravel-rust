<?php

namespace App\Http\Controllers;
use Illuminate\Support\Str;
use App\Models\Post;
use App\Models\Type;
use Illuminate\Http\Request;
use App\Enums\Languages;
use App\Http\Controllers\Helpers\GeneralHelper;
use App\Http\Services\ContentServices;
use App\Traits\HttpResponses;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Exception;
use Faker\Factory as Faker;
use App\Models\Keyword;
use App\Models\Media;
use App\Models\Role;
use App\Http\Controllers\MediaController;
class ContentController extends Controller
{

    private $lang_array ;
    private $video_image_array ;

    private $submit_form = false;
    use HttpResponses;
    private $service ;

    public function __construct(ContentServices $service)
    {

           $this->lang_array = ['TR','EN'];
            $this->video_image_array = ['image','second_image','third_image','forth_image','fifth_image','youtube_video'];
            $this->service =  $service;
    }


    public function changeLang ($type_id,$lang){
        $post = Post::where('type_id','=',$type_id)->where('lang','=',$lang)->first();
        return redirect()->route('content-update',$post['id']);
    }

    public function list($type=null,$lang=null){
         
        $selectedCustomerId = session()->get('customer_id');
        $selectedWebsiteId = session()->get('website_id');
        $types = [];
        $selectedTypeId = null;

        // Eğer $type bir dil koduysa (lang_array içindeyse), bunu $lang olarak kullan
        if($type && in_array(strtoupper($type), $this->lang_array)){
            $lang = strtoupper($type);
            $type = null;
        }
 
        // Type boş ise 0 gönder (view'da kontrol için)
        if(!$type){
            $type = '0';
        }

        if($selectedCustomerId && $selectedWebsiteId){
            $types = Type::where('customer_id', $selectedCustomerId)
                ->where('website_id', $selectedWebsiteId)
                ->where('active', true)
                ->orderBy('name')
                ->get();
        }
        
        $fields = [];

        // Liste için type modeli (slug veya id); müşteri/site ile sınırlı
        $typeModel = null;
        if ($type && $type !== '0') {
            if (is_numeric($type)) {
                $typeModel = Type::query()
                    ->where('id', (int) $type)
                    ->when($selectedCustomerId, fn ($q) => $q->where('customer_id', $selectedCustomerId))
                    ->when($selectedWebsiteId, fn ($q) => $q->where('website_id', $selectedWebsiteId))
                    ->first();
            } else {
                $typeModel = Type::where('slug', $type)
                    ->where('customer_id', '=', $selectedCustomerId)
                    ->where('website_id', '=', $selectedWebsiteId)
                    ->first();
            }
            if ($typeModel) {
                $selectedTypeId = $typeModel->id;
            }
        }

        // Tek kayıtlı tip (single=1): seçilen dilde post yoksa boş kayıt oluştur
        $this->ensureSingleTypeDefaultPostForList($typeModel, $lang, $selectedCustomerId, $selectedWebsiteId);

        $hasParentType = $typeModel && $this->getParentTypeForChildType($typeModel);

        $with = ['type'];
        if ($hasParentType) {
            $with[] = 'parentPost';
        }

        // Posts'ları getir - customer ve website seçili değilse tüm posts'ları getir
        $posts = Post::with($with)->where('customer_id','=',$selectedCustomerId);

        if($type && $type !== '0' && $typeModel){
            $posts = $posts->where('type_id','=',$typeModel->id);
        }

        // Customer ve website filtresi - sadece seçiliyse uygula
    
        if($selectedWebsiteId){
            $posts = $posts->where('website_id','=',$selectedWebsiteId);
        }

        // Dil filtresi - sadece geçerli bir dil seçilmişse filtrele
        if($lang && in_array(strtoupper($lang), $this->lang_array)){
            $posts = $posts->where('lang','=',strtoupper($lang));
        }

        $parentPostFilterId = (int) request()->query('parent_post', 0);
        $parentPostFilter = null;
        if ($parentPostFilterId > 0 && $hasParentType && $typeModel && $selectedCustomerId && $selectedWebsiteId) {
            $parentTypeRow = $this->getParentTypeForChildType($typeModel);
            if ($parentTypeRow) {
                $parentPostOk = Post::query()
                    ->where('id', $parentPostFilterId)
                    ->where('type_id', $parentTypeRow->id)
                    ->where('customer_id', $selectedCustomerId)
                    ->where('website_id', $selectedWebsiteId)
                    ->exists();
                if ($parentPostOk) {
                    $posts = $posts->where('category_id', $parentPostFilterId);
                    $parentPostFilter = Post::query()
                        ->where('id', $parentPostFilterId)
                        ->where('type_id', $parentTypeRow->id)
                        ->where('customer_id', $selectedCustomerId)
                        ->where('website_id', $selectedWebsiteId)
                        ->first(['id', 'title']);
                } else {
                    $parentPostFilterId = 0;
                }
            } else {
                $parentPostFilterId = 0;
            }
        } else {
            $parentPostFilterId = 0;
        }

      // $posts = $posts->where('show_home','=',1);

        $posts = $posts->orderBy('count', 'asc')->orderBy('created_at', 'desc')->get();


       // dd(count($posts));

        // Lang default değeri
        if(!$lang){
            $lang = 'all';
        }
        if(!empty(session()->get('customer_id')) && !empty(session()->get('website_id'))){
            $types = Type::where('customer_id', session()->get('customer_id'))
            ->where('website_id', session()->get('website_id'))

            ->orderBy('name')
            ->get();
        }else{
            $types = [];
        }

        $currentTypeSlug = null;
        if ($type && $type !== '0') {
            $currentTypeSlug = is_numeric($type) ? ($typeModel ? $typeModel->slug : null) : $type;
        }

        // single type ise yeni içerik butonu gösterilmesin
        $single = $typeModel ? (bool) $typeModel->single : false;

         return view('admin_panel.content.content_list',[
            'langs'=>$this->lang_array,
            'posts'=>$posts,
            'single'=>$single,
            'type'=>$typeModel,
            'fields'=>$fields,
            'lang'=>$lang,
            'types' => $types,
            'selectedTypeId' => $selectedTypeId,
            'selectedLink' => 'content',
            'currentTypeSlug' => $currentTypeSlug,
            'hasParentType' => (bool) $hasParentType,
            'parentPostFilterId' => $parentPostFilterId,
            'parentPostFilter' => $parentPostFilter,
            ]);
    }

    /**
     * single=1 tip: verilen dilde hiç post yoksa title=type.name ile boş kayıt oluştur (liste öncesi)
     */
    private function ensureSingleTypeDefaultPostForList(?Type $typeModel, ?string $lang, $customerId, $websiteId): void
    {
        if (!$typeModel || !$typeModel->single || !$customerId || !$websiteId) {
            return;
        }
        if (!$lang || !in_array(strtoupper($lang), $this->lang_array, true)) {
            return;
        }
        if (env('DEMO_MODE')) {
            return;
        }

        $langUpper = strtoupper($lang);

        $exists = Post::where('type_id', $typeModel->id)
            ->where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->where('lang', $langUpper)
            ->exists();

        if ($exists) {
            return;
        }

        Post::create([
            'type_id' => $typeModel->id,
            'customer_id' => $customerId,
            'website_id' => $websiteId,
            'lang' => $langUpper,
            'title' => $typeModel->name,
            'show_post' => 1,
            'show_home' => 0,
            // single=1: tek post, sıra alanı 0 (listedeki "Sıra" gösterimi ayrı)
            'count' => 0,
        ]);
    }

    private function getFields($type){
        $array = explode(',',str_replace('\'','', $type['fields']));
        $arr = [];
        foreach($array as $a ){
            $arr[]=GeneralHelper::fixName($a);
        }
        return $arr  ;
    }

    /**
     * Üst tip: başka bir type satırında children = bu tipin id veya slug (alt tip / üst tip ilişkisi)
     */
    private function getParentTypeForChildType(Type $childType): ?Type
    {
        if (!$childType->customer_id || !$childType->website_id) {
            return null;
        }
        $base = Type::query()
            ->where('customer_id', $childType->customer_id)
            ->where('website_id', $childType->website_id);

        $byChildId = (clone $base)->where('children', (string) $childType->id)->first();
        if ($byChildId) {
            return $byChildId;
        }

        return (clone $base)->where('children', $childType->slug)->first();
    }

    /**
     * Üst tipe ait postlar (aynı müşteri / site / dil)
     */
    private function getParentPostsForChildType(Type $childType, string $lang, ?int $customerId, ?int $websiteId): \Illuminate\Support\Collection
    {
        $parentType = $this->getParentTypeForChildType($childType);
        if (!$parentType || !$customerId || !$websiteId) {
            return collect();
        }

        return Post::query()
            ->where('type_id', $parentType->id)
            ->where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->where('lang', strtoupper($lang))
            ->orderBy('count')
            ->orderBy('created_at', 'desc')
            ->get(['id', 'title']);
    }

public function countSelect($cat_id,Type $type,$post_id = 0){

    $count = Post::where('type_id','=',$type['id'])
    ->where('lang','=',session()->get('selectedLang'))->count();

    if($post_id>0){
        $post =Post::find($post_id);
        $count = $count+1;
    }else{
        $post =null;
        $count = $count+1;
    }

    return view('admin_panel.partials.content_form.count',compact('type','post','count','cat_id'));
}
    public function create(Request $request){
        $selectedCustomerId = session()->get('customer_id');
        $selectedWebsiteId = session()->get('website_id');
 
        $customers = \App\Models\Customer::all();
        $websites = [];
        $types = [];

        if($selectedCustomerId){
            $websites = \App\Models\WebSite::where('customer_id', $selectedCustomerId)->get();
        }


        if(!empty(session()->get('customer_id')) && !empty(session()->get('website_id'))){
            $types = Type::where('customer_id', session()->get('customer_id'))
                ->where('website_id', session()->get('website_id'))
                ->where('active', true)
                ->where('single', 0)
                ->orderBy('name')
                ->get();
        }else{
            if($selectedCustomerId && $selectedWebsiteId){
                $types = Type::where('customer_id', $selectedCustomerId)
                    ->where('website_id', $selectedWebsiteId)
                    ->where('active', true)
                    ->where('single', 0)
                    ->orderBy('name')
                    ->get();
            }else{
                $types = [];
            }
        }

        // Liste sayfasından gelen type_id (query string) - create formda tip seçili gelsin
        $selectedTypeId = $request->query('type_id') ? (int) $request->query('type_id') : null;

        // type_id ile gelindiyse: tipin customer_id'si session customer_id ile eşit olmalı (sudo hariç)
        $typeModel = null;
        if ($selectedTypeId) {
            $typeModel = Type::find($selectedTypeId);
           
            if ($typeModel) {
                $sessionCustomerId = session()->get('customer_id');
                $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
                $isSudo = $adminUser && $adminUser->role_id == 1;
                if (!$isSudo && (int) $typeModel->customer_id !== (int) $sessionCustomerId) {
                    abort(403, 'Bu içerik tipi için yetkiniz yok.');
                }
            }
        }
        

        // Menüde ilgili içerik tipinin seçili görünmesi için (content-create?type_id=X)
        $currentTypeId = $selectedTypeId;
        $currentTypeSlug = $typeModel ? $typeModel->slug : null;

        return view('admin_panel.content.content_form',[
            'customers' => $customers,
            'websites' => $websites,
            'types' => $types,
            'selectedCustomerId' => $selectedCustomerId,
            'selectedWebsiteId' => $selectedWebsiteId,
            'langs' => $this->lang_array,
            'type' => null,
            'fields' => [],
            'post' => null,
            'exe' => 'Ekle',
            'route' => 'content-create-update-post',
            'submit' => $this->submit_form,
            'parent' => null,
            'lang' => 'TR',
            'selectedLink' => 'content',
            'selectedTypeId' => $selectedTypeId,
            'currentTypeId' => $currentTypeId,
            'currentTypeSlug' => $currentTypeSlug,
        ]);
    }

    public function createWithType($type,$lang='tr'){

        $type = Type::where('slug','=',$type)->first();
        if($type->single){
            die();
        }



        $fields = $this->getFields($type);

        $cats = [];
        if(in_array('faq_id',$fields)){

            $cats = Post::select('id','title')->where('type_id','=',51)
            ->where('lang','=', session()->get('selectedLang'))
            ->where('show_post','=',1)
            ->orderBy('count', 'ASC')->get();

        }
        $products  =[];
        if(in_array( 'product_id',$fields)){

            $products = Post::select('id','title')->where('type_id','=',6)
            ->where('lang','=', session()->get('selectedLang'))
            ->where('show_post','=',1)
            ->orderBy('count', 'ASC')->get();

        }
        $product_cats = [];

        if($type['id']==6){ /// products
                $product_cats =
                Post::select('id','title')->where('type_id','=',5)
                ->where('lang','=', session()->get('selectedLang'))
                ->where('show_post','=',1)
                ->orderBy('count', 'ASC')->get();
         }

        $tags = [];
        if(in_array('tags',$fields)){

            $tags = Post::select('id','title')->where('type_id','=',41)
            ->where('lang','=', session()->get('selectedLang'))
            ->where('show_post','=',1)
            ->orderBy('title', 'ASC')->get();

        }

        $count = Post::where('type_id','=',$type['id'])
        ->where('lang','=',$lang)->count();

        $parent_cat = Type::where('children','=',$type['slug'])->first();

        if(!empty($parent_cat)){

            $parent_cats = Post::where('type_id','=',$parent_cat['id'])
            ->where('lang','=',session()->get('selectedLang'))->orderBy('count')->get();
        }else{

            $parent_cats  = [];
             $parent_cat = false;
        }




        $keywords = [];
        if($type->has_keywords){
            $keywords = Keyword::orderBy('name')->get();
        }

        return view('admin_panel.content_form',[ 'type'=>$type,'products'=>$products
        ,'fields'=>$fields ,'txt'=>$type['fields'],'langs'=>$this->lang_array,
        'parent_cat'=>$parent_cat,'parents_cats'=>$parent_cats,
        'lang'=>$lang,'count'=>$count,'product_cats'=>$product_cats,
        'post'=>null,'exe'=>"Ekle",'route'=>'content-create-update-post'
        ,'submit'=>$this->submit_form,
        'cats'=>$cats,'tags'=>$tags,
        'selected_tags'=>[],
        'video_image_array'=>$this->priority_array($fields),
        'selectedLink'=>$type->slug,
        'keywords'=>$keywords
        ]);
    }

    public function getWebsites($customerId){
        $websites = \App\Models\WebSite::where('customer_id', $customerId)->get();
        return view('admin_panel.content.partials.websites', [
            'websites' => $websites,
            'selectedWebsiteId' => null,
            'isUpdate' => false,
            'onchangeFunction' => 'loadTypesForCreate()'
        ]);
    }

    public function getTypes($customerId, $websiteId){
        $types = Type::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->where('active', true)
            ->where('single', 0)
            ->orderBy('name')
            ->get();

        $html = '<div class="row form-group">
            <div class="col col-md-3">
                <label for="type_id" class="form-control-label"><b>'.__('content.type').' <span class="text-danger">*</span></b></label>
            </div>
            <div class="col-12 col-md-9">
                <select name="type_id" id="type_id" class="form-control" onchange="loadInnerForm(this.value)">
                    <option value="">'.__('content.select').'</option>';

        foreach($types as $type){
            $html .= '<option value="'.$type->id.'">'.$type->name.'</option>';
        }

        $html .= '</select>
            </div>
        </div>';

        return $html;
    }

    public function loadInnerForm($type_id, $post_id = null,$lang='TR'){
        $type = Type::find($type_id);
        if(!$type){
            return response()->json(['error' => 'Type not found'], 404);
        }

        $fields = $this->getFields($type);
        $selectedFields = ['title','second_title','content','prologue'];
        // $filteredFields = array_intersect($fields, $selectedFields);
        // return $fields;
        $post = null;
        $count = 0;

        // Count hesaplaması - eğer fields içinde count varsa
        if(in_array('count', $fields)){
            if($post_id){
                // Güncelleme modu - mevcut post'u al
                $post = Post::where('id','=',$post_id)
                ->where('customer_id','=',session()->get('customer_id'))
                ->first();
                if($post){
                    // Aynı type_id, customer_id ve website_id'ye sahip postların sayısı
                    $count = Post::where('type_id', $type->id)
                        ->where('customer_id', $post->customer_id)
                        ->where('website_id', $post->website_id)
                        ->where('lang', $lang)
                        ->count();
                }else{
                    abort(404, 'Post bulunamadı');
                }
            } else {
                // Ekleme modu - session'dan customer_id ve website_id al
                $customerId = session()->get('customer_id');
                $websiteId = session()->get('website_id');

                if($customerId && $websiteId){
                    // Aynı type_id, customer_id ve website_id'ye sahip postların sayısı + 1
                    $count = Post::where('type_id', $type->id)
                        ->where('customer_id', $customerId)
                        ->where('website_id', $websiteId)
                        ->where('lang', $lang)
                        ->count();
                }
            }
        }

  

        $parentType = $this->getParentTypeForChildType($type);
        $parentPosts = $parentType
            ? $this->getParentPostsForChildType($type, $lang, session()->get('customer_id'), session()->get('website_id'))
            : collect();

        return view('admin_panel.content.inner_form', [
            'type' => $type,
            'fields' => $fields,
            'post' => $post,
            'count' => $count,
            'submit' => $this->submit_form,
            'route' => 'content-create-update-post',
            'parentType' => $parentType,
            'parentPosts' => $parentPosts,
        ]);
    }

    /**
     * Lang değiştiğinde count değerini hesapla
     */
    public function getCountForLang(Request $request)
    {
        $typeId = $request->input('type_id');
        $customerId = $request->input('customer_id');
        $websiteId = $request->input('website_id');
        $lang = $request->input('lang');

        if (!$typeId || !$customerId || !$websiteId || !$lang) {
            return response()->json(['error' => 'Missing parameters'], 400);
        }

        $type = Type::find($typeId);
        if (!$type) {
            return response()->json(['error' => 'Type not found'], 404);
        }

        $fields = $this->getFields($type);

        // Eğer fields içinde count varsa hesapla
        if (in_array('count', $fields)) {
            $count = Post::where('type_id', $typeId)
                ->where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->where('lang', $lang)
                ->count();

            return response()->json([
                'count' => $count,
                'has_count' => true
            ]);
        }

        return response()->json([
            'count' => 0,
            'has_count' => false
        ]);
    }

    public function createUpdatePost(Request $request){

       try{

        // Customer her zaman login olan kullanıcının customer_id'si (session); formdan gelen değer kullanılmaz
        $sessionCustomerId = session()->get('customer_id');
        if (!$sessionCustomerId) {
            return redirect()->back()->with('error', __('content.select_customer'))->withInput();
        }

        $type= Type::find($request['type_id']);

        $fields = $this->getFields($type);

        foreach ($fields as $field) {

                    if ($field === 'youtube_video') {

                        if ($request['youtube_video']) {
                            $array['youtube_video'] = $this->youtube_post($request['youtube_video']);
                        }
                    } elseif ($field === 'faq_id') {
                        $array['faq_id'] = ($request['faq_id'] == 'NoCat') ? 0 : $request['faq_id'];

                    } elseif ($field === 'count') {
                        $array[$field] = (! empty($request['count'])) ? $request['count'] : 0;

                    } elseif ($field === 'view_untill') {
                        $v = $request->input($field);
                        $array[$field] = ($v !== null && $v !== '') ? str_replace('T', ' ', $v) : null;

                    } elseif ($field === 'video') {
                        // Metin alanı (dosya yükleme yok)
                        $v = $request->input('video');
                        $array['video'] = ($v !== null && $v !== '') ? trim((string) $v) : null;
                    } elseif (in_array($field, ['image', 'second_image', 'third_image', 'forth_image', 'fifth_image'], true)) {
                        // Dosya inputları $request[$field] temp path döner; IMAGE_SERVER sonrası create_image ile post güncellenir
                        continue;
                    } else {
                        $array[$field] = $request[$field];
                    }

        }



        if($type->single ==1){
            $array['show_post']  =  1;
        }else{
            $array['show_post'] =  (!empty($request['show_post']))?1:0;
            $array['show_home']=  (!empty($request['show_post']))? ( (!empty($request['show_home']))?1:0) :0;
        }

        $array['website_id'] = $request['website_id'];
        $array['type_id'] = $request['type_id'];

        // Alt tip: üst tipe ait post — posts.category_id = seçilen üst post id
        $parentTypeForChild = $this->getParentTypeForChildType($type);
        if ($parentTypeForChild) {
            $langForParent = strtoupper((string) ($request->input('lang') ?? ''));
            if ($langForParent === '' && $request->filled('id')) {
                $langForParent = strtoupper((string) (optional(Post::find($request->input('id')))->lang ?? 'TR'));
            }
            if ($langForParent === '') {
                $langForParent = 'TR';
            }
            $parentPostsCount = $this->getParentPostsForChildType(
                $type,
                $langForParent,
                $sessionCustomerId,
                (int) $request['website_id']
            )->count();

            $cid = $request->input('category_id');
            if ($parentPostsCount > 0 && ($cid === null || $cid === '')) {
                return $this->error([''], __('content.parent_post_required'), 422);
            }
            if ($cid !== null && $cid !== '') {
                $parentPost = Post::where('id', (int) $cid)
                    ->where('type_id', $parentTypeForChild->id)
                    ->where('customer_id', $sessionCustomerId)
                    ->where('website_id', (int) $request['website_id'])
                    ->first();
                if (!$parentPost) {
                    return $this->error([''], __('content.invalid_parent_post'), 422);
                }
                $array['category_id'] = (int) $cid;
            } else {
                $array['category_id'] = null;
            }
        }

        // DEMO_MODE: gerçek create/update yapma, sadece success dön
        if (env('DEMO_MODE')) {
            $exe = empty($request['id']) ? __('content.created') : __('content.updated');
            $post = (object)['id' => (int)($request['id'] ?? 0)];
        } else {

        if(empty($request['id'])){
        // Yeni içerik: customer_id her zaman session
        $array['customer_id'] = $sessionCustomerId;
        $post =  Post::create($array);
        $exe = __('content.created');


        if($request['count'] && $type->single ==0){
            // Aynı type_id, customer_id, website_id ve lang'a sahip, count >= seçilen sıra olan kayıtların count'unu 1 artır
            $lang = $request['lang'] ?? null;
            if ($lang) {
                Post::where('type_id', $type->id)
                    ->where('id', '!=', $post->id)
                    ->where('count', '>=', $request['count'])
                    ->where('lang', $lang)
                    ->where('customer_id', $sessionCustomerId)
                    ->where('website_id', $request['website_id'])
                    ->increment('count', 1);
            }
         }

        } else {/// update
                $exe = __('content.updated');
                $post = Post::find($request['id']);

                // Güncellemede sadece kendi customer içeriği düzenlenebilir (sudo hariç)
                $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
                $isSudo = $adminUser && $adminUser->role_id == 1;
                if (!$isSudo && $post->customer_id != $sessionCustomerId) {
                    abort(403, 'Bu içeriği güncelleme yetkiniz yok.');
                }
                $array['customer_id'] = $post->customer_id;

                if($request['count'] && $type->single ==0){
                    $oldCount = $post->count;
                    if($oldCount != $request['count']){


                        // Sıra güncelleme mantığı
                        if ($oldCount < $request['count']) {
                            // Aşağı taşıma (örn: 2 -> 5)
                            // Eski sıradan yeni sıraya kadar olan kayıtların count'unu 1 azalt
                            Post::where('type_id','=',$type->id)
                                ->where('id','!=',$post->id)
                                ->where('customer_id','=',$post->customer_id)
                                ->where('website_id','=',$request['website_id'])
                                ->where('lang','=',$request['lang'])
                                ->where('count', '>', $oldCount)
                                ->where('count', '<=', $request['count'])
                                ->decrement('count', 1);
                        } else {
                            // Yukarı taşıma (örn: 5 -> 2)
                            // Eski sıradan yeni sıraya kadar olan kayıtların count'unu 1 artır
                            Post::where('type_id','=',$type->id)
                                ->where('id','!=',$post->id)
                                ->where('customer_id','=',$post->customer_id)
                                ->where('website_id','=',$request['website_id'])
                                ->where('lang','=',$request['lang'])
                                ->where('count', '>=', $request['count'])
                                ->where('count', '<', $oldCount)
                                ->increment('count', 1);
                        }


                    }
                 }// count
                if ($post) {

                    $post->update($array);
                }
            }// update

        if($request['copy_others']){
            foreach ($this->lang_array as $lang) {
                if ($lang !== $request['lang']) {
                    $newArray = $array;
                    $newArray['lang'] = $lang;

                     // Eğer post_id gibi ilişkili bir alan varsa ana post'a bağlamak için kullan
                    // $newArray['parent_id'] = $post->id; // örnek: çokdilli içerik için bağlama
                    if(!env('DEMO_MODE')){
                        Post::create($newArray);
                  
                    }
                }
            }
        }


        // Etiketler (Tags) kaydet - keywordables pivot tablosuna
        // Sadece post_tags parametresi gönderilmişse sync işlemi yap
        // Aksi halde mevcut keywords'leri koru
        if($type->has_keywords && $request->has('post_tags')){
            $keywordIds = [];
            if(!empty($request->post_tags)) {
                // Post'un customer_id'sini al
                $customerId = $post->customer_id ?? 0;

                foreach($request->post_tags as $keywordInput) {
                    if(is_numeric($keywordInput)) {
                        $keywordIds[] = $keywordInput;
                    } else {
                        // Yeni keyword oluştur - customer_id = post.customer_id
                        $keyword =  Keyword::firstOrCreate(
                            [
                                'name' => trim($keywordInput),
                                'customer_id' => $customerId
                            ],
                            [
                                'slug' => \Illuminate\Support\Str::slug($keywordInput),
                                'customer_id' => $customerId
                            ]
                        );
                        $keywordIds[] = $keyword->id;
                    }
                }
            }
            // Sync işlemi - keywordables pivot tablosuna kaydet/sil
            // post_tags boş array ise tüm keywords'leri sil, değilse sync yap
            if(!env('DEMO_MODE')){
                $post->keywords()->sync($keywordIds);
             
            }
        }


        if(!empty($request->file('image'))){

            $img =$this->service->create_image($request, 'image' ,$post->id);

            if($img){
                appSysLog('info-img'.$img."::".$post->id, 'createUpdatePost: Media kaydı oluşturuldu', $img,true);
                $post->image=$img;
                $post->save();

            }
        }

        }

        // Response'a post ID'sini ekle (create işleminden sonra update sayfasına yönlendirmek için)
        $responseData = ['post_id' => $post->id];
        return  $this->success($responseData, $type->name." ".$exe ,201);
    }catch (Exception $e){
        // return response()->json(['error' => $e->getMessage()], 500);
        return  $this->error([''], $e->getMessage() ,500);
    }


    }

    private function priority_array($fields){

        $video_image_array = [];
        if(in_array('priority',$fields)){

            foreach($this->video_image_array as $item){
                if(in_array($item,$fields)){
                    $video_image_array[]= $item;
                }
            }

        }

        return $video_image_array;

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
    public function update($id){
        $post = Post::with('keywords')->find($id);

        if (!$post) {
            abort(404, 'İçerik bulunamadı');
        }

        // Sadece kendi customer içeriği düzenlenebilir (sudo hariç)
        $sessionCustomerId = session()->get('customer_id');
        $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        $isSudo = $adminUser && $adminUser->role_id == 1;
        if (!$isSudo && (int) $post->customer_id !== (int) $sessionCustomerId) {
            abort(403, 'Bu içeriği görüntüleme yetkiniz yok.');
        }

        $type = Type::where('id','=',$post->type_id)->first();

        $fields = $this->getFields($type);

        // Count hesaplaması - eğer fields içinde count varsa
        $count = 0;
        if(in_array('count', $fields)){
            // Aynı type_id, customer_id, website_id ve lang'a sahip postların sayısı
            $count = Post::where('type_id', $type->id)
                ->where('customer_id', $post->customer_id)
                ->where('website_id', $post->website_id)
                ->where('lang', $post->lang)
                ->count();
        }

        $tags = [];
        $selected_tags = [];
        if(in_array('tags',$fields)){

            $tags = Post::select('id','title')->where('type_id','=',41)
            ->where('lang','=', session()->get('selectedLang'))
            ->orderBy('count', 'ASC')->get();

            $selected = DB::table('blog_tag')->where('blog_id','=',$id)->get();

            foreach($selected as $item){

               $selected_tags[] = $item->tag_id;;
            }

        }

        if($type->has_keywords){
            // Sadece session'daki customer_id'ye ait etiketler seçilebilir
            $keywords = Keyword::where('customer_id', $sessionCustomerId ?? 0)->orderBy('name')->get();
        }else{
            $keywords = [];
        }


        // Customer ve website bilgilerini al
        $customers = \App\Models\Customer::where('id','=',$post->customer_id)->get();
        $websites = [];
        if($post->customer_id){
            $websites = \App\Models\WebSite::where('customer_id', $post->customer_id)->get();
        }

        // Aynı website_id ve type_id'ye sahip diğer postları al (içerik değiştir select için)
        $relatedPosts = Post::where('website_id', $post->website_id)
            ->where('type_id', $post->type_id)
            ->where('id', '!=', $post->id)
            ->with('type')
            ->orderBy('lang')
            ->orderBy('title')
            ->get();

        $parentType = $this->getParentTypeForChildType($type);
        $parentPosts = $parentType
            ? $this->getParentPostsForChildType($type, $post->lang, $post->customer_id, $post->website_id)
            : collect();

        // Selected fields
        // $selectedFields = ['title','second_title','content','prologue'];
        // $filteredFields = array_intersect($fields, $selectedFields);

        return view('admin_panel.content.content_form',[
            'type' => $type,

            'fields' => $fields,
            'txt' => $type['fields'],
            'langs' => $this->lang_array,
            'lang' => $post['lang'],
            'count' => $count,

            'keywords' => $keywords,
            'post' => $post,
            'exe' => "Güncelle",
            'route' => 'content-create-update-post',
            'submit' => $this->submit_form,

            'tags' => $tags,
            'selected_tags' => $selected_tags,
            'video_image_array' => $this->priority_array($fields),
            'selectedLink' => 'content',
            'customers' => $customers,
            'websites' => $websites,
            'selectedCustomerId' => $post->customer_id,
            'selectedWebsiteId' => $post->website_id,
            'isUpdate' => true,
            'relatedPosts' => $relatedPosts,
            'currentTypeId' => $type->id,
            'currentTypeSlug' => $type->slug,
            'parentType' => $parentType,
            'parentPosts' => $parentPosts,
        ]);
    }



    private function deleteFiles($post){
        if(!empty($post['image'])){
            File::delete(public_path('post_images/'.$post['image']));
            File::delete(public_path('post_images/icon_'.$post['image']));
        }

        if(!empty($post['second_image'])){
            File::delete(public_path('post_images/'.$post['second_image']));
            File::delete(public_path('post_images/icon_'.$post['second_image']));
        }

        if(!empty($post['third_image'])){
            File::delete(public_path('post_images/'.$post['third_image']));
            File::delete(public_path('post_images/icon_'.$post['third_image']));
        }
    }

    public function deletePost($id){
        $post = Post::find($id);
        if(!$post){
            return redirect()->back()->with('error', 'Post bulunamadı');
        }

        $type = $post->type()->first();
        if(!$type){
            return redirect()->back()->with('error', 'Type bulunamadı');
        }

        // Single type ise silme işlemini engelle
        if($type->single){
            return redirect()->back()->with('error', 'Bu tip için silme işlemi yapılamaz');
        }

        if (!env('DEMO_MODE')) {
        // Post'a ait tüm media kayıtlarını bul ve sil
        $mediaRecords = Media::where('post_id', $post->id)->get();
        foreach($mediaRecords as $media){
            try {
                // Media kaydını sil - MediaObserver otomatik olarak image server'dan da silecek
                $media->delete();
            } catch (\Exception $e) {
                Log::error('deletePost: Media silme hatası (ID: ' . $media->id . '): ' . $e->getMessage());
            }
        }

        // Post'un kendi image dosyalarını sil
        $this->deleteFiles($post);


        // Count güncellemesi - aynı type_id, customer_id, website_id ve lang'a sahip postların count'unu güncelle
        Post::where('type_id', '=', $post->type_id)
            ->where('customer_id', '=', $post->customer_id)
            ->where('website_id', '=', $post->website_id)
            ->where('lang', '=', $post->lang)
            ->where('id', '<>', $post->id)
            ->where('count', '>=', $post->count)
            ->decrement('count', 1);

        // Post'u sil
        $post->delete();
        }

        return redirect()->route('content-list', [$type->slug, $post->lang])->with('success', 'Post ve bağlı medya kayıtları başarıyla silindi');

    }

    public function copyOthers(Request $request){
        try {
            // Post'u bul
            $postId = $request->input('post_id');
            $post = Post::with(['type', 'website'])->findOrFail($postId);
            if($post->copied){
                return $this->error([], 'Bu post zaten kopyalanmış', 400);
            }
            $type = $post->type;
            if (!$type) {
                return $this->error([], 'Type bulunamadı', 404);
            }

            // Website'den languages al
            $website = $post->website;
            if (!$website) {
                return $this->error([], 'Website bulunamadı', 404);
            }

            $websiteLanguages = $website->languages ?? [];
            if (empty($websiteLanguages)) {
                $websiteLanguages = config('app.language_array', ['TR', 'EN']);
            }

            // Post'un lang'ı olmayan dilleri bul
            $targetLanguages = array_filter($websiteLanguages, function($lang) use ($post) {
                return $lang != $post->lang;
            });

            if (empty($targetLanguages)) {
                return $this->error([], 'Kopyalanacak dil bulunamadı', 400);
            }

            $fields = $this->getFields($type);
            $copiedLanguages = [];

            // Her hedef dil için post kopyala
            foreach($targetLanguages as $targetLang) {

                    // Yeni post oluştur
                    $newPost = new Post();


                // Post alanlarını kopyala
                foreach($fields as $field) {
                    if($field != 'lang' && $field != 'id') {
                        $newPost->$field = $post->$field;
                    }
                }

                // Lang ve diğer gerekli alanları set et
                $newPost->lang = $targetLang;
                $newPost->type_id = $post->type_id;
                $newPost->customer_id = $post->customer_id;
                $newPost->website_id = $post->website_id;
                $newPost->copied = 1;

                // Count hesapla - aynı type_id, customer_id, website_id ve lang'a sahip postların sayısı + 1
               ;
                $newPost->count = $post->count;

                if (!env('DEMO_MODE')) {
                $newPost->save();
                if($post->count){
                     Post::where('type_id', $type->id)
                    ->where('customer_id', $post->customer_id)
                    ->where('website_id', $post->website_id)
                    ->where('id', '<>', $newPost->id)
                    ->where('count', '>=', $post->count)
                    ->where('lang', $targetLang)
                    ->increment('count', 1);
                }
                }




                $copiedLanguages[] = $targetLang;

                // has_images ise media kayıtlarını kopyala
                if (!env('DEMO_MODE') && $type->has_images) {
                    $originalMedias = Media::where('post_id', $post->id)->orderBy('count')->get();
                    foreach($originalMedias as $index => $originalMedia) {
                        $newMedia = new Media();
                        $newMedia->user_id = $originalMedia->user_id;
                        $newMedia->path = $originalMedia->path;
                        $newMedia->name = $originalMedia->name;
                        $newMedia->mime_type = $originalMedia->mime_type;
                        $newMedia->size = $originalMedia->size;
                        $newMedia->customer_id = $originalMedia->customer_id;
                        $newMedia->website_id = $originalMedia->website_id;
                        $newMedia->post_id = $newPost->id;
                        $newMedia->count = $index + 1;
                        $newMedia->save();
                    }
                }

                // has_keywords ise keywordleri kopyala
                if (!env('DEMO_MODE') && $type->has_keywords == 1) {
                    $originalKeywords = $post->keywords()->pluck('keywords.id')->toArray();
                    if (!empty($originalKeywords)) {
                        $newPost->keywords()->sync($originalKeywords);
                    }
                }
            }

            if (!env('DEMO_MODE')) {
            Post::where('id', $post->id)->update(['copied' => 1]);
            }

            $message = $type->name . " " . implode(", ", $copiedLanguages) . " dillerine kopyalandı";
            return $this->success(['languages' => $copiedLanguages], $message, 200);

        } catch (\Exception $e) {
            Log::error('copyOthers hatası: ' . $e->getMessage());
            return $this->error([], 'Kopyalama işlemi sırasında bir hata oluştu: ' . $e->getMessage(), 500);
        }
    }


    public function emptyField($id, $field){
        $post = Post::find($id);
        if (!$post) {
            abort(404);
        }
        // Sadece güvenli sütun adlarına izin ver
        $allowed = ['image', 'second_image', 'third_image', 'forth_image', 'fifth_image', 'youtube_video', 'video'];
        if (!in_array($field, $allowed, true)) {
            abort(403);
        }
        if (!env('DEMO_MODE')) {
            if ($field === 'video') {
                $post->video = null;
            } else {
                $post->$field = ($field=='image')?0:null;
            }
            $post->save();
        }
        return redirect()->route('content-update', $post->id);
    }



   /**
     * Post'a ait resimleri getir ve view return et
     */
    public function getPostImages($postId)
    {

        $post = Post::findOrFail($postId);

        $images = Media::where('post_id', $postId)->orderBy('count', 'asc')->get();

        // IMAGE_SERVER get-files JSON success:false ise dosya yok; yerel Media satırını sil
        if (!env('DEMO_MODE')) {
            $images = $this->removePostMediaRowsMissingOnImageServer($postId, $images);
        }

        // Count değerlerinin ardışık olup olmadığını kontrol et (2 veya daha fazla resim varsa)
        if ($images->count() > 1) {
            $needsUpdate = false;
            $expectedCount = 1;

            foreach ($images as $image) {
                // Count null veya 0 ise veya beklenen değerden farklıysa güncelleme gerekli
                if (is_null($image->count) || $image->count == 0 || $image->count != $expectedCount) {
                    $needsUpdate = true;
                    break;
                }
                $expectedCount++;
            }

            // Eğer ardışıklık bozulmuşsa, mevcut count sırasına göre sırala ve 1-2-3... şeklinde güncelle
            if ($needsUpdate) {
                if (!env('DEMO_MODE')) {
                $newCount = 1;
                foreach ($images as $image) {
                    $image->count = $newCount;
                    $image->save();
                    $newCount++;
                }

                // Güncellenmiş verileri tekrar çek
                $images = Media::where('post_id', $postId)->orderBy('count', 'asc')->get();
                } else {
                    $images = Media::where('post_id', $postId)->orderBy('count', 'asc')->get();
                }
            }
        } elseif ($images->count() == 1) {
            // Tek resim varsa ve count null veya 0 ise 1 yap
            $image = $images->first();
            if ((is_null($image->count) || $image->count == 0) && !env('DEMO_MODE')) {
                $image->count = 1;
                $image->save();
                $images = Media::where('post_id', $postId)->orderBy('count', 'asc')->get();
            }
        }

        // Aynı isimli resimleri tek olarak göster (isim bazlı grupla, ilkini al)
        $images = $images->unique('name')->values();

        // Modal'da "zaten post'a ait mi" kontrolü için tüm post media id'leri
        $postMediaIds = Media::where('post_id', $postId)->pluck('id')->toArray();

        return view('admin_panel.content.post_images', [
            'post' => $post,
            'images' => $images,
            'submit_form' => $this->submit_form,
            'postMediaIds' => $postMediaIds
        ]);
    }

    /**
     * Post'a ait keywords'leri getir ve view return et
     */
    public function getPostKeywords($postId)
    {
        $post = Post::findOrFail($postId);

        // Admin kullanıcısını al
        $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
        if (!$adminUser) {
            abort(403, 'Yetkisiz erişim');
        }

        $isSudo = $adminUser->role_id == 1;

        // Sudo değilse, post'un customer_id'si kullanıcının customer_id'sine eşit olmalı
        if (!$isSudo && $post->customer_id != $adminUser->customer_id) {
            abort(403, 'Bu içeriğin etiketlerini görüntüleme yetkiniz yok.');
        }

        $sessionCustomerId = session()->get('customer_id');

        // Post'a ait keywords'leri keywordables pivot tablosundan al (tümü, approved fark etmez)
        $keywords = $post->keywords()->orderBy('name')->get();

        // Mevcut keyword ID'lerini al
        $existingKeywordIds = $keywords->pluck('id')->toArray();

        // Sadece approved=1 ve session customer_id'ye ait etiketler seçilebilir
        $allKeywords = \App\Models\Keyword::where('approved', 1)
            ->where('customer_id', $sessionCustomerId ?? 0)
            ->whereNotIn('id', $existingKeywordIds)
            ->orderBy('name')
            ->get();

        // Role bilgisini al (view'da kullanmak için)
        $role = Role::find($adminUser->role_id);

        return view('admin_panel.content.post_keywords', [
            'post' => $post,
            'keywords' => $keywords,
            'allKeywords' => $allKeywords,
            'submit_form' => $this->submit_form,
            'is_sudo' => $isSudo,
            'data' => [
                'role' => $role
            ]
        ]);
    }

    /**
     * Post'a keyword ekle
     */
    public function addPostKeywords(Request $request, $postId)
    {
        try {
            $post = Post::findOrFail($postId);

            $request->validate([
                'keyword_ids' => 'required|array',
                'keyword_ids.*' => 'exists:keywords,id'
            ]);

            // Admin kullanıcısını al
            $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
            if (!$adminUser) {
                return $this->error([], 'Yetkisiz erişim', 403);
            }

            $isSudo = $adminUser->role_id == 1;

            // Sudo değilse, post'un customer_id'si kullanıcının customer_id'sine eşit olmalı
            if (!$isSudo && $post->customer_id != $adminUser->customer_id) {
                return $this->error([], 'Bu içeriğe etiket ekleme yetkiniz yok.', 403);
            }

            $sessionCustomerId = session()->get('customer_id');

            // Mevcut keywords'leri al
            $currentKeywordIds = $post->keywords()->pluck('keywords.id')->toArray();

            // Yeni eklenmek istenen keyword ID'lerini al
            $newKeywordIds = array_diff($request->keyword_ids, $currentKeywordIds);

            // Sudo değilse eklenen etiketler sadece session customer_id'ye ait olmalı
            if (!$isSudo && count($newKeywordIds) > 0) {
                $foreignCount = \App\Models\Keyword::whereIn('id', $newKeywordIds)->where('customer_id', '!=', $sessionCustomerId)->count();
                if ($foreignCount > 0) {
                    return $this->error([], 'Sadece kendi müşterinize ait etiketler ekleyebilirsiniz.', 403);
                }
            }

            // Zaten ekli olan keyword ID'lerini bul
            $alreadyAddedIds = array_intersect($request->keyword_ids, $currentKeywordIds);

            // Mesaj oluştur
            $message = '';
            if (count($alreadyAddedIds) > 0 && count($newKeywordIds) > 0) {
                // Hem yeni eklenen hem de zaten ekli olanlar var
                $message = __('content.keywords_added') . ' ' . __('content.keyword_already_added_to_post');
            } else if (count($alreadyAddedIds) > 0 && count($newKeywordIds) == 0) {
                // Sadece zaten ekli olanlar var
                $message = __('content.keyword_already_added_to_post');
            } else {
                // Sadece yeni eklenenler var
                $message = __('content.keywords_added');
            }

            // Yeni keyword'leri ekle
            if (count($newKeywordIds) > 0) {
                if (!env('DEMO_MODE')) {
                // Tüm keyword ID'lerini birleştir (mevcut + yeni)
                $allKeywordIds = array_unique(array_merge($currentKeywordIds, $newKeywordIds));

                // Sync işlemi - keywordables pivot tablosuna kaydet
                // Not: approved değeri keywords tablosunda, pivot tabloda değil
                $post->keywords()->sync($allKeywordIds);
                }
            }

            // Güncellenmiş keywords'leri getir
            $updatedKeywords = $post->keywords()->orderBy('name')->get();

            return $this->success([
                'keywords' => $updatedKeywords,
                'new_count' => count($newKeywordIds),
                'already_added_count' => count($alreadyAddedIds)
            ], $message, 200);
        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::error('addPostKeywords validation hatası: ' . $e->getMessage());
            return $this->error([], $e->getMessage(), 422);
        } catch (\Exception $e) {
            Log::error('addPostKeywords hatası: ' . $e->getMessage());
            Log::error('addPostKeywords stack trace: ' . $e->getTraceAsString());
            return $this->error([], __('content.keywords_add_error') . ': ' . $e->getMessage(), 500);
        }
    }

    /**
     * Post'tan keyword sil
     */
    public function deletePostKeyword($postId, $keywordId)
    {
        try {
            $post = Post::findOrFail($postId);
            $keyword = \App\Models\Keyword::findOrFail($keywordId);

            // Admin kullanıcısını al
            $adminUser = \Illuminate\Support\Facades\Auth::guard('admin')->user();
            if (!$adminUser) {
                return $this->error([], 'Yetkisiz erişim', 403);
            }

            $isSudo = $adminUser->role_id == 1;

            // Sudo değilse, post'un customer_id'si kullanıcının customer_id'sine eşit olmalı
            if (!$isSudo && $post->customer_id != $adminUser->customer_id) {
                return $this->error([], 'Bu içerikten etiket silme yetkiniz yok.', 403);
            }

            if (!env('DEMO_MODE')) {
                $post->keywords()->detach($keywordId);
            }

            return $this->success([
                'message' => __('content.keyword_deleted')
            ], __('content.keyword_deleted'), 200);
        } catch (\Exception $e) {
            Log::error('deletePostKeyword hatası: ' . $e->getMessage());
            return $this->error([], __('content.keyword_delete_error'), 500);
        }
    }

    /**
     * Post resimlerini yükle
     */
    public function uploadPostImage(Request $request)
    {
        try {
            $postId = $request->input('post_id');

            if (!$postId) {
                return response()->json(['error' => 'post_id gerekli'], 400);
            }

            // DEMO_MODE: gerçek yükleme yapma, sadece success dön
            if (env('DEMO_MODE')) {
                return response()->json(['success' => true, 'message' => 'Resim yüklendi', 'path' => '']);
            }

            $result = $this->service->uploadPostImage($request, $postId);

            if (isset($result['error'])) {
                return response()->json(['error' => $result['error']], 500);
            }

            return response()->json($result);
        } catch (\Exception $e) {
            Log::error('uploadPostImage hatası: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }



    /**
     * Post resminin sırasını güncelle
     */
    public function updateImageOrder(Request $request)
    {
        try {
            $mediaId = $request->input('media_id');
            $oldOrder = $request->input('old_order');
            $newOrder = $request->input('new_order');
            $postId = $request->input('post_id');

            if (!$mediaId || !$oldOrder || !$newOrder || !$postId) {
                return response()->json(['error' => 'Eksik parametre'], 400);
            }

            $media = Media::findOrFail($mediaId);

            // Eğer sıra değişmediyse işlem yapma
            if ($oldOrder == $newOrder) {
                return response()->json(['success' => true, 'message' => 'Sıra değişmedi']);
            }

            if (!env('DEMO_MODE')) {
            // Sıra güncellemesi
            if ($newOrder < $oldOrder) {
                // Yukarı taşıma (örn: 4 -> 1)
                // Eski sıradan yeni sıraya kadar olan kayıtların count'unu 1 artır
                Media::where('post_id', $postId)
                    ->where('id','!=',$mediaId)
                    ->where('count', '>=', $newOrder)
                    ->where('count', '<', $oldOrder)
                    ->increment('count', 1);
            } else {
                // Aşağı taşıma (örn: 2 -> 5)
                // Eski sıradan yeni sıraya kadar olan kayıtların count'unu 1 azalt
                Media::where('post_id', $postId)
                    ->where('id','!=',$mediaId)
                    ->where('count', '>', $oldOrder)
                    ->where('count', '<=', $newOrder)
                    ->decrement('count', 1);
            }

            // Güncellenen media'nın count'unu ayarla
            $media->count = $newOrder;
            $media->save();
            }

            return response()->json(['success' => true, 'message' => 'Sıra güncellendi']);
        } catch (\Exception $e) {
            Log::error('updateImageOrder hatası: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Post resmini listeden çıkar (media kaydını silme, post_id = 0 yap)
     * Aynı isimli tüm media kayıtları da bu post'tan ayrılır.
     */
    public function deletePostImage($id)
    {
        try {
            $media = Media::findOrFail($id);
            $postId = $media->post_id;
            $name = $media->name;

            if (!env('DEMO_MODE')) {
            // Aynı isimli ve aynı post'a ait tüm media kayıtlarının post_id'sini 0 yap (silme)
            Media::where('post_id', $postId)->where('name', $name)->update(['post_id' => 0]);
            }

            return response()->json(['success' => true, 'message' => 'Resim başarıyla kaldırıldı']);
        } catch (\Exception $e) {
            Log::error('deletePostImage hatası: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Post'a ait tüm resimleri listeden çıkar (media kayıtlarını silme, post_id = 0 yap)
     */
    public function deleteAllPostImages($postId)
    {
        try {
            $post = Post::findOrFail($postId);

            $count = Media::where('post_id', $postId)->count();

            if ($count == 0) {
                return response()->json([
                    'success' => false,
                    'message' => __('content.no_images_to_delete')
                ], 404);
            }

            if (!env('DEMO_MODE')) {
            // Tüm media kayıtlarında post_id = 0 yap (kayıt silinmez)
            Media::where('post_id', $postId)->update(['post_id' => 0]);
            }

            return response()->json([
                'success' => true,
                'message' => __('content.all_images_deleted_success', ['count' => $count])
            ]);
        } catch (\Exception $e) {
            Log::error('deleteAllPostImages hatası: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Website'e ait tüm media dosyalarını listele (paging ile)
     * customer_id = session.customer_id; media.name tekrarları tek satır (MediaLibraryController ile aynı SQL)
     */
    public function getWebsiteMediaLibrary(Request $request, $websiteId)
    {
        try {
            Log::info('getWebsiteMediaLibrary çağrıldı', ['website_id' => $websiteId, 'request' => $request->all()]);

            $perPage = (int) $request->input('per_page', 24);
            $page = max(1, (int) $request->input('page', 1));
            $sessionCustomerId = session()->get('customer_id');

            if (!$websiteId || $websiteId == 0) {
                Log::warning('getWebsiteMediaLibrary: Geçersiz website_id', ['website_id' => $websiteId]);
                return response()->json([
                    'success' => false,
                    'error' => 'Geçersiz website ID'
                ], 400);
            }

            // Aynı trim(name) için MAX(id); boş/isimsiz kayıtlar id ile gruplanır (tekrarlı satır yok)
            $idsSub = Media::query()
                ->where('website_id', $websiteId)
                ->where('customer_id', $sessionCustomerId)
                ->whereNotNull('path')
                ->selectRaw('MAX(id) as id')
                ->groupBy(DB::raw('IFNULL(NULLIF(TRIM(name), \'\'), id)'));

            $total = Media::query()->whereIn('id', $idsSub)->count();
            $media = Media::query()
                ->whereIn('id', $idsSub)
                ->orderBy('created_at', 'desc')
                ->forPage($page, $perPage)
                ->get();

            $formattedMedia = $media->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'path' => $item->path,
                    'thumb_url' => \App\Http\Controllers\MediaController::getImageServerFileUrl($item->id, false),
                    'original_url' => \App\Http\Controllers\MediaController::getImageServerFileUrl($item->id, true),
                    'mime_type' => $item->mime_type,
                    'size' => $item->size,
                    'created_at' => $item->created_at ? $item->created_at->format('Y-m-d H:i:s') : null,
                ];
            });

            $response = [
                'success' => true,
                'data' => $formattedMedia,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => $total > 0 ? (int) ceil($total / $perPage) : 1,
                    'from' => $total > 0 ? (($page - 1) * $perPage) + 1 : 0,
                    'to' => $total > 0 ? min($page * $perPage, $total) : 0
                ]
            ];

            Log::info('getWebsiteMediaLibrary: Başarılı', ['media_count' => count($formattedMedia), 'pagination' => $response['pagination']]);

            return response()->json($response);
        } catch (\Exception $e) {
            Log::error('getWebsiteMediaLibrary hatası', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'website_id' => $websiteId
            ]);
            return response()->json([
                'success' => false,
                'error' => 'Resimler yüklenirken bir hata oluştu: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Seçili media dosyalarını post'a ekle
     */
    public function addMediaToPost(Request $request)
    {
        try {
            $postId = $request->input('post_id');
            $mediaIds = $request->input('media_ids', []);

            if (!$postId) {
                return response()->json([
                    'success' => false,
                    'error' => 'Post ID gerekli'
                ], 400);
            }

            if (empty($mediaIds) || !is_array($mediaIds)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Media ID\'leri gerekli'
                ], 400);
            }

            // Post'u kontrol et
            $post = Post::findOrFail($postId);

            // Zaten bu post'a ait olan media id'lerini çıkar (eklenmesin)
            $existingPostMediaIds = Media::where('post_id', $postId)->pluck('id')->toArray();
            $mediaIds = array_values(array_diff($mediaIds, $existingPostMediaIds));

            if (empty($mediaIds)) {
                return response()->json([
                    'success' => true,
                    'message' => 'Seçilen resimler zaten bu içeriğe ekli.',
                    'added_count' => 0
                ]);
            }

            // Post'a ait mevcut media'ların maksimum count değerini al
            $maxCount = Media::where('post_id', $postId)->max('count');
            $currentMediaCount = $maxCount ?? 0; // Eğer hiç resim yoksa 0

            // Seçili media kayıtlarını kopyala (orijinal kayıtları koru)
            $updatedCount = 0;
            $startCount = $currentMediaCount + 1; // Mevcut maksimum count'tan sonra başla

            if (!env('DEMO_MODE')) {
            foreach ($mediaIds as $index => $mediaId) {
                $originalMedia = Media::find($mediaId);
                if ($originalMedia) {
                    // Media'nın website_id'si post'un website_id'si ile eşleşmeli
                    if ($originalMedia->website_id == $post->website_id) {
                        // Orijinal media kaydını kopyala - yeni bir kayıt oluştur
                        $newMedia = new Media();
                        $newMedia->user_id = $originalMedia->user_id;
                        $newMedia->path = $originalMedia->path;
                        $newMedia->name = $originalMedia->name;
                        $newMedia->mime_type = $originalMedia->mime_type;
                        $newMedia->size = $originalMedia->size;
                        $newMedia->customer_id = $originalMedia->customer_id;
                        $newMedia->website_id = $originalMedia->website_id;
                        $newMedia->post_id = $postId; // Yeni post_id
                        $newMedia->count = $startCount + $index;
                        $newMedia->save();
                        $updatedCount++;
                    }
                }
            }
            } else {
                // DEMO_MODE: ekleme yapmadan seçilen sayıyı döndür
                $updatedCount = count($mediaIds);
            }

            Log::info('addMediaToPost: Başarılı', [
                'post_id' => $postId,
                'media_ids' => $mediaIds,
                'updated_count' => $updatedCount
            ]);

            return response()->json([
                'success' => true,
                'message' => $updatedCount . ' resim başarıyla eklendi.',
                'added_count' => $updatedCount
            ]);
        } catch (\Exception $e) {
            Log::error('addMediaToPost hatası', [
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

    /**
     * Tarayıcıda resim yüklenemeyince: IMAGE_SERVER success:false ise Media kaydını siler.
     */
    public function purgePostImageIfMissing($id)
    {
        try {
            if (env('DEMO_MODE')) {
                return response()->json(['success' => false, 'deleted' => false]);
            }
            $media = Media::findOrFail($id);
            if (!$this->mediaIdMissingOnImageServer((int) $id)) {
                return response()->json(['success' => true, 'deleted' => false]);
            }
            $media->delete();
            return response()->json(['success' => true, 'deleted' => true]);
        } catch (\Exception $e) {
            Log::error('purgePostImageIfMissing: ' . $e->getMessage());
            return response()->json(['success' => false, 'deleted' => false, 'error' => $e->getMessage()], 500);
        }
    }

    /**
     * Post galeri listesinde IMAGE_SERVER'da olmayan medya satırlarını kaldırır.
     */
    protected function removePostMediaRowsMissingOnImageServer(int $postId, $images)
    {
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
        $imageServer = $imageServer ? rtrim($imageServer, '/') : '';
        if ($imageServer === '') {
            return $images;
        }
        $idsToDelete = [];
        foreach ($images as $image) {
            if ($this->mediaIdMissingOnImageServer((int) $image->id)) {
                $idsToDelete[] = $image->id;
            }
        }
        if ($idsToDelete === []) {
            return $images;
        }
        Media::whereIn('id', $idsToDelete)->delete();
        return Media::where('post_id', $postId)->orderBy('count', 'asc')->get();
    }

    /**
     * get-files yanıtı JSON ve success:false ise (dosya/medya IMAGE_SERVER'da yok) true döner.
     */
    protected function mediaIdMissingOnImageServer(int $mediaId): bool
    {
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
        $imageServer = $imageServer ? rtrim($imageServer, '/') : '';
        if ($imageServer === '') {
            return false;
        }
        $url = $imageServer . '/get-files/' . $mediaId;
        $queryParams = [];
        if (env('IMAGE_SERVER_TOKEN')) {
            $queryParams['token'] = env('IMAGE_SERVER_TOKEN');
        }
        if ($queryParams !== []) {
            $url .= '?' . http_build_query($queryParams);
        }
        try {
            $response = Http::timeout(10)
                ->withHeaders(['Accept' => 'application/json, */*'])
                ->get($url);
            $body = trim($response->body());
            if ($body !== '' && $body[0] === '{') {
                $data = json_decode($body, true);
                if (is_array($data) && array_key_exists('success', $data) && $data['success'] === false) {
                    return true;
                }
            }
        } catch (\Throwable $e) {
            Log::warning('IMAGE_SERVER get-files doğrulama hatası: ' . $e->getMessage(), ['media_id' => $mediaId]);
        }
        return false;
    }

}
