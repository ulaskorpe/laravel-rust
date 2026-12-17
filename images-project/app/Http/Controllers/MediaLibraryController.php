<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\ProductMedia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Traits\HttpResponses;

class MediaLibraryController extends Controller
{
    use HttpResponses;

    public function __construct()
    {
        $this->middleware('checkAdmin');
    }

    /**
     * Media kütüphanesi ana sayfası
     */
    public function index(Request $request)
    {
        $adminUser = Auth::guard('admin')->user();
        $customerId = $adminUser->customer_id;
        
        // Her zaman login olmuş kullanıcının customer_id'sine ait websites'lerin ilkini kullan
        $websiteId = null;
        if ($adminUser->customer) {
            $firstWebsite = $adminUser->customer->websites()->first();
            if ($firstWebsite) {
                $websiteId = $firstWebsite->id;
            }
        }

        if (!$customerId || !$websiteId) {
            return redirect()->route('dashboard')
                ->with('error', 'Müşteri veya web sitesi bilgisi bulunamadı.');
        }

        // Tab seçimi (post-media veya product-media)
        $activeTab = $request->get('tab', 'post-media');

        // Post Media kayıtları
        $postMedia = Media::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->orderBy('created_at', 'desc')
            ->paginate(20, ['*'], 'post_page')
            ->appends(['tab' => 'post-media']);

        // Product Media kayıtları
        $productMedia = ProductMedia::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->orderBy('created_at', 'desc')
            ->paginate(20, ['*'], 'product_page')
            ->appends(['tab' => 'product-media']);

        // IMAGE_SERVER URL'i - env'den al
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
        $imageServer = rtrim($imageServer, '/');

        return view('admin_panel.media_library.index', [
            'postMedia' => $postMedia,
            'productMedia' => $productMedia,
            'activeTab' => $activeTab,
            'selectedLink' => 'media_library',
            'imageServer' => $imageServer,
            'customerId' => $customerId,
            'websiteId' => $websiteId
        ]);
    }

    /**
     * Media silme
     */
    public function deleteMedia($id, Request $request)
    {
        $adminUser = Auth::guard('admin')->user();
        $customerId = $adminUser->customer_id;
        
        $websiteId = null;
        if ($adminUser->customer) {
            $firstWebsite = $adminUser->customer->websites()->first();
            if ($firstWebsite) {
                $websiteId = $firstWebsite->id;
            }
        }

        $type = $request->get('type', 'post'); // post veya product

        if ($type === 'product') {
            $media = ProductMedia::where('id', $id)
                ->where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->first();
        } else {
            $media = Media::where('id', $id)
                ->where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->first();
        }

        if (!$media) {
            return $this->error([''], 'Media bulunamadı veya yetkiniz yok.', 404);
        }

        if ($type === 'product') {
            // Product media: IMAGE_SERVER üzerinden sil (dosya + product_media kaydı)
            $imageServer = rtrim(config('app.image_server') ?: env('IMAGE_SERVER') ?? '', '/');
            $token = env('IMAGE_SERVER_TOKEN');
            if (!$imageServer || !$token) {
                return $this->error([''], 'IMAGE_SERVER yapılandırması eksik.', 500);
            }
            try {
                $response = Http::withHeaders(['x-api-token' => $token])->delete($imageServer . '/api/delete-product-media/' . $id);
                if (!$response->successful()) {
                    return $this->error([''], $response->json('error') ?? 'Silme hatası', $response->status());
                }
            } catch (\Exception $e) {
                Log::error('MediaLibrary deleteProductMedia exception', ['error' => $e->getMessage()]);
                return $this->error([''], $e->getMessage(), 500);
            }
            return $this->success([''], 'Media başarıyla silindi.', 200);
        }

        // Post media: yerel dosya sil + media kaydı sil
        if ($media->path && file_exists(public_path($media->path))) {
            @unlink(public_path($media->path));
        }
        $media->delete();
        return $this->success([''], 'Media başarıyla silindi.', 200);
    }

