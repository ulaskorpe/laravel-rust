<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Post extends Model
{
    use HasFactory,SoftDeletes;
    protected $fillable = ['title','second_title','third_title',
    'content','content_2' ,'type_id'
    ,'keywords','description'
    ,'prologue','link','count' ,'image','youtube_video','video','priority','view_count',
    'lang','show_post','show_home','category_id' ,'customer_id','website_id','copied','view_untill'];

    protected $table = 'posts';

    protected $casts = [
        'view_untill' => 'datetime',
        'copied' => 'boolean',
        'show_post' => 'boolean',
        'show_home' => 'boolean',
        'count' => 'integer',
        'view_count' => 'integer',
        'category_id' => 'integer',
        'customer_id' => 'integer',
    ];

    public function type()
        {
            return $this->belongsTo(Type::class);
        }

        public function images(){
            return $this->hasMany(Media::class, 'post_id')->orderBy('count');
        }

        public function Category()
        {
            // if ($this->parent_id == 0) {
            //   return null;
            // }
            return $this->belongsTo(Category::class, 'category_id');
        }

        /**
         * Alt tip kayıtlarında category_id = üst tipe ait post id
         */
        public function parentPost()
        {
            return $this->belongsTo(Post::class, 'category_id');
        }

    

        // public function tags(){
        //     return $this->belongsToMany(Post::class,'blog_tag');
        // }
        /**
         * Get the child posts.
         */
        public function children()
        {
            return $this->hasMany(Post::class, 'parent_id')
            ->where('lang','=',session()->get('selectedLang'))
            ->orderBy('count');
        }

        public function keywords()
        {
            return $this->belongsToMany(Keyword::class, 'keywordables', 'post_id', 'keyword_id')
                ->withTimestamps();
        }

        /**
         * Müşteri ilişkisi
         */
        public function customer()
        {
            return $this->belongsTo(Customer::class);
        }

        /**
         * Web site ilişkisi
         */
        public function website()
        {
            return $this->belongsTo(WebSite::class, 'website_id');
        }

}
