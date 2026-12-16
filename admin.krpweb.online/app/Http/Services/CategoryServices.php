<?php

namespace App\Http\Services;
use App\Models\Category;
use Intervention\Image\Facades\Image;
use Illuminate\Http\Request;
use App\Http\Controllers\Helpers\GeneralHelper;
use App\Models\CategoryImage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Session;
class CategoryServices{
    private $allowed_array = ['jpg', 'jpeg','png'];

    public function getCategories($parent_id=0, $customer_id = null, $website_id = null){
        // parent_id'yi integer'a çevir ve null kontrolü yap
        $parent_id = $parent_id !== null ? (int) $parent_id : 0;

        $cats = Category::where('parent_id', '=', $parent_id);

        // Customer ve website filtresi - null veya 0 değilse ekle
        if($customer_id !== null && $customer_id !== '' && $customer_id > 0){
            $cats = $cats->where('customer_id', '=', (int) $customer_id);
        }
        if($website_id !== null && $website_id !== '' && $website_id > 0){
            $cats = $cats->where('website_id', '=', (int) $website_id);
        }

        $cats = $cats->orderBy('count', 'ASC')->with('iconMedia');
        return  ['data'=>$cats->get(),'count'=>$cats->count()];
    }


    // public function find_lower_cats($cat_id){
    //     return  Category::select('id','name')->where('parent_id','=',$cat_id)->orderBy('rank')->get();
    // }

    public function find_siblings(Category $category){
        return  Category::select('id','name','parent_id')
        ->where('parent_id','=',$category['parent_id'])
        ->orderBy('count')->get();
    }