    /**
     * Toplu media silme
     */
    public function deleteMultiple(Request $request)
    {
        $adminUser = Auth::guard('admin')->user();
        $customerId = $adminUser->customer_id;
        
        $websiteId = null;
        if ($adminUser->customer) {
            $firstWebsite = $adminUser->customer->websites()->first();
            if ($firstWebsite) {
                $websiteId = $firstWebsite->id;
            }
        }

        $ids = $request->input('ids', []);
        $type = $request->get('type', 'post');

        if (empty($ids)) {
            return $this->error([''], 'Silinecek media seçilmedi.', 400);
        }

        $deletedCount = 0;

        if ($type === 'product') {
            $mediaItems = ProductMedia::whereIn('id', $ids)
                ->where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->get();
        } else {
            $mediaItems = Media::whereIn('id', $ids)
                ->where('customer_id', $customerId)
                ->where('website_id', $websiteId)
                ->get();
        }

        if ($type === 'product') {
            $imageServer = rtrim(config('app.image_server') ?: env('IMAGE_SERVER') ?? '', '/');
            $token = env('IMAGE_SERVER_TOKEN');
            if (!$imageServer || !$token) {
                return $this->error([''], 'IMAGE_SERVER yapılandırması eksik.', 500);
            }
            foreach ($mediaItems as $media) {
                try {
                    $response = Http::withHeaders(['x-api-token' => $token])->delete($imageServer . '/api/delete-product-media/' . $media->id);
                    if ($response->successful()) {
                        $deletedCount++;
                    }
                } catch (\Exception $e) {
                    Log::warning('MediaLibrary deleteProductMedia multiple', ['id' => $media->id, 'error' => $e->getMessage()]);
                }
            }
        } else {
            foreach ($mediaItems as $media) {
                if ($media->path && file_exists(public_path($media->path))) {
                    @unlink(public_path($media->path));
                }
                $media->delete();
                $deletedCount++;
            }
        }

        return $this->success(['deleted_count' => $deletedCount], "{$deletedCount} adet media başarıyla silindi.", 200);
    }

