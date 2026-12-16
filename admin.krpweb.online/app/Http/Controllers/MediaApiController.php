<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Media;
use App\Models\ProductMedia;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use App\Models\User;
use App\Models\Product;
class MediaApiController extends Controller
{
    /**
     * Dosya yükleme endpoint'i (Receiver)
     * POST /api/upload
     * IMAGE_SERVER üzerinde çalışır
     */
    public function upload(Request $request)
    {

     // appSysLog('receied data', 'upload çağrıldı', $request->all(), true);
        try {
            // x-api-token kontrolü
            $token = $request->header('x-api-token');
            $expectedToken = env('IMAGE_SERVER_TOKEN');

            if (!$token || $token !== $expectedToken) {
                return response()->json([
                    'success' => false,
                    'error' => 'x-api-token not ready or invalid'
                ], 401);
            }

            // Dosya kontrolü - files[] array olarak geliyor
            $files = [];

            // Önce tüm dosyaları al
            $allFiles = $request->allFiles();

            // files[] array'ini kontrol et
            if (isset($allFiles['files']) && is_array($allFiles['files'])) {
                $files = $allFiles['files'];
            } elseif (isset($allFiles['files']) && !is_array($allFiles['files'])) {
                $files = [$allFiles['files']];
            } elseif ($request->hasFile('file')) {
                $files = [$request->file('file')];
            }

            // Geçerli dosyaları filtrele
            $files = array_filter($files, function($file) {
                return $file && $file->isValid();
            });

            if (empty($files)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Dosya bulunamadı'
                ], 400);
            }

            // Parametreler - integer'a çevir
            $customerId = (int) $request->input('customer_id');
            $websiteId = (int) $request->input('website_id');
            $postId = (int) $request->input('post_id');
            $userId = (int) $request->input('user_id', 0);

            // user_id = 0 ise, geçerli bir user_id bul (foreign key constraint için)
            if ($userId <= 0) {
                // İlk admin user'ı bul veya ilk user'ı kullan
                $defaultUser = User::where('role_id', 1)->first(); // Admin role_id = 1
                if (!$defaultUser) {
                    $defaultUser = User::first(); // İlk user'ı kullan
                }
                if ($defaultUser) {
                    $userId = $defaultUser->id;
                } else {
                    // Hiç user yoksa hata ver
                    return response()->json([
                        'success' => false,
                        'error' => 'user_id geçerli değil ve sistemde kullanıcı bulunamadı'
                    ], 400);
                }
            }

            // Path'i oluştur - customer_id ve website_id'den
            $path = null;

            if ($customerId && $websiteId) {
                // Customer ve Website bilgilerini DB'den al
                $customer = \App\Models\Customer::find($customerId);
                $website = \App\Models\WebSite::find($websiteId);

                if ($customer && $website) {
                    $customerSlug = $customer->slug ?? \Illuminate\Support\Str::slug($customer->name ?? 'default');
                    $domainSlug = \Illuminate\Support\Str::slug($website->domain ?? 'default');
                    $path = 'customers/' . $customerSlug . '/' . $domainSlug;
                }
            } elseif ($userId) {
                // User avatar için
                $path = 'users';
            }

            if (!$path) {
                return response()->json([
                    'success' => false,
                    'error' => 'customer_id ve website_id veya user_id gerekli'
                ], 400);
            }

            // Post name slug'ı al
            $postNameSlug = 'post';
            if ($postId) {
                $post = \App\Models\Post::find($postId);
                if ($post && $post->type) {
                    $postNameSlug = \Illuminate\Support\Str::slug($post->type->name ?? 'post');
                }
            } else {
                // Category için slug
                $categoryId = (int) $request->input('category_id');
                if ($categoryId) {
                    $category = \App\Models\Category::find($categoryId);
                    if ($category) {
                        $postNameSlug = 'category';
                    }
                }
            }

            // Storage path'i oluştur
            $storagePath = 'public/' . $path;
            $fullPath = storage_path('app/' . $storagePath);

