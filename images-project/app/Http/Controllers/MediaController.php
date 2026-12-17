<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Media;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class MediaController extends Controller
{
    /**
     * Dosyayı IMAGE_SERVER'a yükler
     * Ana projeden IMAGE_SERVER'a HTTP isteği gönderir
     *
     * @param \Illuminate\Http\UploadedFile $file Yüklenecek dosya
     * @param string $storagePath Storage path (örn: 'customers/customer-slug/domain-slug')
     * @param string $filename Dosya adı
     * @param int|null $customerId Müşteri ID
     * @param int|null $websiteId Website ID
     * @param int|null $postId Post ID
     * @param int $userId User ID
     * @return array ['original' => path, 'thumbnail' => path, 'media' => media object] veya exception fırlatır
     */
    public static function uploadToImageServer($file, $storagePath, $filename, $customerId = null, $websiteId = null, $postId = null, $userId = 0)
    {
        // Env'den IMAGE_SERVER'ı oku ve temizle
        $imageServer = env('IMAGE_SERVER');
        if (!$imageServer) {
            throw new \Exception('IMAGE_SERVER not ready - env dosyasında IMAGE_SERVER tanımlı değil');
        }

        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');

        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (!$imageServerToken) {
            throw new \Exception('IMAGE_SERVER_TOKEN not ready');
        }

        try {
            // Dosyayı geçici bir yere kaydet
            $ext = strtolower($file->getClientOriginalExtension());
            $tempDir = sys_get_temp_dir();
            $tempFileName = uniqid('upload_', true) . '_' . $filename;
            $tempFilePath = $tempDir . '/' . $tempFileName;

            // Dosyayı geçici yere kopyala
            copy($file->getRealPath(), $tempFilePath);
            $tempPath = $tempFilePath;

            // Upload URL'ini oluştur
            $uploadUrl = $imageServer . '/api/upload';



            // Dosya içeriğini oku
            $fileContent = file_get_contents($tempPath);
            $mimeType = $file->getMimeType();

            // Multipart/form-data boundary oluştur
            $boundary = uniqid('----WebKitFormBoundary');

            // POST verilerini multipart/form-data formatında oluştur
            $postData = '';

            // Text parametreleri
            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="path"' . "\r\n\r\n";
            $postData .= $storagePath . "\r\n";

            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="filename"' . "\r\n\r\n";
            $postData .= $filename . "\r\n";

            if ($customerId !== null) {
                $postData .= '--' . $boundary . "\r\n";
                $postData .= 'Content-Disposition: form-data; name="customer_id"' . "\r\n\r\n";
                $postData .= $customerId . "\r\n";
            }

            if ($websiteId !== null) {
                $postData .= '--' . $boundary . "\r\n";
                $postData .= 'Content-Disposition: form-data; name="website_id"' . "\r\n\r\n";
                $postData .= $websiteId . "\r\n";
            }

            if ($postId !== null) {
                $postData .= '--' . $boundary . "\r\n";
                $postData .= 'Content-Disposition: form-data; name="post_id"' . "\r\n\r\n";
                $postData .= $postId . "\r\n";
            }

            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="user_id"' . "\r\n\r\n";
            $postData .= $userId . "\r\n";

            // Dosya
            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="file"; filename="' . $filename . '"' . "\r\n";
            $postData .= 'Content-Type: ' . $mimeType . "\r\n\r\n";
            $postData .= $fileContent . "\r\n";
            $postData .= '--' . $boundary . '--' . "\r\n";

            // HTTP context oluştur - fopen/fwrite kullanarak
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => [
                        'x-api-token: ' . $imageServerToken,
                        'Content-Type: multipart/form-data; boundary=' . $boundary,
                        'Content-Length: ' . strlen($postData)
                    ],
                    'content' => $postData,
                    'timeout' => 30,
                    'ignore_errors' => true,
                    'follow_location' => true,
                    'max_redirects' => 5
                ]
            ]);

            // HTTP POST isteği gönder - file_get_contents kullanarak (cURL değil)
            $response = @file_get_contents($uploadUrl, false, $context);

            if ($response === false) {
                $error = error_get_last();
                // Log::error('IMAGE_SERVER file_get_contents hatası', [
                //     'url' => $uploadUrl,
                //     'imageServer' => $imageServer,
                //     'error' => $error,
                //     'env_IMAGE_SERVER' => env('IMAGE_SERVER')
                // ]);
                throw new \Exception('IMAGE_SERVER connection failed: ' . ($error['message'] ?? 'Unknown error') . ' | URL: ' . $uploadUrl);
            }

            // Geçici dosyayı temizle
            @unlink($tempPath);

            // HTTP response header'larını al
            $httpResponseHeader = isset($http_response_header) ? $http_response_header : [];
            $statusCode = 500;

            // Status code'u bul
            if (!empty($httpResponseHeader)) {
                preg_match('/HTTP\/\d\.\d\s+(\d+)/', $httpResponseHeader[0], $matches);
                if (isset($matches[1])) {
                    $statusCode = (int)$matches[1];
                }
            }

            if ($response === false || $statusCode < 200 || $statusCode >= 300) {
                $errorMessage = $response ?: 'HTTP request failed';
                // Log::error('IMAGE_SERVER yükleme hatası (original)', [
                //     'status' => $statusCode,
                //     'error' => $errorMessage,
                //     'response' => $response,
                //     'url' => $uploadUrl,
                //     'http_headers' => $httpResponseHeader
                // ]);
                throw new \Exception('IMAGE_SERVER upload error (status: ' . $statusCode . '): ' . $errorMessage);
            }

            // JSON response'u parse et
            $originalData = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('IMAGE_SERVER JSON parse hatası', [
                    'response' => $response,
                    'json_error' => json_last_error_msg()
                ]);
                throw new \Exception('IMAGE_SERVER invalid JSON response');
            }

            // MediaApiController'dan dönen response formatı: {success: true, uploaded: [media1, media2, ...]}
            // İlk media'yı al
            $uploadedMedia = $originalData['uploaded'] ?? [];
            if (empty($uploadedMedia) || !is_array($uploadedMedia)) {
                Log::error('IMAGE_SERVER uploaded array boş veya geçersiz', [
                    'response' => $response,
                    'originalData' => $originalData
                ]);
                throw new \Exception('IMAGE_SERVER uploaded array döndürmedi');
            }

            // İlk media kaydını al
            $firstMedia = $uploadedMedia[0];
            $originalPath = $firstMedia['path'] ?? null;
            $originalMedia = $firstMedia ?? null;

            if (!$originalPath) {
                Log::error('IMAGE_SERVER path döndürmedi', [
                    'response' => $response,
                    'firstMedia' => $firstMedia,
                    'originalData' => $originalData
                ]);
                throw new \Exception('IMAGE_SERVER path döndürmedi');
            }

            // Thumbnail oluştur ve yükle (SVG değilse)
            $thumbnailPath = null;
            $thumbnailMedia = null;
            if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                try {
                    // Dosyayı tekrar geçici yere kopyala (thumbnail için)
                    $tempPathForThumbnail = sys_get_temp_dir() . '/' . uniqid('thumb_', true) . '_' . $filename;
                    copy($file->getRealPath(), $tempPathForThumbnail);

                    // Resmi resize et
                    $resizedImage = Image::make($tempPathForThumbnail)->resize(200, null, function ($constraint) {
                        $constraint->aspectRatio();
                    });

                    // Geçici dosyaya kaydet
                    $tempThumbnailPath = sys_get_temp_dir() . '/' . uniqid('thumb_', true) . '_200' . $filename;
                    $resizedImage->save($tempThumbnailPath);

                    // Thumbnail içeriğini oku
                    $thumbnailContent = file_get_contents($tempThumbnailPath);
                    $thumbnailMimeType = $resizedImage->mime();

                    // Thumbnail için multipart/form-data boundary oluştur
                    $thumbnailBoundary = uniqid('----WebKitFormBoundary');

                    // Thumbnail POST verilerini oluştur
                    $thumbnailPostData = '';
                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="path"' . "\r\n\r\n";
                    $thumbnailPostData .= $storagePath . "\r\n";

                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="filename"' . "\r\n\r\n";
                    $thumbnailPostData .= '200' . $filename . "\r\n";

                    if ($customerId !== null) {
                        $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                        $thumbnailPostData .= 'Content-Disposition: form-data; name="customer_id"' . "\r\n\r\n";
                        $thumbnailPostData .= $customerId . "\r\n";
                    }

                    if ($websiteId !== null) {
                        $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                        $thumbnailPostData .= 'Content-Disposition: form-data; name="website_id"' . "\r\n\r\n";
                        $thumbnailPostData .= $websiteId . "\r\n";
                    }

                    if ($postId !== null) {
                        $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                        $thumbnailPostData .= 'Content-Disposition: form-data; name="post_id"' . "\r\n\r\n";
                        $thumbnailPostData .= $postId . "\r\n";
                    }

                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="user_id"' . "\r\n\r\n";
                    $thumbnailPostData .= $userId . "\r\n";

                    // Thumbnail dosyası
                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="file"; filename="200' . $filename . '"' . "\r\n";
                    $thumbnailPostData .= 'Content-Type: ' . $thumbnailMimeType . "\r\n\r\n";
                    $thumbnailPostData .= $thumbnailContent . "\r\n";
                    $thumbnailPostData .= '--' . $thumbnailBoundary . '--' . "\r\n";

                    // Thumbnail HTTP context oluştur
                    $thumbnailContext = stream_context_create([
                        'http' => [
                            'method' => 'POST',
                            'header' => [
                                'x-api-token: ' . $imageServerToken,
                                'Content-Type: multipart/form-data; boundary=' . $thumbnailBoundary,
                                'Content-Length: ' . strlen($thumbnailPostData)
                            ],
                            'content' => $thumbnailPostData,
                            'timeout' => 30,
                            'ignore_errors' => true
                        ]
                    ]);

                    // Thumbnail HTTP POST isteği gönder
                    // $http_response_header'ı sıfırla
                    unset($http_response_header);
                    $thumbnailResponse = @file_get_contents($uploadUrl, false, $thumbnailContext);

                    // Thumbnail HTTP response header'larını al
                    $thumbnailHttpResponseHeader = isset($http_response_header) ? $http_response_header : [];
                    $thumbnailStatusCode = 500;

                    if (!empty($thumbnailHttpResponseHeader)) {
                        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $thumbnailHttpResponseHeader[0], $thumbnailMatches);
                        if (isset($thumbnailMatches[1])) {
                            $thumbnailStatusCode = (int)$thumbnailMatches[1];
                        }
                    }

                    if ($thumbnailResponse !== false && $thumbnailStatusCode >= 200 && $thumbnailStatusCode < 300) {
                        $thumbnailData = json_decode($thumbnailResponse, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            // MediaApiController'dan dönen response formatı: {success: true, uploaded: [media1, media2, ...]}
                            $thumbnailUploaded = $thumbnailData['uploaded'] ?? [];
                            if (!empty($thumbnailUploaded) && is_array($thumbnailUploaded)) {
                                $firstThumbnailMedia = $thumbnailUploaded[0];
                                $thumbnailPath = $firstThumbnailMedia['path'] ?? null;
                                $thumbnailMedia = $firstThumbnailMedia ?? null;
                            }
                        }
                    }

                    // Geçici dosyaları temizle
                    @unlink($tempThumbnailPath);
                    @unlink($tempPathForThumbnail);
                } catch (\Exception $e) {
                    Log::warning('Thumbnail oluşturma/yükleme hatası: ' . $e->getMessage());
                }
            }

            return [
                'original' => $originalPath,
                'thumbnail' => $thumbnailPath,
                'media' => $originalMedia
            ];
        } catch (\Exception $e) {
            Log::error('IMAGE_SERVER yükleme hatası: ' . $e->getMessage());
            throw $e;
        }
    }

     
    /**
     * Product dosyasını IMAGE_SERVER'a yükler
     * Ana projeden IMAGE_SERVER'a HTTP isteği gönderir
     *
     * @param \Illuminate\Http\UploadedFile $file Yüklenecek dosya
     * @param string $storagePath Storage path (örn: 'customers/customer-slug/domain-slug')
     * @param string $filename Dosya adı
     * @param int|null $customerId Müşteri ID
     * @param int|null $websiteId Website ID
     * @param int|null $productId Product ID
     * @param int $userId User ID
     * @return array ['original' => path, 'thumbnail' => path, 'media' => media object] veya exception fırlatır
     */
    public static function uploadProductToImageServer($file, $storagePath, $filename, $customerId = null, $websiteId = null, $productId = null, $userId = 0)
    {
        // Env'den IMAGE_SERVER'ı oku ve temizle
        $imageServer = env('IMAGE_SERVER');
        if (!$imageServer) {
            throw new \Exception('IMAGE_SERVER not ready - env dosyasında IMAGE_SERVER tanımlı değil');
        }

        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');

        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (!$imageServerToken) {
            throw new \Exception('IMAGE_SERVER_TOKEN not ready');
        }

        try {
            // Dosyayı geçici bir yere kaydet
            $ext = strtolower($file->getClientOriginalExtension());
            $tempDir = sys_get_temp_dir();
            $tempFileName = uniqid('upload_', true) . '_' . $filename;
            $tempFilePath = $tempDir . '/' . $tempFileName;

            // Dosyayı geçici yere kopyala
            copy($file->getRealPath(), $tempFilePath);
            $tempPath = $tempFilePath;

            // Upload URL'ini oluştur
            $uploadUrl = $imageServer . '/api/product-upload';

            // Dosya içeriğini oku
            $fileContent = file_get_contents($tempPath);
            $mimeType = $file->getMimeType();

            // Multipart/form-data boundary oluştur
            $boundary = uniqid('----WebKitFormBoundary');

            // POST verilerini multipart/form-data formatında oluştur
            $postData = '';

            // Text parametreleri
            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="path"' . "\r\n\r\n";
            $postData .= $storagePath . "\r\n";

            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="filename"' . "\r\n\r\n";
            $postData .= $filename . "\r\n";

            if ($customerId !== null) {
                $postData .= '--' . $boundary . "\r\n";
                $postData .= 'Content-Disposition: form-data; name="customer_id"' . "\r\n\r\n";
                $postData .= $customerId . "\r\n";
            }

            if ($websiteId !== null) {
                $postData .= '--' . $boundary . "\r\n";
                $postData .= 'Content-Disposition: form-data; name="website_id"' . "\r\n\r\n";
                $postData .= $websiteId . "\r\n";
            }

            if ($productId !== null) {
                $postData .= '--' . $boundary . "\r\n";
                $postData .= 'Content-Disposition: form-data; name="product_id"' . "\r\n\r\n";
                $postData .= $productId . "\r\n";
            }

            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="user_id"' . "\r\n\r\n";
            $postData .= $userId . "\r\n";

            // Dosya
            $postData .= '--' . $boundary . "\r\n";
            $postData .= 'Content-Disposition: form-data; name="file"; filename="' . $filename . '"' . "\r\n";
            $postData .= 'Content-Type: ' . $mimeType . "\r\n\r\n";
            $postData .= $fileContent . "\r\n";
            $postData .= '--' . $boundary . '--' . "\r\n";

            // HTTP context oluştur
            $context = stream_context_create([
                'http' => [
                    'method' => 'POST',
                    'header' => [
                        'x-api-token: ' . $imageServerToken,
                        'Content-Type: multipart/form-data; boundary=' . $boundary,
                        'Content-Length: ' . strlen($postData)
                    ],
                    'content' => $postData,
                    'timeout' => 30,
                    'ignore_errors' => true,
                    'follow_location' => true,
                    'max_redirects' => 5
                ]
            ]);

            // HTTP POST isteği gönder
            $response = @file_get_contents($uploadUrl, false, $context);

            if ($response === false) {
                $error = error_get_last();
                throw new \Exception('IMAGE_SERVER connection failed: ' . ($error['message'] ?? 'Unknown error') . ' | URL: ' . $uploadUrl);
            }

            // Geçici dosyayı temizle
            @unlink($tempPath);

            // HTTP response header'larını al
            $httpResponseHeader = isset($http_response_header) ? $http_response_header : [];
            $statusCode = 500;

            if (!empty($httpResponseHeader)) {
                preg_match('/HTTP\/\d\.\d\s+(\d+)/', $httpResponseHeader[0], $matches);
                if (isset($matches[1])) {
                    $statusCode = (int)$matches[1];
                }
            }

            if ($response === false || $statusCode < 200 || $statusCode >= 300) {
                $errorMessage = $response ?: 'HTTP request failed';
                throw new \Exception('IMAGE_SERVER upload error (status: ' . $statusCode . '): ' . $errorMessage);
            }

            // JSON response'u parse et
            $originalData = json_decode($response, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::error('IMAGE_SERVER JSON parse hatası', [
                    'response' => $response,
                    'json_error' => json_last_error_msg()
                ]);
                throw new \Exception('IMAGE_SERVER invalid JSON response');
            }

            // MediaApiController'dan dönen response formatı: {success: true, uploaded: [media1, media2, ...]}
            // İlk media'yı al
            $uploadedMedia = $originalData['uploaded'] ?? [];
            if (empty($uploadedMedia) || !is_array($uploadedMedia)) {
                Log::error('IMAGE_SERVER uploaded array boş veya geçersiz', [
                    'response' => $response,
                    'originalData' => $originalData
                ]);
                throw new \Exception('IMAGE_SERVER uploaded array döndürmedi');
            }

            // İlk media kaydını al
            $firstMedia = $uploadedMedia[0];
            $originalPath = $firstMedia['path'] ?? null;
            $originalMedia = $firstMedia ?? null;

            if (!$originalPath) {
                Log::error('IMAGE_SERVER path döndürmedi', [
                    'response' => $response,
                    'firstMedia' => $firstMedia,
                    'originalData' => $originalData
                ]);
                throw new \Exception('IMAGE_SERVER path döndürmedi');
            }

            // Thumbnail oluştur ve yükle (SVG değilse)
            $thumbnailPath = null;
            $thumbnailMedia = null;
            if ($ext !== 'svg' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif'])) {
                try {
                    // Dosyayı tekrar geçici yere kopyala (thumbnail için)
                    $tempPathForThumbnail = sys_get_temp_dir() . '/' . uniqid('thumb_', true) . '_' . $filename;
                    copy($file->getRealPath(), $tempPathForThumbnail);

                    // Resmi resize et
                    $resizedImage = Image::make($tempPathForThumbnail)->resize(200, null, function ($constraint) {
                        $constraint->aspectRatio();
                    });

                    // Geçici dosyaya kaydet
                    $tempThumbnailPath = sys_get_temp_dir() . '/' . uniqid('thumb_', true) . '_200' . $filename;
                    $resizedImage->save($tempThumbnailPath);

                    // Thumbnail içeriğini oku
                    $thumbnailContent = file_get_contents($tempThumbnailPath);
                    $thumbnailMimeType = $resizedImage->mime();

                    // Thumbnail için multipart/form-data boundary oluştur
                    $thumbnailBoundary = uniqid('----WebKitFormBoundary');

                    // Thumbnail POST verilerini oluştur
                    $thumbnailPostData = '';
                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="path"' . "\r\n\r\n";
                    $thumbnailPostData .= $storagePath . "\r\n";

                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="filename"' . "\r\n\r\n";
                    $thumbnailPostData .= '200' . $filename . "\r\n";

                    if ($customerId !== null) {
                        $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                        $thumbnailPostData .= 'Content-Disposition: form-data; name="customer_id"' . "\r\n\r\n";
                        $thumbnailPostData .= $customerId . "\r\n";
                    }

                    if ($websiteId !== null) {
                        $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                        $thumbnailPostData .= 'Content-Disposition: form-data; name="website_id"' . "\r\n\r\n";
                        $thumbnailPostData .= $websiteId . "\r\n";
                    }

                    if ($productId !== null) {
                        $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                        $thumbnailPostData .= 'Content-Disposition: form-data; name="product_id"' . "\r\n\r\n";
                        $thumbnailPostData .= $productId . "\r\n";
                    }

                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="user_id"' . "\r\n\r\n";
                    $thumbnailPostData .= $userId . "\r\n";

                    // Thumbnail dosyası
                    $thumbnailPostData .= '--' . $thumbnailBoundary . "\r\n";
                    $thumbnailPostData .= 'Content-Disposition: form-data; name="file"; filename="200' . $filename . '"' . "\r\n";
                    $thumbnailPostData .= 'Content-Type: ' . $thumbnailMimeType . "\r\n\r\n";
                    $thumbnailPostData .= $thumbnailContent . "\r\n";
                    $thumbnailPostData .= '--' . $thumbnailBoundary . '--' . "\r\n";

                    // Thumbnail HTTP context oluştur
                    $thumbnailContext = stream_context_create([
                        'http' => [
                            'method' => 'POST',
                            'header' => [
                                'x-api-token: ' . $imageServerToken,
                                'Content-Type: multipart/form-data; boundary=' . $thumbnailBoundary,
                                'Content-Length: ' . strlen($thumbnailPostData)
                            ],
                            'content' => $thumbnailPostData,
                            'timeout' => 30,
                            'ignore_errors' => true
                        ]
                    ]);

                    // Thumbnail HTTP POST isteği gönder
                    unset($http_response_header);
                    $thumbnailResponse = @file_get_contents($uploadUrl, false, $thumbnailContext);

                    // Thumbnail HTTP response header'larını al
                    $thumbnailHttpResponseHeader = isset($http_response_header) ? $http_response_header : [];
                    $thumbnailStatusCode = 500;

                    if (!empty($thumbnailHttpResponseHeader)) {
                        preg_match('/HTTP\/\d\.\d\s+(\d+)/', $thumbnailHttpResponseHeader[0], $thumbnailMatches);
                        if (isset($thumbnailMatches[1])) {
                            $thumbnailStatusCode = (int)$thumbnailMatches[1];
                        }
                    }

                    if ($thumbnailResponse !== false && $thumbnailStatusCode >= 200 && $thumbnailStatusCode < 300) {
                        $thumbnailData = json_decode($thumbnailResponse, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            // MediaApiController'dan dönen response formatı: {success: true, uploaded: [media1, media2, ...]}
                            $thumbnailUploaded = $thumbnailData['uploaded'] ?? [];
                            if (!empty($thumbnailUploaded) && is_array($thumbnailUploaded)) {
                                $firstThumbnailMedia = $thumbnailUploaded[0];
                                $thumbnailPath = $firstThumbnailMedia['path'] ?? null;
                                $thumbnailMedia = $firstThumbnailMedia ?? null;
                            }
                        }
                    }

                    // Geçici dosyaları temizle
                    @unlink($tempThumbnailPath);
                    @unlink($tempPathForThumbnail);
                } catch (\Exception $e) {
                    Log::warning('Thumbnail oluşturma/yükleme hatası: ' . $e->getMessage());
                }
            }

            return [
                'original' => $originalPath,
                'thumbnail' => $thumbnailPath,
                'media' => $originalMedia
            ];
        } catch (\Exception $e) {
            Log::error('IMAGE_SERVER yükleme hatası: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * IMAGE_SERVER'dan dosya siler
     * Ana projeden IMAGE_SERVER'a HTTP isteği gönderir
     *
     * @param string $path Silinecek dosya yolu
     * @return bool
     */
    /**
     * User avatar'ını IMAGE_SERVER'a yükler
     * Ana projeden IMAGE_SERVER'a HTTP isteği gönderir
     *
     * @param \Illuminate\Http\UploadedFile $file Yüklenecek dosya
     * @param \App\Models\User $user User modeli
     * @return array ['original' => path, 'thumbnail' => path, 'media' => media object] veya exception fırlatır
     */
    public static function uploadUserAvatarToImageServer($file, $user)
    {
        // Dosya adı oluştur
        $ext = strtolower($file->getClientOriginalExtension());
        $filename = \App\Http\Controllers\Helpers\GeneralHelper::fixName($user->name ?? 'user') . "_" . date('YmdHis') . "." . $ext;
        
        // Storage path: users
        $storagePath = 'users';
        
        // Customer ve website ID'leri al
        $customerId = $user->customer_id ?? Session::get('customer_id');
        $websiteId = $user->website_id ?? Session::get('website_id');
        
        // uploadToImageServer metodunu kullan
        return self::uploadToImageServer(
            $file,
            $storagePath,
            $filename,
            $customerId,
            $websiteId,
            null, // post_id
            $user->id // user_id
        );
    }

    public static function deleteFromImageServer($id)
    {
        // IMAGE_SERVER - env'den al
        $imageServer = config('app.image_server') ?: env('IMAGE_SERVER');

        $imageServerToken = env('IMAGE_SERVER_TOKEN');
        if (!$imageServerToken) {
            throw new \Exception('IMAGE_SERVER_TOKEN not ready');
        }

        try {
            // URL'yi temizle (sonundaki slash'ı kaldır)
            $imageServer = rtrim($imageServer, '/');
            $deleteUrl = $imageServer . '/api/delete/' . $id;

            // Log::info('IMAGE_SERVER silme başladı', [
            //     'id' => $id,
            //     'deleteUrl' => $deleteUrl
            // ]);

            // HTTP DELETE isteği gönder
            $context = stream_context_create([
                'http' => [
                    'method' => 'DELETE',
                    'header' => [
                        'x-api-token: ' . $imageServerToken
                    ],
                    'timeout' => 30,
                    'ignore_errors' => true
                ]
            ]);

            // HTTP DELETE isteği gönder
            $response = @file_get_contents($deleteUrl, false, $context);

            // HTTP response header'larını al
            $httpResponseHeader = isset($http_response_header) ? $http_response_header : [];
            $statusCode = 500;

            if (!empty($httpResponseHeader)) {
                preg_match('/HTTP\/\d\.\d\s+(\d+)/', $httpResponseHeader[0], $matches);
                if (isset($matches[1])) {
                    $statusCode = (int)$matches[1];
                }
            }

            if ($response === false || $statusCode < 200 || $statusCode >= 300) {
                $errorMessage = $response ?: 'HTTP request failed';
                Log::error('IMAGE_SERVER silme hatası', [
                    'status' => $statusCode,
                    'error' => $errorMessage,
                    'response' => $response,
                    'url' => $deleteUrl
                ]);
                throw new \Exception('IMAGE_SERVER delete error (status: ' . $statusCode . '): ' . $errorMessage);
            }

            return true;
        } catch (\Exception $e) {
            Log::error('IMAGE_SERVER silme hatası: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * IMAGE_SERVER'dan dosya URL'i alır
     *
     * @param string $path Dosya yolu
     * @param bool $original Orijinal dosya mı yoksa thumbnail mi
     * @return string URL
     */
    public static function getImageServerUrl($path, $original = false)
    {
        $imageServer = env('IMAGE_SERVER');

        if (!$imageServer) {
            return null;
        }

        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');

        // Path'den 'public/' prefix'ini kaldır
        $cleanPath = str_replace('public/', '', $path);

        // Thumbnail için path'i düzenle
        if (!$original) {
            $pathParts = explode('/', $cleanPath);
            $filename = end($pathParts);
            $directory = implode('/', array_slice($pathParts, 0, -1));
            $thumbnailPath = $directory . '/200' . $filename;
            $cleanPath = $thumbnailPath;
        }

        return $imageServer . '/' . ltrim($cleanPath, '/');
    }

    /**
     * IMAGE_SERVER get-files endpoint URL'i oluşturur (token ile)
     * 
     * @param int $id Media ID
     * @param bool $original Orijinal dosya mı yoksa thumbnail mi
     * @return string URL
     */
    public static function getImageServerFileUrl($id, $original = false)
    {
        $imageServer = env('IMAGE_SERVER');
        $imageServerToken = env('IMAGE_SERVER_TOKEN');

        if (!$imageServer) {
            return null;
        }

        // URL'yi temizle (sonundaki slash'ı kaldır)
        $imageServer = rtrim($imageServer, '/');
        
        // URL oluştur
        $url = $imageServer . '/get-files/' . $id;
        
        // Query parametreleri
        $queryParams = [];
        if ($imageServerToken) {
            $queryParams['token'] = $imageServerToken;
        }
        if ($original) {
            $queryParams['original'] = '1';
        }
        
        if (!empty($queryParams)) {
            $url .= '?' . http_build_query($queryParams);
        }
        
        return $url;
    }

    /**
     * Media dosyasını gösterir
     * IMAGE_SERVER tanımlıysa IMAGE_SERVER'dan çeker, değilse local storage'dan gösterir
     *
     * @param int $id Media ID
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\RedirectResponse|\Illuminate\Http\Response
     */
    public function show($id)
    {
       // appSysLog('info','show media',$id,true);

        try {
            $media = Media::findOrFail($id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Media kaydı bulunamazsa no-image icon döndür
            return $this->returnNoImage();
        }

        // IMAGE_SERVER tanımlıysa IMAGE_SERVER'dan resmi çek (tüm medya dosyaları için)
        $imageServer = env('IMAGE_SERVER');
        if ($imageServer) {
            $imageServer = rtrim($imageServer, '/');
            $imageServerToken = env('IMAGE_SERVER_TOKEN');

            // Orijinal resmi mi yoksa thumbnail mi gösterilecek?
            $showOriginal = request()->get('original', false);

            // IMAGE_SERVER'daki get-files endpoint'ine yönlendir
            // Token'ı query parameter olarak ekle (img src için gerekli)
            $imageUrl = $imageServer . '/get-files/' . $id;
            $queryParams = [];
            if ($imageServerToken) {
                $queryParams['token'] = $imageServerToken;
            }
            if ($showOriginal) {
                $queryParams['original'] = '1';
            }
            if (!empty($queryParams)) {
                $imageUrl .= '?' . http_build_query($queryParams);
            }

            // IMAGE_SERVER'a redirect et
            return redirect($imageUrl);
        }

        // IMAGE_SERVER yoksa local storage'dan göster
        $showOriginal = request()->get('original', false);

        // Path'te public/ prefix'i yoksa ekle
        $path = $media->path;
        if (!str_starts_with($path, 'public/')) {
            $path = 'public/' . $path;
        }

        if ($showOriginal) {
            // Orijinal resmi göster
            $filePath = storage_path('app/' . $path);
        } else {
            // Resize edilmiş dosyayı göster (200px)
            // Path formatı: public/users/filename.jpg veya public/customers/.../filename.jpg
            // Resize edilmiş: public/users/200filename.jpg veya public/customers/.../200filename.jpg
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
            appSysLog('error', 'Media dosya bulunamadı (show)', [
                'media_id' => $id,
                'path' => $media->path,
                'filePath' => $filePath
            ], true);
            return $this->returnNoImage();
        }

        return response()->file($filePath);
    }

    /**
     * No-image icon döndürür
     */
    private function returnNoImage()
    {
        // SVG no-image icon oluştur
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="200" height="200" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="3" width="18" height="18" rx="2" ry="2" fill="#f0f0f0" stroke="#ccc"/>
            <circle cx="8.5" cy="8.5" r="1.5" fill="#ccc"/>
            <polyline points="21 15 16 10 5 21" stroke="#ccc" stroke-width="2"/>
        </svg>';

        return response($svg, 200)
            ->header('Content-Type', 'image/svg+xml')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate');
    }

    /**
     * Media dosyasını gösterir (IMAGE_SERVER'da çalışır)
     * GET /get-files/{id}
     * Dışarıdan gelen istekler IMAGE_SERVER_TOKEN ile doğrulanır
     * Token header (x-api-token) veya query parameter (token) olarak gönderilebilir
     *
     * @param int $id Media ID
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\Response
     */
    public function getFile($id)
    {
        // x-api-token kontrolü - IMAGE_SERVER_TOKEN ile doğrulama
        // Header'dan veya query parameter'dan token alınabilir (img src için query parameter kullanılır)
        $token = request()->header('x-api-token') ?: request()->query('token');
        $expectedToken = env('IMAGE_SERVER_TOKEN');
        
        if (!$expectedToken) {
            appSysLog('error', 'IMAGE_SERVER_TOKEN env\'de tanımlı değil (getFile)', [
                'media_id' => $id
            ], true);
            abort(500, 'Server configuration error');
        }
        
        // Token kontrolü - header veya query parameter'dan gelen token'ı kontrol et
        if (!$token || $token !== $expectedToken) {
            appSysLog('error', 'IMAGE_SERVER_TOKEN doğrulama hatası (getFile)', [
                'media_id' => $id,
                'token_provided' => $token ? 'var' : 'yok',
                'token_source' => request()->header('x-api-token') ? 'header' : (request()->query('token') ? 'query' : 'yok')
            ], true);
            abort(401, 'Unauthorized - Invalid token');
        }

        try {
            $media = Media::findOrFail($id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            // Media kaydı bulunamazsa no-image icon döndür
            appSysLog('error', 'Media kaydı bulunamadı (getFile)', [
                'media_id' => $id,
                'error' => $e->getMessage()
            ], true);
            return $this->returnNoImage();
        }

        try {

            // Orijinal resmi mi yoksa thumbnail mi gösterilecek?
            $showOriginal = request()->get('original', false);

            // Path'te public/ prefix'i yoksa ekle
            $path = $media->path;
            if (!str_starts_with($path, 'public/')) {
                $path = 'public/' . $path;
            }

            if ($showOriginal) {
                // Orijinal resmi göster
                $filePath = storage_path('app/' . $path);
            } else {
                // Resize edilmiş dosyayı göster (200px)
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

            // Debug bilgisi


            // Debug bilgisi


            if (!file_exists($filePath)) {
                appSysLog('error', 'Media dosya bulunamadı (getFile)', [
                    'media_id' => $id,
                    'path' => $media->path ?? null,
                    'filePath' => $filePath
                ], true);
                return $this->returnNoImage();
            }

            // Dosya okunabilirliğini kontrol et
            if (!is_readable($filePath)) {
                appSysLog('error', 'Media dosya okunamıyor (getFile)', [
                    'media_id' => $id,
                    'filePath' => $filePath
                ], true);
                return $this->returnNoImage();
            }

            // MIME type'ı kontrol et
            $mimeType = $media->mime_type ?? mime_content_type($filePath);

            return response()->file($filePath, [
                'Content-Type' => $mimeType,
            ]);
        } catch (\Exception $e) {
            appSysLog('error', 'Media dosya gösterim hatası', [
                'media_id' => $id,
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ], true);
            abort(500, 'Dosya gösterim hatası: ' . $e->getMessage());
        }
    }

    /**
     * ProductMedia dosyasını gösterir
     * IMAGE_SERVER tanımlıysa IMAGE_SERVER'dan çeker, değilse local storage'dan gösterir
     *
     * @param int $id ProductMedia ID
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse|\Illuminate\Http\RedirectResponse|\Illuminate\Http\Response
     */
    public function getProductFile($id)
    {
        try {
            $productMedia = \App\Models\ProductMedia::findOrFail($id);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->returnNoImage();
        }

        // IMAGE_SERVER tanımlıysa IMAGE_SERVER'dan resmi çek (ana projede çalışır)
        $imageServer = env('IMAGE_SERVER');
        if ($imageServer) {
            $imageServer = rtrim($imageServer, '/');

            // Orijinal resmi mi yoksa thumbnail mi gösterilecek?
            $showOriginal = request()->get('original', false);

            // IMAGE_SERVER'daki get-product-file endpoint'ine yönlendir
            $imageUrl = $imageServer . '/api/get-product-file/' . $id;
            if ($showOriginal) {
                $imageUrl .= '?original=1';
            }

            // IMAGE_SERVER'a redirect et
            return redirect($imageUrl);
        }

        // IMAGE_SERVER yoksa local storage'dan göster
        $showOriginal = request()->get('original', false);

        // Path'te public/ prefix'i yoksa ekle
        $path = $productMedia->path;
        if (!str_starts_with($path, 'public/')) {
            $path = 'public/' . $path;
        }

        if ($showOriginal) {
            // Orijinal resmi göster
            $filePath = storage_path('app/' . $path);
        } else {
            // Resize edilmiş dosyayı göster (200px)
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
            return $this->returnNoImage();
        }

        return response()->file($filePath);
    }
}

