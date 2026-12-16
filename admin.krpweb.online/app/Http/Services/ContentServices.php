<?php

namespace App\Http\Services;
use App\Http\Middleware\TrustProxies;
use App\Models\Post;
use App\Models\Type;
use App\Enums\Languages;

//use Intervention\Image\Facades\Image;
use Illuminate\Http\Request;
use App\Http\Controllers\Helpers\GeneralHelper;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Intervention\Image\Facades\Image;
use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;
class ContentServices
{
    private $allowed_array = ['jpg', 'jpeg','png','gif','svg'];

    public function resizeArray(Type $type){
        $resizeFields = $type->relationLoaded('resizeFields')
        ? $type->resizeFields
        : $type->resizeFields()->get();

    return $resizeFields
        ->map(fn ($field) => [(int) $field->width, (int) $field->height])
        ->toArray();
    }

    /**
     * Post resimlerini IMAGE_SERVER'a yükler (Sender)
     * Tüm dosyaları tek bir POST isteğiyle gönderir
     * 
     * @param Request $request
     * @return array Başarılı yüklenen dosyalar
     */
    public function uploadPostImage(Request $request,$postId)
    {
        // Request'ten parametreleri al
        $customerId = $request->input('customer_id');
        $websiteId = $request->input('website_id');
        
        // Eğer customer_id veya website_id yoksa, post'tan al
        if (!$customerId || !$websiteId) {
            $post = \App\Models\Post::find($postId);
            if ($post) {
                if (!$customerId) {
                    $customerId = $post->customer_id;
                }
                if (!$websiteId) {
                    $websiteId = $post->website_id;
                }
            }
        }
        
        // Dosya kontrolü - images[] array olarak geliyor
        if (!$request->hasFile('images')) {
            return ['error' => 'Dosya bulunamadı'];
        }
        
        $files = $request->file('images');
        if (!is_array($files)) {
            $files = [$files];
        }
        
        if (empty($files)) {
            return ['error' => 'Dosya bulunamadı'];
        }
        
        // IMAGE_SERVER - env'den al
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
        
        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (!$imageServerToken) {
            return ['error' => 'IMAGE_SERVER_TOKEN not ready'];
        }
        
        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');
        $uploadUrl = $imageServer . '/api/upload';
        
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
            $response = $httpRequest 
            ->post($uploadUrl, [
                'customer_id' => $customerId,
                'website_id' => $websiteId,
                'user_id' => auth()->check() ? auth()->user()->id : 0,
                'post_id' => $postId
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
                return [
                    'success' => true,
                    'uploaded' => $responseData['uploaded'] ?? [],
                    'message' => $responseData['message'] ?? 'Dosyalar başarıyla yüklendi'
                ];
            } else {
                $errorMessage = $responseData['error'] ?? 'Bilinmeyen hata';
                return ['error' => $errorMessage];
            }
            
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Tek bir resim dosyasını IMAGE_SERVER'a yükler ve Media kaydı oluşturur
     * Post'un image, second_image gibi kolonlarına Media ID yazılır
     * 
     * @param Request $request
     * @param string $fieldName Field adı (image, second_image, vb.)
     * @param Type $type Content type
     * @return int|null Media ID veya null
     */
    public function create_image(Request $request, $fieldName ,$postId=0)
    {
      //  appSysLog($fieldName ."---".$postId, 'create_image çağrıldı', $request->all(), true);
        // Dosya kontrolü
        if (!$request->hasFile($fieldName)) {
            return null;
        }
        
        $file = $request->file($fieldName);
        if (!$file || !$file->isValid()) {
            return null;
        }
        
        // Post bilgilerini al
        if(!$postId){
        $postId = $request->input('id'); // Update durumunda
        }
        $customerId = $request->input('customer_id');
        $websiteId = $request->input('website_id');
        $userId = $request->input('user_id');
        
        // Eğer user_id request'te yoksa auth'dan al
        if (!$userId && auth()->check()) {
            $userId = auth()->user()->id;
        }
        
        // Eğer post_id yoksa ve post oluşturuluyorsa, customer ve website'den al
        if (!$customerId && $postId) {
            $post = \App\Models\Post::find($postId);
            if ($post) {
                $customerId = $post->customer_id;
                $websiteId = $post->website_id;
            }
        }
        
        // IMAGE_SERVER - env'den al
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
        
        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (!$imageServerToken) {
            \Illuminate\Support\Facades\Log::error('create_image: IMAGE_SERVER_TOKEN not ready');
            return null;
        }
        
        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');
        
        $uploadUrl = $imageServer . '/api/upload';
        
        try {
            // Http request'i başlat
            $httpRequest = Http::withHeaders([
                'x-api-token' => $imageServerToken
            ])->asMultipart();
            
            // Dosyayı ekle
            $httpRequest = $httpRequest->attach('files[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName());
            
            // POST parametrelerini ekle
            $response = $httpRequest->post($uploadUrl, [
                'customer_id' => $customerId,
                'website_id' => $websiteId,
                'user_id' => $userId ?: (auth()->check() ? auth()->user()->id : 0),
                'post_id' => $postId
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
                return null;
            }
            
            $responseData = $response->json();
            if (!$responseData) {
                \Illuminate\Support\Facades\Log::error('create_image: IMAGE_SERVER geçersiz response');
                return null;
            }
            
            if (isset($responseData['success']) && $responseData['success'] && isset($responseData['uploaded']) && !empty($responseData['uploaded'])) {
                // İlk yüklenen dosyanın bilgilerini al
                $uploadedFile = $responseData['uploaded'][0];
                
                // Image server'da Media kaydı zaten oluşturuldu, sadece ID'sini al
                // Local server'da yeniden Media kaydı oluşturmaya gerek yok
                $mediaId = $uploadedFile['id'] ?? null;
                
                if ($mediaId) {
                    appSysLog('info', 'create_image: Image server\'dan Media ID alındı', 
                    ['media_id' => $mediaId, 'uploaded_file' => $uploadedFile], true);
                    return $mediaId;
                } else {
                    \Illuminate\Support\Facades\Log::error('create_image: Image server response\'unda Media ID bulunamadı', [
                        'uploaded_file' => $uploadedFile
                    ]);
                    return null;
                }
            } else {
                $errorMessage = $responseData['error'] ?? 'Bilinmeyen hata';
                \Illuminate\Support\Facades\Log::error('create_image: Upload başarısız', [
                    'error' => $errorMessage,
                    'field' => $fieldName
                ]);
                return null;
            }
            
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('create_image exception', [
                'error' => $e->getMessage(),
                'field' => $fieldName,
                'trace' => $e->getTraceAsString()
            ]);
            return null;
        }
    }
    
    /**
     * Banner resimlerini IMAGE_SERVER'a yükler (Sender)
     * Her iki banner'ı tek bir POST isteğiyle gönderir
     * 
     * @param Request $request
     * @param int $customerId Customer ID
     * @param int $websiteId Website ID
     * @param int|null $oldUnderConstructionBannerId Eski under_construction banner ID'si
     * @param int|null $oldSuspendBannerId Eski suspend banner ID'si
     * @return array Başarılı yüklenen dosya bilgisi
     */
    public function uploadBannerImages(Request $request, $customerId, $websiteId, $oldUnderConstructionBannerId = null, $oldSuspendBannerId = null)
    {
        $underConstructionFile = $request->file('under_construction_banner');
        $suspendFile = $request->file('suspend_banner');
        
        // En az bir dosya olmalı
        if (!$underConstructionFile && !$suspendFile) {
            return ['error' => 'Dosya bulunamadı'];
        }
        
        // IMAGE_SERVER - env'den al
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
        
        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (!$imageServerToken) {
            return ['error' => 'IMAGE_SERVER_TOKEN not ready'];
        }
        
        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');
        $uploadUrl = $imageServer . '/api/site-status-upload';
        
        // HTTP POST isteği gönder - post_images.blade.php'deki gibi
        try {
            $httpRequest = Http::withHeaders([
                'x-api-token' => $imageServerToken
            ])->asMultipart();
            
            $postData = [
                'customer_id' => $customerId,
                'website_id' => $websiteId,
                'user_id' => auth()->check() ? auth()->user()->id : 0
            ];
            
            // Under construction banner ekle
            if ($underConstructionFile && $underConstructionFile->isValid()) {
                $httpRequest = $httpRequest->attach(
                    'under_construction_file',
                    file_get_contents($underConstructionFile->getRealPath()),
                    $underConstructionFile->getClientOriginalName()
                );
                if ($oldUnderConstructionBannerId) {
                    $postData['old_under_construction_banner_id'] = $oldUnderConstructionBannerId;
                }
            }
            
            // Suspend banner ekle
            if ($suspendFile && $suspendFile->isValid()) {
                $httpRequest = $httpRequest->attach(
                    'suspend_file',
                    file_get_contents($suspendFile->getRealPath()),
                    $suspendFile->getClientOriginalName()
                );
                if ($oldSuspendBannerId) {
                    $postData['old_suspend_banner_id'] = $oldSuspendBannerId;
                }
            }
            
            $response = $httpRequest->post($uploadUrl, $postData);
            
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
                return [
                    'success' => true,
                    'under_construction_banner' => $responseData['under_construction_banner'] ?? null,
                    'suspend_banner' => $responseData['suspend_banner'] ?? null
                ];
            } else {
                $errorMessage = $responseData['error'] ?? 'Bilinmeyen hata';
                return ['error' => $errorMessage];
            }
            
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Yerel JPG/PNG dosyasını IMAGE_SERVER /api/upload ile gönderir (post görseli / video küçük resmi).
     */
    public function uploadLocalImageFileToImageServer(
        string $absolutePath,
        string $clientOriginalName,
        int $postId,
        int $customerId,
        int $websiteId,
        int $userId
    ): ?int {
        if (! is_readable($absolutePath)) {
            \Illuminate\Support\Facades\Log::error('uploadLocalImageFileToImageServer: dosya okunamıyor', ['path' => $absolutePath]);

            return null;
        }

        $imageServer = rtrim((string) (config('app.image_server') ?: env('IMAGE_SERVER')), '/');
        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (! $imageServerToken) {
            \Illuminate\Support\Facades\Log::error('uploadLocalImageFileToImageServer: IMAGE_SERVER_TOKEN yok');

            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-api-token' => $imageServerToken,
            ])->asMultipart()
                ->attach('files[]', file_get_contents($absolutePath), $clientOriginalName)
                ->post($imageServer.'/api/upload', [
                    'customer_id' => $customerId,
                    'website_id' => $websiteId,
                    'user_id' => $userId,
                    'post_id' => $postId,
                ]);

            if (! $response->successful()) {
                \Illuminate\Support\Facades\Log::error('uploadLocalImageFileToImageServer HTTP hata', ['status' => $response->status(), 'body' => $response->body()]);

                return null;
            }
            $responseData = $response->json();
            if (! $responseData || empty($responseData['success']) || empty($responseData['uploaded'][0]['id'])) {
                return null;
            }

            return (int) $responseData['uploaded'][0]['id'];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('uploadLocalImageFileToImageServer exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * Yerel FLV dosyasını IMAGE_SERVER /api/video-upload ile gönderir (simülasyon yanıtı).
     */
    public function uploadLocalVideoFlvToImageServer(
        string $absolutePath,
        string $clientOriginalName,
        int $postId,
        int $customerId,
        int $websiteId,
        int $userId
    ): ?int {
        if (! is_readable($absolutePath)) {
            \Illuminate\Support\Facades\Log::error('uploadLocalVideoFlvToImageServer: dosya okunamıyor', ['path' => $absolutePath]);

            return null;
        }

        $imageServer = rtrim((string) (config('app.image_server') ?: env('IMAGE_SERVER')), '/');
        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (! $imageServerToken) {
            return null;
        }

        try {
            $response = Http::withHeaders([
                'x-api-token' => $imageServerToken,
            ])->asMultipart()
                ->attach('file', file_get_contents($absolutePath), $clientOriginalName)
                ->post($imageServer.'/api/video-upload', [
                    'customer_id' => $customerId,
                    'website_id' => $websiteId,
                    'user_id' => $userId,
                    'post_id' => $postId,
                ]);

            if (! $response->successful()) {
                \Illuminate\Support\Facades\Log::error('uploadLocalVideoFlvToImageServer HTTP hata', ['status' => $response->status(), 'body' => $response->body()]);

                return null;
            }
            $responseData = $response->json();
            if (! $responseData || empty($responseData['success']) || empty($responseData['uploaded'][0]['id'])) {
                return null;
            }

            return (int) $responseData['uploaded'][0]['id'];
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('uploadLocalVideoFlvToImageServer exception', ['message' => $e->getMessage()]);

            return null;
        }
    }

    /**
     * IMAGE_SERVER video silme simülasyonu (DELETE /api/delete-video/{id}).
     */
    public function deleteRemoteVideoOnImageServer(int $videoMediaId): bool
    {
        $imageServer = rtrim((string) (config('app.image_server') ?: env('IMAGE_SERVER')), '/');
        $token = env('IMAGE_SERVER_TOKEN');
        if (! $token) {
            return false;
        }
        try {
            $response = Http::withHeaders(['x-api-token' => $token])
                ->delete($imageServer.'/api/delete-video/'.$videoMediaId);

            return $response->successful();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('deleteRemoteVideoOnImageServer', ['message' => $e->getMessage()]);

            return false;
        }
    }
}

