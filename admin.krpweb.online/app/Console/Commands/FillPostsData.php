<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Type;
use App\Models\Post;
use App\Models\Media;
use App\Models\WebSite;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;

class FillPostsData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:fill-posts-data {type_id : The type ID to create posts for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fill posts data for a specific type using faker';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $typeId = $this->argument('type_id');
        
        // Type'ı bul
        $type = Type::find($typeId);
        
        if (!$type) {
            $this->error("Type with ID {$typeId} not found!");
            return 1;
        }
        
        // Eğer type.single = 1 ise işlem yapma
        if ($type->single) {
            $this->info("Type '{$type->name}' is single type. Skipping post creation.");
            return 0;
        }
        
        // Fields array'ini parse et
        $allFields = $this->parseFields($type->fields);
        
        // Sistem alanlarını filtrele (bunlar manuel olarak set ediliyor)
        $systemFields = ['lang', 'type_id', 'customer_id', 'website_id', 'count', 'show_post', 'show_home'];
        $fields = array_filter($allFields, function($field) use ($systemFields) {
            return !in_array($field, $systemFields);
        });
        
        if (empty($fields)) {
            $this->warn("Type '{$type->name}' has no valid fields defined (after filtering system fields). Skipping post creation.");
            return 0;
        }
        
        // Website'i yükle ve languages'i al
        $website = null;
        $languages = ['TR']; // Varsayılan dil
        
        if ($type->website_id) {
            $website = WebSite::find($type->website_id);
            if ($website && !empty($website->languages) && is_array($website->languages)) {
                $languages = $website->languages;
            }
        }
        
        $this->info("Creating posts for type: {$type->name} (ID: {$typeId})");
        $this->info("Fields: " . implode(', ', $fields));
        $this->info("Languages: " . implode(', ', $languages));
        
        // Kaç post oluşturulacağını sor (her dil için)
        $count = $this->ask('How many posts do you want to create per language?', 10);
        
        $totalPosts = $count * count($languages);
        $bar = $this->output->createProgressBar($totalPosts);
        $bar->start();
        
        $created = 0;
        
        // Her dil için döngü
        foreach ($languages as $lang) {
            // Her dil için faker instance oluştur
            $locale = strtolower($lang) === 'tr' ? 'tr_TR' : 'en_US';
            $faker = Faker::create($locale);
            
            // Post'lar create edilmeye başlamadan önce aynı website ve lang değerine sahip posts.count'u al
            $currentCount = Post::where('type_id', $type->id)
                ->where('customer_id', $type->customer_id ?? 0)
                ->where('website_id', $type->website_id ?? 0)
                ->where('lang', $lang)
                ->max('count') ?? 0;
            
            // Her dil için count'u başlat
            for ($i = 0; $i < $count; $i++) {
                try {
                    DB::beginTransaction();
                    
                    // Her iterasyonda +1 ekle
                    $currentCount++;
                    
                    // Post verilerini hazırla
                    $postData = [
                        'type_id' => $type->id,
                        'customer_id' => $type->customer_id ?? 0,
                        'website_id' => $type->website_id ?? 0,
                        'lang' => $lang,
                        'show_post' => 1,
                        'show_home' => 0,
                        'count' => $currentCount,
                    ];
                    
                    // Fields'a göre faker verileri ekle
                    // lang, type_id, customer_id, website_id gibi sistem alanlarını atla
                    $systemFields = ['lang', 'type_id', 'customer_id', 'website_id', 'count', 'show_post', 'show_home'];
                    
                    foreach ($fields as $field) {
                        // Sistem alanlarını atla, bunlar zaten manuel olarak set ediliyor
                        if (in_array($field, $systemFields)) {
                            continue;
                        }
                        
                        $postData[$field] = $this->generateFakerData($faker, $field, $lang);
                    }
                    
                    // Post oluştur
                    $post = Post::create($postData);
                    
                    // Eğer fields içinde 'image' varsa
                    if (in_array('image', $fields)) {
                        $imageMedia = $this->getRandomImageMedia($type->customer_id ?? 0, $type->website_id ?? 0);
                        if ($imageMedia) {
                            $post->image = $imageMedia->id;
                            $post->save();
                        }
                    }
                    
                    // Eğer type.has_images = 1 ise
                    if ($type->has_images) {
                        $this->attachRandomImages($post, $type->customer_id ?? 0, $type->website_id ?? 0);
                    }
                    
                    DB::commit();
                    $created++;
                    $bar->advance();
                    
                } catch (\Exception $e) {
                    DB::rollBack();
                    $this->error("\nError creating post for language {$lang}: " . $e->getMessage());
                }
            }
        }
        
        $bar->finish();
        $this->newLine();
        $this->info("Successfully created {$created} posts for type '{$type->name}' ({$count} posts per language)");
        
        return 0;
    }
    
    /**
     * Parse fields string to array
     */
    private function parseFields(?string $fields): array
    {
        if (empty($fields)) {
            return [];
        }
        
        return collect(explode(',', $fields))
            ->map(fn ($field) => trim($field, " '"))
            ->filter()
            ->values()
            ->all();
    }
    
    /**
     * Generate faker data for a field
     */
    private function generateFakerData($faker, string $field, string $lang = 'TR'): string
    {
        switch ($field) {
            case 'title':
            case 'second_title':
            case 'third_title':
                return $faker->sentence(rand(1,2 ));
            
            case 'content':
                return $faker->sentence(rand(6,10 ));
            case 'content_2':
                return $faker->sentence(rand(6,10 ));
            case 'description':
                return $faker->sentence(rand(1,2 ));
            case 'prologue':
                return $faker->sentence(rand(1,2 ));
            case 'keywords':
                return implode(', ', $faker->words(rand(3, 6)));
            
            case 'link':
                return $faker->url();
            
            case 'youtube_video':
                return 'LuXfF9XBe9w';
            
            case 'image':
                // Image field'ı için şimdilik boş bırak, sonra media'dan seçilecek
                return 0;
            
 
  
            default:
                return "";
        }
    }
    
    /**
     * Get random image media for same customer and website
     */
    private function getRandomImageMedia($customerId, $websiteId): ?Media
    {
        return Media::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->where('post_id', '!=', 0)
            ->whereNotNull('post_id')
            ->inRandomOrder()
            ->first();
    }
    
    /**
     * Attach random images to post
     */
    private function attachRandomImages(Post $post, $customerId, $websiteId): void
    {
        // Aynı customer ve website'e ait media kayıtlarından random 3-4 tane seç
        $mediaCount = rand(3, 4);
        
        $mediaItems = Media::where('customer_id', $customerId)
            ->where('website_id', $websiteId)
            ->inRandomOrder()
            ->limit($mediaCount)
            ->get();
        
        if ($mediaItems->isEmpty()) {
            $this->warn("\nNo media found for customer_id: {$customerId}, website_id: {$websiteId}");
            return;
        }
        
        // Media kayıtlarını post'a bağla
        foreach ($mediaItems as $index => $media) {
            $media->post_id = $post->id;
            $media->count = $index + 1;
            $media->save();
        }
        
        $this->line("\nAttached {$mediaItems->count()} images to post ID: {$post->id}");
    }
}
