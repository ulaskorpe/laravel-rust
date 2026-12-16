<?php


namespace App\Http\Services;
use App\Models\Product;
use App\Models\ProductMedia;
use Intervention\Image\Facades\Image;
use Illuminate\Http\Request;
use App\Http\Controllers\Helpers\GeneralHelper;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
//use Illuminate\Support\Facades\Log;
class ProductServices{

    private $allowed_array = ['jpg', 'jpeg','png'];



       public function create_image(Request $request, $fieldName, $productId = null){
           $productMediaId = 0;

           // Dosya kontrolü
           if (!$request->hasFile($fieldName)) {
               return 0;
           }

           $file = $request->file($fieldName);
           if (!$file || !$file->isValid()) {
               return 0;
           }

           try {
               // Product bilgilerini al
               if(!$productId){
                   $productId = $request->input('id'); // Update durumunda
               }
               $customerId = $request->input('customer_id');
               $websiteId = $request->input('website_id');
               $userId = $request->input('user_id');

               // Eğer user_id request'te yoksa auth'dan al
               if (!$userId && Auth::check()) {
                   $userId = Auth::user()->id;
               }

               // Eğer product_id yoksa ve product oluşturuluyorsa, customer ve website'den al
               if (!$customerId && $productId) {
                   $product = Product::find($productId);
                   if ($product) {
                       $customerId = $product->customer_id;
                       $websiteId = $product->website_id;
                   }
               }

               // Session'dan customer_id ve website_id al (eğer request'te yoksa)
               if (!$customerId) {
                   $customerId = Session::get('customer_id');
               }
               if (!$websiteId) {
                   $websiteId = Session::get('website_id');
               }

               if (!$customerId || !$websiteId) {
                   \Illuminate\Support\Facades\Log::error('create_image: customer_id veya website_id bulunamadı');
                   return 0;
               }

               // IMAGE_SERVER - env'den al
               $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
               $imageServerToken = env('IMAGE_SERVER_TOKEN');

               if (!$imageServerToken) {
                   \Illuminate\Support\Facades\Log::error('create_image: IMAGE_SERVER_TOKEN not ready');
                   return 0;
               }

               // URL'yi temizle (sonundaki slash'ı kaldır)
               $imageServer = rtrim($imageServer, '/');
               $uploadUrl = $imageServer . '/api/product-upload';

               // Http request'i başlat
               $httpRequest = Http::withHeaders([
                   'x-api-token' => $imageServerToken
               ])->asMultipart();

               // Dosyayı ekle
               $httpRequest = $httpRequest->attach('file', file_get_contents($file->getRealPath()), $file->getClientOriginalName());

               // POST parametrelerini ekle
               $response = $httpRequest->post($uploadUrl, [
                   'customer_id' => $customerId,
                   'website_id' => $websiteId,
                   'user_id' => $userId ?: (Auth::check() ? Auth::user()->id : 0),
                   'product_id' => $productId
               ]);

               if (!$response->successful()) {
                   $errorMessage = 'IMAGE_SERVER upload hatası: ' . $response->status();
                   $errorBody = $response->body();
                   if ($errorBody) {
                       $errorMessage .= ' - ' . $errorBody;
                   }
                   \Illuminate\Support\Facades\Log::error('create_image upload hatası', [
                       'error' => $errorMessage,
                       'field' => $fieldName
                   ]);
                   return 0;
               }

               $responseData = $response->json();
               if (!$responseData) {
                   \Illuminate\Support\Facades\Log::error('create_image: IMAGE_SERVER geçersiz response');
                   return 0;
               }

               if (isset($responseData['success']) && $responseData['success']) {
                   // Image server'da ProductMedia kaydı zaten oluşturuldu, sadece ID'sini al
                   if (isset($responseData['media']) && isset($responseData['media']['id'])) {
                       $productMediaId = $responseData['media']['id'];
                   } elseif (isset($responseData['media']) && is_array($responseData['media']) && isset($responseData['media'][0]['id'])) {
                       // Eğer media array ise ilk elemanı al
                       $productMediaId = $responseData['media'][0]['id'];
                   } else {
                       // Response'da media yoksa, path'ten ProductMedia kaydını bul
                       if (isset($responseData['path'])) {
                           $productMedia = ProductMedia::where('path', $responseData['path'])->first();
                           if ($productMedia) {
                               $productMediaId = $productMedia->id;
                           }
                       }
                   }

                   if ($productMediaId && $productMediaId > 0) {
                       appSysLog('info', 'create_image: Image server\'dan ProductMedia ID alındı',
                       ['product_media_id' => $productMediaId, 'response_data' => $responseData], true);
                       return $productMediaId;
                   } else {
                       \Illuminate\Support\Facades\Log::error('create_image: Image server response\'unda ProductMedia ID bulunamadı', [
                           'response' => $responseData
                       ]);
                   }
               } else {
                   \Illuminate\Support\Facades\Log::error('create_image: Image server response başarısız', [
                       'response' => $responseData
                   ]);
               }
           } catch (\Exception $e) {
               \Illuminate\Support\Facades\Log::error('create_image exception: ' . $e->getMessage(), [
                   'file' => $e->getFile(),
                   'line' => $e->getLine(),
                   'trace' => $e->getTraceAsString()
               ]);
               return 0;
           }

           return $productMediaId;
       }/// upload image