    /**
     * Kategori icon'unu IMAGE_SERVER'a yükler ve Media kaydı oluşturur
     * Category'nin icon kolonuna Media ID yazılır
     *
     * @param Request $request
     * @param string $fieldName Field adı (image veya icon)
     * @param int|null $categoryId Category ID (update durumunda)
     * @return int|null Media ID veya null
     */
    public function create_icon(Request $request, $fieldName = 'image', $categoryId = null)
    {

        // Dosya kontrolü - önce 'image', sonra 'icon' kontrol et
        $file = null;
        if ($request->hasFile($fieldName)) {
            $file = $request->file($fieldName);
        } elseif ($request->hasFile('icon')) {
            $file = $request->file('icon');
        }

        if (!$file || !$file->isValid()) {
            return null;
        }

        // Category bilgilerini al
        if (!$categoryId) {
            $categoryId = $request->input('id'); // Update durumunda
        }

        $customerId = $request->input('customer_id');
        $websiteId = $request->input('website_id');

        // user_id'yi mutlaka auth()->user()->id olarak ayarla (ContentServices ile aynı mantık)
        $userId = $request->input('user_id');

        // Eğer user_id request'te yoksa auth'dan al
        if (!$userId && auth()->check()) {
            $userId = auth()->user()->id;
        }

        // Eğer hala user_id yoksa, auth()->user()->id kullan (mutlaka bir değer olmalı)
        if (!$userId) {
            if (auth()->check()) {
                $userId = auth()->user()->id;
            } else {
                // Auth yoksa, 0 gönder (ama image server tarafında null olarak algılanabilir)
                $userId = 0;
                // Log::warning('create_icon: user_id bulunamadı, auth()->check() false', [
                //     'request_user_id' => $request->input('user_id')
                // ]);
            }
        }

        // user_id'yi integer'a çevir
        $userId = (int) $userId;

        // Eğer customer_id veya website_id yoksa, session'dan al
        if (!$customerId) {
            $customerId = Session::get('customer_id');
        }
        if (!$websiteId) {
            $websiteId = Session::get('website_id');
        }

        // Eğer category_id varsa ve customer/website yoksa, category'den al
        if (!$customerId && $categoryId) {
            $category = Category::find($categoryId);
            if ($category) {
                $customerId = $category->customer_id;
                $websiteId = $category->website_id;
            }
        }

        // customer_id ve website_id'yi integer'a çevir ve null kontrolü yap
        $customerId = $customerId ? (int) $customerId : 0;
        $websiteId = $websiteId ? (int) $websiteId : 0;

        // IMAGE_SERVER - env'den al
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');

        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (!$imageServerToken) {
            Log::error('create_icon: IMAGE_SERVER_TOKEN not ready');
            return null;
        }

        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');

        $uploadUrl = $imageServer . '/api/upload';

        // Debug log
        Log::info('create_icon: HTTP isteği gönderiliyor', [
            'uploadUrl' => $uploadUrl,
            'customerId' => $customerId,
            'websiteId' => $websiteId,
            'userId' => $userId,
            'categoryId' => $categoryId,
            'fieldName' => $fieldName,
            'hasFile' => $request->hasFile($fieldName)
        ]);

        try {
            // Http request'i başlat
            $httpRequest = Http::withHeaders([
                'x-api-token' => $imageServerToken
            ])->asMultipart();

            // Dosyayı ekle
            $httpRequest = $httpRequest->attach('files[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName());

            // category_id'yi integer'a çevir ve null kontrolü yap
            $categoryIdInt = $categoryId ? (int) $categoryId : 0;

            // POST parametrelerini ekle - user_id mutlaka geçerli bir değer olmalı
            $response = $httpRequest->post($uploadUrl, [
                'customer_id' => $customerId,
                'website_id' => $websiteId,
                'user_id' => $userId,
                'category_id' => $categoryIdInt
            ]);

            // Debug log - response
            Log::info('create_icon: HTTP response alındı', [
                'status' => $response->status(),
                'successful' => $response->successful(),
                'body' => $response->body()
            ]);

            if (!$response->successful()) {
                $errorMessage = 'IMAGE_SERVER upload hatası: ' . $response->status();
                $errorBody = $response->body();
                if ($errorBody) {
                    $errorMessage .= ' - ' . $errorBody;
                }
                Log::error('create_icon upload hatası', [
                    'error' => $errorMessage,
                    'field' => $fieldName
                ]);
                return null;
            }

            $responseData = $response->json();
            if (!$responseData) {
                Log::error('create_icon: IMAGE_SERVER geçersiz response');
                return null;
            }

            if (isset($responseData['success']) && $responseData['success'] && isset($responseData['uploaded']) && !empty($responseData['uploaded'])) {
                // İlk yüklenen dosyanın bilgilerini al
                $uploadedFile = $responseData['uploaded'][0];

                // Image server'da Media kaydı zaten oluşturuldu, sadece ID'sini al
                $mediaId = $uploadedFile['id'] ?? null;

                if ($mediaId) {
                    Log::info('create_icon: Image server\'dan Media ID alındı', [
                        'media_id' => $mediaId,
                        'uploaded_file' => $uploadedFile,
                        'field' => $fieldName
                    ]);
                    return $mediaId;
                } else {
                    Log::error('create_icon: Image server response\'unda Media ID bulunamadı', [
                        'uploaded_file' => $uploadedFile
                    ]);
                    return null;
                }
            } else {
                $errorMessage = $responseData['error'] ?? 'Bilinmeyen hata';
                Log::error('create_icon: Upload başarısız', [
                    'error' => $errorMessage,
                    'field' => $fieldName
                ]);
                return null;
            }

        } catch (\Exception $e) {
            Log::error('create_icon exception', [
                'error' => $e->getMessage(),
                'field' => $fieldName,
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }


    public function upload_multi_files(Request $request,Category $category){
        if ($request->hasFile('multiple_files')) {

            $files = $request->file('multiple_files');
            $rank = CategoryImage::where('category_id','=',$category->id)->count() +1;


            foreach ($files as $file) {
                $ext = GeneralHelper::findExtension($file->getClientOriginalName());
                if (in_array($ext, $this->allowed_array)) {
                $path = public_path("files/categories/" . $category['slug']);
                $filename =  rand(1000,99999). "_" . date('YmdHis') . "." . GeneralHelper::findExtension($file->getClientOriginalName());
                $file->move($path, $filename);

                $path = public_path("files/categories/" . $category['slug'] . "/" . $filename);

               $resizedImage = Image::make($path)->resize(200, null, function ($constraint) {
                   $constraint->aspectRatio();
               });


                $resizedImage->save(public_path("files/categories/" . $category['slug'] . "/200".$filename));
               $image200 ="200".$filename;

               $resizedImage = Image::make($path)->resize(50, null, function ($constraint) {
                $constraint->aspectRatio();
            });


             $resizedImage->save(public_path("files/categories/" . $request['slug'] . "/50".$filename));
            $image50 ="50".$filename;
                    CategoryImage::create([
                        'category_id'=>$category['id'],
                        'image'=>$filename,
                        'image200'=> $image200,
                        'image50'=> $image50,
                            'rank'=>$rank

                    ]);
                    $rank++;
               }
            }

        }
    }

    public $cats_array = [];
    public function getTree($cat_id){
        $this->cats_array[]=(int)$cat_id;
        $sub_cats = Category::where('parent_id','=',$cat_id)->get();
        foreach($sub_cats as $sub_cat){
            $this->getTree($sub_cat['id']);
        }

    }

    /**
     * Bir kategorinin tüm alt kategori ID'lerini recursive olarak getir
     * @param int $cat_id Kategori ID
     * @return array Alt kategori ID'leri (kendisi dahil)
     */
    public function getAllChildIds($cat_id){
        $this->cats_array = [];
        $this->getTree($cat_id);
        return $this->cats_array;
    }

    public function decrese_rank(Category $category){
      // Log::channel('data_check')->info($category->rank.":".$category['parent_id']);
        Category::where('rank', '>=', $category['rank'])
        ->where('id', '!=', $category['id'])
        ->where('parent_id', '=', $category['parent_id'])
        ->decrement('rank', 1);
    }

    public function deleteCategory(Category $category){
        $dir = 'files/categories/'.$category->slug."/";
       if(is_dir($dir)){
        $files = scandir($dir);
        foreach ($files as $file) {
            if ($file != '.' && $file != '..') {
                $filePath = $dir . DIRECTORY_SEPARATOR . $file;
                if(is_file($filePath)){
                    @unlink($filePath);
                    //echo $filePath."<br>";
                }
            }
        }
        rmdir($dir);

        CategoryImage::where('category_id','=',$category->id)->delete();
       }

    }
}