    /**
     * Media yükleme (Post Media veya Product Media)
     */
    public function uploadMedia(Request $request)
    {
        try {
            $adminUser = Auth::guard('admin')->user();
            $customerId = $adminUser->customer_id;
            
            $websiteId = null;
            if ($adminUser->customer) {
                $firstWebsite = $adminUser->customer->websites()->first();
                if ($firstWebsite) {
                    $websiteId = $firstWebsite->id;
                }
            }

            if (!$customerId || !$websiteId) {
                return response()->json(['error' => 'Müşteri veya web sitesi bilgisi bulunamadı.'], 400);
            }

            $type = $request->input('type', 'post'); // post veya product

            // Dosya kontrolü
            if (!$request->hasFile('images')) {
                return response()->json(['error' => 'Dosya bulunamadı'], 400);
            }

            $files = $request->file('images');
            if (!is_array($files)) {
                $files = [$files];
            }

            if (empty($files)) {
                return response()->json(['error' => 'Dosya bulunamadı'], 400);
            }

            // Product media: IMAGE_SERVER'a gönder (product_media tablosu IMAGE_SERVER tarafında)
            if ($type === 'product') {
                $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
                $imageServerToken = env('IMAGE_SERVER_TOKEN');
                if (!$imageServerToken) {
                    return response()->json(['error' => 'IMAGE_SERVER_TOKEN not ready'], 500);
                }
                $imageServer = rtrim($imageServer ?? '', '/');
                $uploadUrl = $imageServer . '/api/upload-product-media';

                try {
                    $httpRequest = Http::withHeaders(['x-api-token' => $imageServerToken])->asMultipart();
                    foreach ($files as $file) {
                        if ($file && $file->isValid()) {
                            $httpRequest = $httpRequest->attach('files[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName());
                        }
                    }
                    $response = $httpRequest->post($uploadUrl, [
                        'customer_id' => $customerId,
                        'website_id' => $websiteId,
                        'user_id' => $adminUser->id ?? 0,
                        'product_id' => (int) $request->input('product_id', 0),
                    ]);

                    if (!$response->successful()) {
                        $err = $response->body();
                        Log::error('MediaLibrary product upload hatası', ['error' => $err]);
                        return response()->json(['error' => 'IMAGE_SERVER upload hatası: ' . $response->status()], 500);
                    }
                    $responseData = $response->json();
                    if (empty($responseData['success']) || !$responseData['success']) {
                        return response()->json(['error' => $responseData['error'] ?? 'Yükleme başarısız'], 500);
                    }
                    return response()->json([
                        'success' => true,
                        'uploaded' => $responseData['uploaded'] ?? [],
                        'message' => $responseData['message'] ?? 'Dosyalar yüklendi',
                    ]);
                } catch (\Exception $e) {
                    Log::error('MediaLibrary uploadProductMedia exception', ['error' => $e->getMessage()]);
                    return response()->json(['error' => $e->getMessage()], 500);
                }
            }

            // Post media: IMAGE_SERVER'a gönder (media tablosu IMAGE_SERVER tarafında)
            $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');
            $imageServerToken = env('IMAGE_SERVER_TOKEN');
            if (!$imageServerToken) {
                return response()->json(['error' => 'IMAGE_SERVER_TOKEN not ready'], 500);
            }
            $imageServer = rtrim($imageServer ?? '', '/');
            $uploadUrl = $imageServer . '/api/upload';

            try {
                $httpRequest = Http::withHeaders([
                    'x-api-token' => $imageServerToken
                ])->asMultipart();

                foreach ($files as $file) {
                    if ($file && $file->isValid()) {
                        $httpRequest = $httpRequest->attach('files[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName());
                    }
                }

                $response = $httpRequest->post($uploadUrl, [
                    'customer_id' => $customerId,
                    'website_id' => $websiteId,
                    'user_id' => $adminUser->id ?? 0,
                    'post_id' => null,
                    'type' => 'post'
                ]);

                if (!$response->successful()) {
                    $errorMessage = 'IMAGE_SERVER upload hatası: ' . $response->status();
                    $errorBody = $response->body();
                    if ($errorBody) {
                        $errorMessage .= ' - ' . $errorBody;
                    }
                    Log::error('MediaLibrary upload hatası', ['error' => $errorMessage]);
                    return response()->json(['error' => $errorMessage], 500);
                }

                $responseData = $response->json();
                if (!$responseData) {
                    return response()->json(['error' => 'IMAGE_SERVER geçersiz response'], 500);
                }

                if (isset($responseData['success']) && $responseData['success']) {
                    return response()->json([
                        'success' => true,
                        'uploaded' => $responseData['uploaded'] ?? [],
                        'message' => $responseData['message'] ?? 'Dosyalar başarıyla yüklendi'
                    ]);
                }
                $errorMessage = $responseData['error'] ?? 'Bilinmeyen hata';
                return response()->json(['error' => $errorMessage], 500);

            } catch (\Exception $e) {
                Log::error('MediaLibrary upload exception', ['error' => $e->getMessage()]);
                return response()->json(['error' => $e->getMessage()], 500);
            }
        } catch (\Exception $e) {
            Log::error('uploadMedia hatası: ' . $e->getMessage());
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    /**
     * Product media dosyasını storage'dan gösterir (thumbnail veya orijinal)
     */
    public function showProductMedia($id, Request $request)
    {
        $adminUser = Auth::guard('admin')->user();
        $customerId = $adminUser->customer_id;
        $websiteId = $adminUser->customer ? $adminUser->customer->websites()->first()?->id : null;

        $media = ProductMedia::where('id', $id)
            ->where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->first();

        if (!$media || !$media->path) {
            abort(404);
        }

        $filePath = storage_path('app/public/' . $media->path);
        if (!file_exists($filePath) || !is_readable($filePath)) {
            abort(404);
        }

        $mimeType = $media->mime_type ?: mime_content_type($filePath);
        return response()->file($filePath, ['Content-Type' => $mimeType]);
    }
}