       public function upload_multi_files(Request $request, Product $product){
           // Request'ten parametreleri al
           $customerId = $request->input('customer_id') ?: $product->customer_id;
           $websiteId = $request->input('website_id') ?: $product->website_id;
           
           // Dosya kontrolü - product_images[] array olarak geliyor
           $files = null;
           
           // Önce multiple_files kontrolü
           if ($request->hasFile('multiple_files')) {
               $files = $request->file('multiple_files');
           }
           // Sonra product_images kontrolü (array dosyalar için)
           // Laravel'de array dosyalar için hasFile bazen çalışmıyor, direkt file() kullan
           else {
               $productImages = $request->file('product_images');
               if ($productImages) {
                   // Array ise direkt kullan
                   if (is_array($productImages)) {
                       $files = $productImages;
                   }
                   // Tek dosya ise array'e çevir
                   else if ($productImages->isValid()) {
                       $files = [$productImages];
                   }
               }
           }
           
           if (!$files) {
               \Illuminate\Support\Facades\Log::error('upload_multi_files: Dosya bulunamadı', [
                   'has_product_images' => $request->has('product_images'),
                   'hasFile_product_images' => $request->hasFile('product_images'),
                   'all_files' => array_keys($request->allFiles())
               ]);
               return ['error' => 'Dosya bulunamadı'];
           }
           
           // Eğer tek dosya ise array'e çevir
           if (!is_array($files)) {
               $files = [$files];
           }
           
           // Boş array kontrolü
           $files = array_filter($files, function($file) {
               return $file && $file->isValid();
           });
           
           if (empty($files)) {
               return ['error' => 'Geçerli dosya bulunamadı'];
           }
           
           // IMAGE_SERVER - env'den al
           $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
           $imageServerToken = env('IMAGE_SERVER_TOKEN');
           
           if (!$imageServerToken) {
               return ['error' => 'IMAGE_SERVER_TOKEN not ready'];
           }
           
           // URL'yi temizle (sonundaki slash'ı kaldır)
           $imageServer = rtrim($imageServer, '/');
           $uploadUrl = $imageServer . '/api/product-upload';
           
           // Rank bilgisini al (varsayılan: son sıra)
           $startRank = $request->input('image_rank', ProductMedia::where('product_id', $product->id)->max('count') + 1);
           
           // Seçilen rank'tan itibaren mevcut resimleri kaydır
           $fileCount = count($files);
           $maxCount = ProductMedia::where('product_id', $product->id)->max('count') ?? 0;
           if ($startRank <= $maxCount) {
               ProductMedia::where('product_id', $product->id)
                   ->where('count', '>=', $startRank)
                   ->increment('count', $fileCount);
           }
           
           // HTTP POST isteği gönder - Tüm dosyaları tek bir POST isteğiyle gönder
           try {
               // Http request'i başlat
               $httpRequest = Http::withHeaders([
                   'x-api-token' => $imageServerToken
               ])->asMultipart();
               
               // Tüm dosyaları ekle - her birini files[] array olarak ekle
               foreach ($files as $file) {
                   if ($file && $file->isValid()) {
                       $httpRequest = $httpRequest->attach('files[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName());
                   }
               }
               
               // POST parametrelerini ekle
               $response = $httpRequest->post($uploadUrl, [
                   'customer_id' => $customerId,
                   'website_id' => $websiteId,
                   'user_id' => Auth::check() ? Auth::user()->id : 0,
                   'product_id' => $product->id
               ]);
               
               if (!$response->successful()) {
                   $errorMessage = 'IMAGE_SERVER upload hatası: ' . $response->status();
                   $errorBody = $response->body();
                   if ($errorBody) {
                       $errorMessage .= ' - ' . $errorBody;
                   }
                   return ['error' => $errorMessage];
               }
               
               $responseData = $response->json();
               if (!$responseData) {
                   return ['error' => 'IMAGE_SERVER geçersiz response'];
               }
               
               if (isset($responseData['success']) && $responseData['success']) {
                   // Uploaded media array'ini al
                   $uploadedMedia = $responseData['uploaded'] ?? [];
                   
                   // Her bir media için ProductMedia kaydını güncelle (count ve product_id)
                   $currentRank = $startRank;
                   foreach ($uploadedMedia as $media) {
                       if (isset($media['id'])) {
                           ProductMedia::where('id', $media['id'])
                               ->update([
                                   'product_id' => $product->id,
                                   'count' => $currentRank
                               ]);
                           $currentRank++;
                       }
                   }
                   
                   return [
                       'success' => true,
                       'uploaded' => $uploadedMedia,
                       'message' => $responseData['message'] ?? count($uploadedMedia) . ' dosya başarıyla yüklendi'
                   ];
               } else {
                   $errorMessage = $responseData['error'] ?? 'Bilinmeyen hata';
                   return ['error' => $errorMessage];
               }
               
           } catch (\Exception $e) {
               return ['error' => $e->getMessage()];
           }
       }


       public function deleteProduct(Product $product){
        //    $dir = 'files/products/'.$product->slug."/";
        //   if(is_dir($dir)){
        //    $files = scandir($dir);
        //    foreach ($files as $file) {
        //        if ($file != '.' && $file != '..') {
        //            $filePath = $dir . DIRECTORY_SEPARATOR . $file;
        //            if(is_file($filePath)){
        //                @unlink($filePath);
        //                //echo $filePath."<br>";
        //            }
        //        }
        //    }
        //    rmdir($dir);
        //    ProductMedia::where('product_id','=',$product->id)->delete();
        //   }

       }
}
