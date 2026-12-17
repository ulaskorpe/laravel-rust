<?php

namespace App\Observers;

use App\Models\Type;
use App\Models\Post;
use App\Models\WebSite;

class TypeObserver
{
    /**
     * Handle the Type "created" event.
     */
    public function created(Type $type): void
    {
        // Eğer type single = true ise otomatik post oluştur
        if ($type->single == true && $type->customer_id && $type->website_id) {
            // Website'i yükle
            $website = WebSite::find($type->website_id);
            
            // Website'in languages alanını kontrol et
            $languages = [];
            if ($website && $website->languages && is_array($website->languages) && count($website->languages) > 0) {
                $languages = $website->languages;
            } else {
                // Eğer languages yoksa varsayılan olarak TR kullan
                $languages = ['TR'];
            }
            
            // Her dil için bir post oluştur
            foreach ($languages as $lang) {
                // Bu dil için zaten post var mı kontrol et
                $existingPost = Post::where('type_id', $type->id)
                    ->where('customer_id', $type->customer_id)
                    ->where('website_id', $type->website_id)
                    ->where('lang', $lang)
                    ->first();
                
                // Eğer yoksa oluştur
                if (!$existingPost) {
                    Post::create([
                        'type_id' => $type->id,
                        'customer_id' => $type->customer_id,
                        'website_id' => $type->website_id,
                        'title' => $type->name,
                        'lang' => $lang,
                        'show_post' => 0,
                        'show_home' => 0,
                    ]);
                }
            }
        }
    }

    /**
     * Handle the Type "updated" event.
     */
    public function updated(Type $type): void
    {
        //
    }

    /**
     * Handle the Type "deleted" event.
     */
    public function deleted(Type $type): void
    {
        //
    }

    /**
     * Handle the Type "restored" event.
     */
    public function restored(Type $type): void
    {
        //
    }

    /**
     * Handle the Type "force deleted" event.
     */
    public function forceDeleted(Type $type): void
    {
        //
    }
}