            // Klasörü oluştur (yoksa)
            if (!file_exists($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            $uploadedMedia = [];
            // Count değerini hesapla - sadece post_id varsa
            $count = 1;
            if ($postId) {
                $count = Media::where('post_id', $postId)->count() + 1;
            }
            // Her dosya için işlem yap
            foreach ($files as $file) {
                if (!$file || !$file->isValid()) {
                    continue;
                }

                // Dosya adını oluştur
                $ext = strtolower($file->getClientOriginalExtension());
                $randomNumber = rand(10000000, 99999999);
                $filename = $postNameSlug . '_' . $randomNumber . '.' . $ext;

                // Dosyayı kaydet
                $file->storeAs($path, $filename, 'public');
                $filePath = $storagePath . '/' . $filename;

                // Thumbnail oluştur (SVG değilse)
                if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    try {
                        $imagePath = storage_path('app/' . $filePath);
                        if (file_exists($imagePath)) {
                            $resizedImage = Image::make($imagePath)->resize(200, null, function ($constraint) {
                                $constraint->aspectRatio();
                            });
                            $resizedFilename = '200' . $filename;
                            $resizedPath = storage_path('app/' . $storagePath . '/' . $resizedFilename);
                            $resizedImage->save($resizedPath);
                        }
                    } catch (\Exception $e) {
                        // Thumbnail oluşturma hatası sessizce göz ardı edilir
                    }
                }

                // Media kaydı oluştur
                try {
                    $mediaData = [
                        'user_id' => $userId, // Artık her zaman geçerli bir user_id
                        'path' => $filePath,
                        'name' => $filename,
                        'mime_type' => $file->getMimeType(),
                        'size' => $file->getSize(),
                        'customer_id' => $customerId ?:0,
                        'website_id' => $websiteId ?: 0,
                        'count' => $count, // Count değerini ayarla
                    ];

                    // post_id sadece varsa ekle (null veya 0 ise ekleme)
                    if ($postId) {
                        $mediaData['post_id'] = $postId;
                    }

                    $media = Media::create($mediaData);
                    if(!empty($media)){
                        $count++; // Sonraki dosya için count'u artır
                    }

                    // appSysLog('info-media'.$media->id."::".$media->post_id,
                    // 'upload: Media kaydı oluşturuldu', $media,true);

                    $uploadedMedia[] = $media;

                } catch (\Exception $mediaException) {
                    appSysLog('error', 'Media kaydı oluşturma hatası', [
                        'error' => $mediaException->getMessage(),
                        'file' => $mediaException->getFile(),
                        'line' => $mediaException->getLine(),

                    ], true);
                    // Media kaydı oluşturma hatası sessizce göz ardı edilir
                }
            }


            if (empty($uploadedMedia)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Hiçbir dosya yüklenemedi'
                ], 400);
            }

            return response()->json([
                'success' => true,
                'uploaded' => $uploadedMedia,

                'message' => count($uploadedMedia) . ' dosya başarıyla yüklendi'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Site status banner upload endpoint'i
     * POST /api/site-status-upload
     * IMAGE_SERVER üzerinde çalışır
     */
    public function siteStatusUpload(Request $request)
    {
      //  appSysLog('info', 'siteStatusUpload çağrıldı', $request->all(), true);
        try {
            // x-api-token kontrolü
            $token = $request->header('x-api-token');
            // Header array olarak gelebilir, string'e çevir
            if (is_array($token)) {
                $token = !empty($token) ? $token[0] : null;
            }
            $expectedToken = env('IMAGE_SERVER_TOKEN');

            if (!$token || $token !== $expectedToken) {
                return response()->json([
                    'success' => false,
                    'error' => 'x-api-token not ready or invalid'
                ], 401);
            }

            // Parametreler - integer'a çevir
            $customerId = (int) $request->input('customer_id');
            $websiteId = (int) $request->input('website_id');
            $userId = (int) $request->input('user_id', 0);
            $oldUnderConstructionBannerId = $request->input('old_under_construction_banner_id');
            $oldSuspendBannerId = $request->input('old_suspend_banner_id');

            if (!$customerId || !$websiteId) {
                return response()->json([
                    'success' => false,
                    'error' => 'customer_id ve website_id gerekli'
                ], 400);
            }

            // Customer ve Website bilgilerini DB'den al
            $customer = \App\Models\Customer::find($customerId);
            $website = \App\Models\WebSite::find($websiteId);

            if (!$customer || !$website) {
                return response()->json([
                    'success' => false,
                    'error' => 'Customer veya Website bulunamadı'
                ], 400);
            }

            // Path'i oluştur
            $customerSlug = $customer->slug ?? \Illuminate\Support\Str::slug($customer->name ?? 'default');
            $domainSlug = \Illuminate\Support\Str::slug($website->domain ?? 'default');
            $path = 'customers/' . $customerSlug . '/' . $domainSlug;
            $storagePath = 'public/' . $path;
            $fullPath = storage_path('app/' . $storagePath);

            // Klasörü oluştur (yoksa)
            if (!file_exists($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            $responseData = [
                'success' => true,
                'under_construction_banner' => null,
                'suspend_banner' => null
            ];

            // Under construction banner işleme
            if ($request->hasFile('under_construction_file')) {
                $file = $request->file('under_construction_file');
                if ($file && $file->isValid()) {
                    // Eski banner'ı sil (varsa)
                    if ($oldUnderConstructionBannerId) {
                        try {
                            $oldMedia = Media::find($oldUnderConstructionBannerId);
                            if ($oldMedia) {
                                $filePath = str_replace('public/', '', $oldMedia->path);
                                Storage::disk('public')->delete($filePath);

                                $pathParts = explode('/', $filePath);
                                $filename = end($pathParts);
                                $directory = implode('/', array_slice($pathParts, 0, -1));
                                $thumbnailPath = $directory . '/200' . $filename;
                                Storage::disk('public')->delete($thumbnailPath);

                                $oldMedia->delete();
                            }
                        } catch (\Exception $e) {
                            // Eski banner silme hatası sessizce göz ardı edilir
                        }
                    }

                    // Dosya adını oluştur
                    $ext = strtolower($file->getClientOriginalExtension());
                    $randomNumber = rand(10000000, 99999999);
                    $filename = $domainSlug . '_banner_under_construction_' . date('YmdHis') . '_' . $randomNumber . '.' . $ext;

                    // Dosyayı kaydet
                    $file->storeAs($path, $filename, 'public');
                    $filePath = $storagePath . '/' . $filename;

                    // Thumbnail oluştur
                    if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                        try {
                            $imagePath = storage_path('app/' . $filePath);
                            if (file_exists($imagePath)) {
                                $resizedImage = Image::make($imagePath)->resize(200, null, function ($constraint) {
                                    $constraint->aspectRatio();
                                });
                                $resizedFilename = '200' . $filename;
                                $resizedPath = storage_path('app/' . $storagePath . '/' . $resizedFilename);
                                $resizedImage->save($resizedPath);
                            }
                        } catch (\Exception $e) {
                            // Thumbnail oluşturma hatası sessizce göz ardı edilir
                        }
                    }

                    // Media kaydı oluştur
                    try {
                        $media = Media::create([
                            'user_id' => $userId ?: 8,
                            'path' => $filePath,
                            'name' => $filename,
                            'mime_type' => $file->getMimeType(),
                            'size' => $file->getSize(),
                            'customer_id' => $customerId,
                            'website_id' => $websiteId,
                            'post_id' => 0,
                        ]);
                        $responseData['under_construction_banner'] = $media->id;
                   //     appSysLog('info', 'Under construction banner Media kaydı oluşturuldu', ['media_id' => $media->id, 'filePath' => $filePath], true);
                    } catch (\Exception $e) {
                        appSysLog('error', 'Under construction banner Media kaydı oluşturma hatası', [
                            'error' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'filePath' => $filePath,
                            'userId' => $userId,
                            'customerId' => $customerId,
                            'websiteId' => $websiteId
                        ], true);
                        // Hata oluştu ama devam et
                    }
                }
            }

            // Suspend banner işleme
            if ($request->hasFile('suspend_file')) {
                $file = $request->file('suspend_file');
                if ($file && $file->isValid()) {
                    // Eski banner'ı sil (varsa)
                    if ($oldSuspendBannerId) {
                        try {
                            $oldMedia = Media::find($oldSuspendBannerId);
                            if ($oldMedia) {
                                $filePath = str_replace('public/', '', $oldMedia->path);
                                Storage::disk('public')->delete($filePath);

                                $pathParts = explode('/', $filePath);
                                $filename = end($pathParts);
                                $directory = implode('/', array_slice($pathParts, 0, -1));
                                $thumbnailPath = $directory . '/200' . $filename;
                                Storage::disk('public')->delete($thumbnailPath);

                                $oldMedia->delete();
                            }
                        } catch (\Exception $e) {
                            // Eski banner silme hatası sessizce göz ardı edilir
                        }
                    }

                    // Dosya adını oluştur
                    $ext = strtolower($file->getClientOriginalExtension());
                    $randomNumber = rand(10000000, 99999999);
                    $filename = $domainSlug . '_banner_suspend_' . date('YmdHis') . '_' . $randomNumber . '.' . $ext;

                    // Dosyayı kaydet
                    $file->storeAs($path, $filename, 'public');
                    $filePath = $storagePath . '/' . $filename;

                    // Thumbnail oluştur
                    if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                        try {
                            $imagePath = storage_path('app/' . $filePath);
                            if (file_exists($imagePath)) {
                                $resizedImage = Image::make($imagePath)->resize(200, null, function ($constraint) {
                                    $constraint->aspectRatio();
                                });
                                $resizedFilename = '200' . $filename;
                                $resizedPath = storage_path('app/' . $storagePath . '/' . $resizedFilename);
                                $resizedImage->save($resizedPath);
                            }
                        } catch (\Exception $e) {
                            // Thumbnail oluşturma hatası sessizce göz ardı edilir
                        }
                    }

                    // Media kaydı oluştur
                    try {
                        $media = Media::create([
                            'user_id' => $userId ?: 8,
                            'path' => $filePath,
                            'name' => $filename,
                            'mime_type' => $file->getMimeType(),
                            'size' => $file->getSize(),
                            'customer_id' => $customerId,
                            'website_id' => $websiteId,
                            'post_id' => 0,
                        ]);
                        $responseData['suspend_banner'] = $media->id;
                    //  appSysLog('info', 'Suspend banner Media kaydı oluşturuldu', ['media_id' => $media->id, 'filePath' => $filePath], true);
                    } catch (\Exception $e) {
                        appSysLog('error', 'Suspend banner Media kaydı oluşturma hatası', [
                            'error' => $e->getMessage(),
                            'file' => $e->getFile(),
                            'line' => $e->getLine(),
                            'filePath' => $filePath,
                            'userId' => $userId,
                            'customerId' => $customerId,
                            'websiteId' => $websiteId
                        ], true);
                        // Hata oluştu ama devam et
                    }
                }
            }

            // En az bir dosya işlendi mi kontrol et
            if ($responseData['under_construction_banner'] === null && $responseData['suspend_banner'] === null) {
                appSysLog('error', 'Hiçbir banner Media kaydı oluşturulamadı', $responseData, true);
                return response()->json([
                    'success' => false,
                    'error' => 'Dosya bulunamadı veya Media kaydı oluşturulamadı'
                ], 400);
            }

           // appSysLog('info', 'siteStatusUpload başarılı', $responseData, true);

            return response()->json($responseData, 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Dosya silme endpoint'i
     * DELETE /api/delete
     */
    public function delete($id, Request $request)
    {
        try {
            // x-api-token kontrolü
            $token = $request->header('x-api-token');
            $expectedToken = env('IMAGE_SERVER_TOKEN');

            if (!$token || $token !== $expectedToken) {
                return response()->json([
                    'success' => false,
                    'error' => 'x-api-token not ready or invalid'
                ], 401);
            }

            // Media kaydını id ile bul
            $media = Media::find($id);

            if (!$media) {
                return response()->json([
                    'success' => false,
                    'error' => 'Media kaydı bulunamadı'
                ], 404);
            }

            // Fiziksel dosyayı sil
            $filePath = str_replace('public/', '', $media->path);
            Storage::disk('public')->delete($filePath);

            // Thumbnail'i sil
            $pathParts = explode('/', $filePath);
            $filename = end($pathParts);
            $directory = implode('/', array_slice($pathParts, 0, -1));
            $thumbnailPath = $directory . '/200' . $filename;
            Storage::disk('public')->delete($thumbnailPath);

            // Count güncellemesi: Silinen media'nın count değerinden büyük veya eşit olan tüm kayıtların count'unu 1 azalt
            $deletedCount = $media->count;
            $postId = $media->post_id;

            // Media kaydını sil
            $media->delete();

            // Count güncellemesi
            if ($postId && $deletedCount) {
                Media::where('post_id','<>', $postId)
                    ->where('count', '>=', $deletedCount)
                    ->where('customer_id', '=', $media->customer_id)
                    ->where('website_id', '=', $media->website_id)
                    ->decrement('count', 1);
            }

            return response()->json([
                'success' => true,
                'message' => 'Dosya başarıyla silindi'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Dosya görüntüleme endpoint'i
     * GET /api/get-file/{id}
     * IMAGE_SERVER üzerinde çalışır
     */
    public function getFile($id)
    {
        try {
            $media = Media::findOrFail($id);

            // Orijinal resmi mi yoksa thumbnail mi gösterilecek?
            $showOriginal = request()->get('original', false);

            if ($showOriginal) {
                // Orijinal resmi göster
                $filePath = storage_path('app/' . $media->path);
            } else {
                // Resize edilmiş dosyayı göster (200px)
                $path = $media->path;
                $pathParts = explode('/', $path);
                $filename = end($pathParts);
                $directory = implode('/', array_slice($pathParts, 0, -1));
                $resizedPath = $directory . '/200' . $filename;

                // Eğer resize edilmiş dosya yoksa orijinal dosyayı göster
                $filePath = storage_path('app/' . $resizedPath);
                if (!file_exists($filePath)) {
                    $filePath = storage_path('app/' . $path);
                }
            }

            if (!file_exists($filePath)) {
                abort(404, 'Dosya bulunamadı');
            }

            return response()->file($filePath);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Admin avatar yükleme endpoint'i (Receiver)
     * POST /api/admin-avatar-upload
     * IMAGE_SERVER üzerinde çalışır
     * Path: app/public/customers/{customer->slug}
     */
    public function adminAvatarUpload(Request $request)
    {
  //      appSysLog('info', 'adminAvatarUpload çağrıldı', $request->all(), true);
        try {
            // x-api-token kontrolü
            $token = $request->header('x-api-token');
            $expectedToken = env('IMAGE_SERVER_TOKEN');



            if (!$token || $token !== $expectedToken) {
                appSysLog('error', 'adminAvatarUpload token hatası', [
                    'token_received' => $token,
                    'token_expected' => $expectedToken,
                ], true);
                return response()->json([
                    'success' => false,
                    'error' => 'x-api-token not ready or invalid'
                ], 401);
            }

            // Dosya kontrolü
            if (!$request->hasFile('file')) {
                return response()->json([
                    'success' => false,
                    'error' => 'Dosya bulunamadı'
                ], 400);
            }

            $file = $request->file('file');
            if (!$file->isValid()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Geçersiz dosya'
                ], 400);
            }

            // Parametreler
            $userId = (int) $request->input('user_id', 0);
            $customerId = (int) $request->input('customer_id', 0);

            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'error' => 'user_id gerekli'
                ], 400);
            }

            // User image server DB'de olmayabilir (admin projesi farklı DB kullanıyorsa) - yine de yüklemeyi kabul et
            $user = User::with('customer')->find($userId);
            $customer = null;
            if ($customerId) {
                $customer = \App\Models\Customer::find($customerId);
            }
            if ($user) {
                if (!$customer && $user->customer_id) {
                    $customer = $user->customer;
                }
            }

            // Path: customer varsa customers/{slug}, yoksa customers/default
            if ($customer && $customer->slug) {
                $path = 'customers/' . $customer->slug;
            } else {
                $path = 'customers/default';
            }

            // Dosya adı: user varsa name'den, yoksa avatar_{user_id}_{timestamp}
            $ext = strtolower($file->getClientOriginalExtension());
            $filename = $user
                ? \Illuminate\Support\Str::slug($user->name ?? 'admin') . '_' . date('YmdHis') . '.' . $ext
                : 'avatar_' . $userId . '_' . date('YmdHis') . '.' . $ext;

            // Storage path'i oluştur
            $storagePath = 'public/' . $path;
            $fullPath = storage_path('app/' . $storagePath);

            // Klasörü oluştur (yoksa)
            if (!file_exists($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            // Dosyayı kaydet
            $file->storeAs($path, $filename, 'public');
            $filePath = $storagePath . '/' . $filename;

            // Thumbnail oluştur (SVG değilse)
            if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                try {
                    $imagePath = storage_path('app/' . $filePath);
                    if (file_exists($imagePath)) {
                        $resizedImage = Image::make($imagePath)->resize(200, null, function ($constraint) {
                            $constraint->aspectRatio();
                        });
                        $resizedFilename = '200' . $filename;
                        $resizedPath = storage_path('app/' . $storagePath . '/' . $resizedFilename);
                        $resizedImage->save($resizedPath);
                    }
                } catch (\Exception $e) {
                    // Thumbnail oluşturma hatası sessizce göz ardı edilir
                }
            }

            // Media kaydı oluştur (image server'da user yoksa user_id için ilk kullanıcı kullanılır - FK için)
            $mediaUserId = $userId;
            if (!$user && $userId) {
                $firstUser = User::orderBy('id')->first();
                $mediaUserId = $firstUser ? (int) $firstUser->id : 0;
            }
            $mediaData = [
                'user_id' => $mediaUserId,
                'path' => $filePath,
                'name' => $filename,
                'mime_type' => $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'customer_id' => $customer ? (int) $customer->id : 0,
                'website_id' => 0,
                'post_id' => 0,
                'count' => 0,
            ];

            appSysLog('info', 'adminAvatarUpload - Media kaydı oluşturuluyor', [
                'media_data' => $mediaData,
            ], true);

            $media = Media::create($mediaData);

            return response()->json([
                'success' => true,
                'path' => $filePath,
                'media' => [
                    'id' => $media->id,
                    'path' => $filePath,
                    'name' => $filename,
                ],
                'message' => 'Admin avatar başarıyla yüklendi'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * User (front/user) avatar yükleme endpoint'i (Receiver)
     * POST /api/user-avatar-upload
     * IMAGE_SERVER üzerinde çalışır. Dosyalar storage/app/public/users klasörüne kaydedilir.
     */
    public function userAvatarUpload(Request $request)
    {
        try {
            $token = $request->header('x-api-token');
            $expectedToken = env('IMAGE_SERVER_TOKEN');

            if (!$token || $token !== $expectedToken) {
                return response()->json([
                    'success' => false,
                    'error' => 'x-api-token not ready or invalid'
                ], 401);
            }

            if (!$request->hasFile('file')) {
                return response()->json([
                    'success' => false,
                    'error' => 'Dosya bulunamadı'
                ], 400);
            }

            $file = $request->file('file');
            if (!$file->isValid()) {
                return response()->json([
                    'success' => false,
                    'error' => 'Geçersiz dosya'
                ], 400);
            }

            $userId = (int) $request->input('user_id', 0);
            $customerId = (int) $request->input('customer_id', 0);
            $websiteId = (int) $request->input('website_id', 0);

            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'error' => 'user_id gerekli'
                ], 400);
            }

            // Path sabit: storage/app/public/users
            $path = 'users';
            $storagePath = 'public/' . $path;
            $fullPath = storage_path('app/' . $storagePath);

            if (!file_exists($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            $ext = strtolower($file->getClientOriginalExtension());
            $requestFilename = $request->input('filename');
            $filename = $requestFilename && preg_match('/\.' . preg_quote($ext, '/') . '$/i', $requestFilename)
                ? $requestFilename
                : \Illuminate\Support\Str::slug($requestFilename ?: 'user') . '_' . date('YmdHis') . '.' . $ext;

            $file->storeAs($path, $filename, 'public');
            $filePath = $storagePath . '/' . $filename;

            // Thumbnail (200px) - image server storage/app/public/users içinde
            if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                try {
                    $imagePath = storage_path('app/' . $filePath);
                    if (file_exists($imagePath)) {
                        $resizedImage = Image::make($imagePath)->resize(200, null, function ($constraint) {
                            $constraint->aspectRatio();
                        });
                        $resizedFilename = '200' . $filename;
                        $resizedPath = storage_path('app/' . $storagePath . '/' . $resizedFilename);
                        $resizedImage->save($resizedPath);
                    }
                } catch (\Exception $e) {
                    // Thumbnail hatası devam et
                }
            }

            $mediaData = [
                'user_id' => $userId,
                'path' => $filePath,
                'name' => $filename,
                'mime_type' => $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'customer_id' => $customerId,
                'website_id' => $websiteId,
                'post_id' => 0,
                'count' => 0,
            ];

            $media = Media::create($mediaData);

            $mediaArray = [
                'id' => $media->id,
                'path' => $filePath,
                'name' => $filename,
            ];

            return response()->json([
                'success' => true,
                'path' => $filePath,
                'media' => $mediaArray,
                'uploaded' => [$mediaArray],
                'message' => 'User avatar başarıyla yüklendi'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Product dosya yükleme endpoint'i (Receiver)
     * POST /api/product-upload
     * IMAGE_SERVER üzerinde çalışır
     */
    public function productUpload(Request $request)
    {
        try {
            // x-api-token kontrolü
            $token = $request->header('x-api-token');
            $expectedToken = env('IMAGE_SERVER_TOKEN');

            if (!$token || $token !== $expectedToken) {
                return response()->json([
                    'success' => false,
                    'error' => 'x-api-token not ready or invalid'
                ], 401);
            }

            // Dosya kontrolü - files[] veya file
            $files = [];
            $allFiles = $request->allFiles();

            if (isset($allFiles['files']) && is_array($allFiles['files'])) {
                $files = $allFiles['files'];
            } elseif (isset($allFiles['files']) && !is_array($allFiles['files'])) {
                $files = [$allFiles['files']];
            } elseif ($request->hasFile('file')) {
                $files = [$request->file('file')];
            }

            $files = array_filter($files, function ($file) {
                return $file && $file->isValid();
            });

            if (empty($files)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Dosya bulunamadı'
                ], 400);
            }

            // Parametreler - integer'a çevir
            $customerId = (int) $request->input('customer_id');
            $websiteId = (int) $request->input('website_id');
            $productId = (int) $request->input('product_id');
            $userId = (int) $request->input('user_id', 0);

            // user_id = 0 ise, geçerli bir user_id bul
            if ($userId <= 0) {
                $defaultUser = User::where('role_id', 1)->first();
                if (!$defaultUser) {
                    $defaultUser = User::first();
                }
                if ($defaultUser) {
                    $userId = $defaultUser->id;
                } else {
                    return response()->json([
                        'success' => false,
                        'error' => 'user_id geçerli değil ve sistemde kullanıcı bulunamadı'
                    ], 400);
                }
            }

            // Path'i oluştur - customer_id ve website_id'den
            $path = null;

            if ($customerId && $websiteId) {
                $customer = \App\Models\Customer::find($customerId);
                $website = \App\Models\WebSite::find($websiteId);

                if ($customer && $website) {
                    $customerSlug = $customer->slug ?? \Illuminate\Support\Str::slug($customer->name ?? 'default');
                    $domainSlug = \Illuminate\Support\Str::slug($website->domain ?? 'default');
                    $path = 'customers/' . $customerSlug . '/' . $domainSlug . '/product_media';
                }
            }

            if (!$path) {
                return response()->json([
                    'success' => false,
                    'error' => 'customer_id ve website_id gerekli'
                ], 400);
            }

            // Storage path'i oluştur
            $storagePath = 'public/' . $path;
            $fullPath = storage_path('app/' . $storagePath);

            // Klasörü oluştur (yoksa)
            if (!file_exists($fullPath)) {
                mkdir($fullPath, 0755, true);
            }

            // Count değerini hesapla
            $count = 1;
            if ($productId) {
                $count = ProductMedia::where('product_id', $productId)->count() + 1;
            }

            // Dosya adında kullanılacak ürün slug'ı
            $productTitle = '';
            if ($productId) {
                $product = \App\Models\Product::find($productId);
                if ($product && $product->title) {
                    $productTitle = \Illuminate\Support\Str::slug($product->title);
                }
            }

            $uploadedMedia = [];
            foreach ($files as $file) {
                $ext = strtolower($file->getClientOriginalExtension());
                $randomNumber = rand(1000, 9999);
                $filenameBase = !empty($productTitle) ? $productTitle : 'product';
                $filename = $filenameBase . '_' . date('YmdHis') . '_' . $randomNumber . '.' . $ext;

                // Dosyayı kaydet
                $file->storeAs($path, $filename, 'public');
                $filePath = $storagePath . '/' . $filename;

                // Thumbnail oluştur (200px)
                if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                    try {
                        $imagePath = storage_path('app/' . $filePath);
                        if (file_exists($imagePath)) {
                            $resizedImage = Image::make($imagePath)->resize(200, null, function ($constraint) {
                                $constraint->aspectRatio();
                            });
                            $resizedFilename = '200' . $filename;
                            $resizedPath = storage_path('app/' . $storagePath . '/' . $resizedFilename);
                            $resizedImage->save($resizedPath);
                        }
                    } catch (\Exception $e) {
                        // Thumbnail oluşturma hatası kritik değil
                    }
                }

                $productMediaData = [
                    'user_id' => $userId,
                    'path' => $filePath,
                    'name' => $filename,
                    'mime_type' => $file->getMimeType(),
                    'size' => $file->getSize(),
                    'customer_id' => $customerId ?: 0,
                    'website_id' => $websiteId ?: 0,
                    'product_id' => $productId ?: 0,
                    'count' => $count,
                ];

                $productMedia = ProductMedia::create($productMediaData);
                $uploadedMedia[] = $productMedia;
                $count++;
            }

            if (empty($uploadedMedia)) {
                return response()->json([
                    'success' => false,
                    'error' => 'Hiçbir product media kaydı oluşturulamadı'
                ], 400);
            }

            return response()->json([
                'success' => true,
                'uploaded' => $uploadedMedia,
                'media' => [
                    'id' => $uploadedMedia[0]->id,
                    'path' => $uploadedMedia[0]->path,
                    'name' => $uploadedMedia[0]->name,
                ],
                'message' => count($uploadedMedia) . ' product dosyası başarıyla yüklendi'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Product dosya görüntüleme endpoint'i
     * GET /api/get-product-file/{id}
     * IMAGE_SERVER üzerinde çalışır
     */
    public function getProductFile($id)
    {
        try {
            $productMedia = ProductMedia::findOrFail($id);

            // Orijinal resmi mi yoksa thumbnail mi gösterilecek?
            $showOriginal = request()->get('original', false);

            if ($showOriginal) {
                // Orijinal resmi göster
                $filePath = storage_path('app/' . $productMedia->path);
            } else {
                // Resize edilmiş dosyayı göster (200px)
                $path = $productMedia->path;
                $pathParts = explode('/', $path);
                $filename = end($pathParts);
                $directory = implode('/', array_slice($pathParts, 0, -1));
                $resizedPath = $directory . '/200' . $filename;

                // Eğer resize edilmiş dosya yoksa orijinal dosyayı göster
                $filePath = storage_path('app/' . $resizedPath);
                if (!file_exists($filePath)) {
                    $filePath = storage_path('app/' . $path);
                }
            }

            if (!file_exists($filePath)) {
                abort(404, 'Dosya bulunamadı');
            }

            return response()->file($filePath);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Product dosya silme endpoint'i
     * DELETE /api/delete-product/{id}
     */
    public function deleteProduct($id, Request $request)
    {
        try {
            // x-api-token kontrolü
            $token = $request->header('x-api-token');
            $expectedToken = env('IMAGE_SERVER_TOKEN');

            if (!$token || $token !== $expectedToken) {
                return response()->json([
                    'success' => false,
                    'error' => 'x-api-token not ready or invalid'
                ], 401);
            }

            // ProductMedia kaydını id ile bul
            $productMedia = ProductMedia::find($id);

            if (!$productMedia) {
                return response()->json([
                    'success' => false,
                    'error' => 'ProductMedia kaydı bulunamadı'
                ], 404);
            }

            // Fiziksel dosyayı sil
            $filePath = str_replace('public/', '', $productMedia->path);
            Storage::disk('public')->delete($filePath);

            // Thumbnail'i sil
            $pathParts = explode('/', $filePath);
            $filename = end($pathParts);
            $directory = implode('/', array_slice($pathParts, 0, -1));
            $thumbnailPath = $directory . '/200' . $filename;
            Storage::disk('public')->delete($thumbnailPath);

            // Count güncellemesi: Silinen media'nın count değerinden büyük veya eşit olan tüm kayıtların count'unu 1 azalt
            $deletedCount = $productMedia->count;
            $productId = $productMedia->product_id;

            // ProductMedia kaydını sil
            $productMedia->delete();

            // Count güncellemesi
            if ($productId && $deletedCount) {
                ProductMedia::where('product_id', $productId)
                    ->where('count', '>=', $deletedCount)
                    ->where('customer_id', '=', $productMedia->customer_id)
                    ->where('website_id', '=', $productMedia->website_id)
                    ->decrement('count', 1);
            }

            return response()->json([
                'success' => true,
                'message' => 'Product dosyası başarıyla silindi'
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
