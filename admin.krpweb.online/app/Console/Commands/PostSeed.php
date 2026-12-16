<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Faker\Factory as Faker;
use App\Models\Type;
use App\Models\Post;
use App\Models\Media;
class PostSeed extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:post-seed';
    private $customerId = 8;
    private $websiteId = 8;
  
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * type.fields CSV parçası; DB'de 'title' şeklinde tırnaklı gelebilir — karşılaştırma ve array key için sade alan adı
     */
    private function normalizeFieldName(string $field): string
    {
        $field = trim($field);

        return trim($field, "'\"");
    }

private function getImages($limit=3){
    $images = Media::where('customer_id','=', $this->customerId)->where('website_id','=', $this->websiteId)
    ->where('post_id', '!=', 0)
    ->whereNotNull('post_id')
    ->inRandomOrder()
    ->limit($limit)
    ->get();
    return $images;
}            
    private function attachRandomImages(Post $post, $limit=3): void
    {
 $images = $this->getImages($limit);
     $i=1;
      foreach($images as $image){
           Media::create([
            'customer_id' => $this->customerId,
            'website_id' => $this->websiteId,
            'post_id' => $post->id,
            'path' => $image->path,
            'name' => $image->name,
            'mime_type' => $image->mime_type,
            'size' => $image->size,
            'user_id' => $image->user_id,
            'count' => $i ,
           ]);
           $i++;
        }
    }
    /**
     * Execute the console command.
     */
    public function handle()
    {
    
        $langs = ['TR','EN'];
        $faker_tr = Faker::create('tr_TR');
        $faker_en = Faker::create('en_US');
        $limit = 6;
       $given_types = [36];

       $types = Type::whereIn('id', $given_types)->get();

       foreach ($types as $type) { 

        $fields = array_map(
            fn ($f) => $this->normalizeFieldName((string) $f),
            explode(',', (string) $type->fields)
        );
        $fields = array_values(array_filter($fields, fn ($f) => $f !== ''));

        foreach($langs as $lang){
            $this->info('Creating posts for type '.$type->name.' and language '.$lang.' with limit '.$limit);

            $faker = $lang == 'TR' ? $faker_tr : $faker_en;
            for($i = 0; $i <$limit; $i++){
            $array = [
                'type_id' => $type->id,
                'customer_id' => $this->customerId,
                'website_id' => $this->websiteId,
                'lang' => $lang,
            ];

         
            foreach($fields as $field){
           //     $this->info('Field: '.$field);
               
                if($field === 'image'){
                    $img = $this->getImages(1)->first();
                    $array['image'] = $img ? (string) $img->id : null;
                }elseif($field === 'youtube_video'){
                    $array['youtube_video'] = 'Z6IWXixhxQQ';
                }elseif($field === 'link'){
                    $array['link'] = $faker->url();
                }elseif($field === 'keywords'){
                    $array['keywords'] = implode(', ', $faker->words(rand(3, 6)));

                }elseif($field === 'prologue' || $field =='description'){
                    $array['prologue'] = $faker->paragraph(rand(6,10 ));
                }elseif($field === 'content' || $field === 'content_2'){
                    $p = null;
                    for($j = 0; $j < rand(6,10); $j++){
                        $p .= "<p>" . $faker->paragraph(rand(6,10 )) . "</p>";
                    }
                    $array[$field] = $p;
   
                }elseif($field === 'title' || $field === 'second_title' || $field === 'third_title'){
                    $array['title'] =  implode(' ', $faker->words(rand(8,15)));
                
                }elseif($field === 'show_home'){
                    $array['show_home'] = rand(0,1);
                }elseif($field === 'count'){
                    $array['count'] = $i+1;
              
               
                }else{
                  //  $array[$field] = $faker->sentence(rand(1,2 ));
                }
            }
            // dd($array); 
            // exit;
            $post = Post::create($array);
            if($type->has_images){
                $this->attachRandomImages($post, rand(2,5));
            }
        }
        }
    }
    }
}
