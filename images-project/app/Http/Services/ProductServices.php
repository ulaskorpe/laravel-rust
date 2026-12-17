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


       public function upload_multi_files(Request $request,Product $product){
           // Hem multiple_files hem de product_images[] desteği
           $files = null;

           // Önce multiple_files kontrolü
           if ($request->hasFile('multiple_files')) {
               $files = $request->file('multiple_files');
           }
           // Sonra product_images kontrolü
           else {
               $productImages = $request->file('product_images');
               if ($productImages) {
                   $files = $productImages;
               }
           }

           // Rank bilgisini al (varsayılan: son sıra)
           $startRank = $request->input('image_rank', ProductImage::where('product_id','=',$product->id)->count() + 1);

           // Dosyalar varsa işle
           if ($files) {
               // Eğer tek dosya ise array'e çevir
               if (!is_array($files)) {
                   $files = [$files];
               }

               // Seçilen rank'tan itibaren mevcut resimleri kaydır
               $fileCount = count($files);
               if ($startRank <= ProductImage::where('product_id','=',$product->id)->count()) {
                   ProductImage::where('product_id','=',$product->id)
                       ->where('rank','>=',$startRank)
                       ->increment('rank', $fileCount);
               }

               $currentRank = $startRank;

               foreach ($files as $file) {
                   if (!$file || !$file->isValid()) {
                       continue;
                   }

                   $ext = GeneralHelper::findExtension($file->getClientOriginalName());
                   if (in_array($ext, $this->allowed_array)) {
                       $path = public_path("files/products/" . $product['slug']);
                       // Klasör yoksa oluştur
                       if (!file_exists($path)) {
                           mkdir($path, 0755, true);
                       }
                       $filename =  rand(1000,99999). "_" . date('YmdHis') . "." . GeneralHelper::findExtension($file->getClientOriginalName());
                       $file->move($path, $filename);

                       $path = public_path("files/products/" . $product['slug'] . "/" . $filename);

                       $resizedImage = Image::make($path)->resize(200, null, function ($constraint) {
                           $constraint->aspectRatio();
                       });

                       $resizedImage->save(public_path("files/products/" . $product['slug'] . "/200".$filename));
                       $image200 ="200".$filename;

                       $resizedImage = Image::make($path)->resize(50, null, function ($constraint) {
                           $constraint->aspectRatio();
                       });

                       $resizedImage->save(public_path("files/products/" . $product['slug'] . "/50".$filename));
                       $image50 ="50".$filename;

                       ProductImage::create([
                           'product_id'=>$product['id'],
                           'image'=>$filename,
                           'image200'=> $image200,
                           'image50'=> $image50,
                           'rank'=>$currentRank
                       ]);
                       $currentRank++;
                   }
               }
           }
       }


       public function deleteProduct(Product $product){
           $dir = 'files/products/'.$product->slug."/";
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
           ProductImage::where('product_id','=',$product->id)->delete();
          }

       }
}
