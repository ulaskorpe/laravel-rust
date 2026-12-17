<?php

namespace App\Observers;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class MediaObserver
{
    /**
     * Handle the Media "deleted" event.
     * Media kaydı silindiğinde sadece count değerlerini güncelle
     * Fiziksel dosya silme yapılmıyor çünkü kütüphane kullanıyoruz
     */
    public function deleted(Media $media): void
    {
        try {
            // Silinen media'nın count değerini ve post_id'sini sakla
            $deletedCount = $media->count;
            $postId = $media->post_id;
            
            // Fiziksel dosya silme yapılmıyor - kütüphane kullanıyoruz
            // Sadece count güncellemesi yapılıyor
            
            // Count güncellemesi: Silinen media'nın count değerinden büyük veya eşit olan tüm kayıtların count'unu 1 azalt
            if ($postId && $deletedCount) {
                Media::where('post_id', $postId)
                    ->where('count', '>=', $deletedCount)
                    ->decrement('count', 1);
            }
        } catch (\Exception $e) {
            // Hata olsa bile devam et, log'a yazılabilir
            Log::error('MediaObserver: Count güncelleme hatası: ' . $e->getMessage());
        }
    }
}
