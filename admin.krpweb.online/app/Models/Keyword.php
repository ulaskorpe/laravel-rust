<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Keyword extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'keywords';

    protected $fillable = ['name', 'slug', 'approved','customer_id' ];

    protected static function booted(): void
    {
        static::saving(function (self $keyword) {
            if (! empty($keyword->name)) {
                $keyword->slug = Str::slug($keyword->name);
            }
        });

        static::deleting(function (self $keyword) {
            DB::table('keywordables')->where('keyword_id', $keyword->id)->delete();
        });
    }



    /**
     * Post'lar ile many-to-many ilişki (keywordables pivot tablosu üzerinden)
     * Pivot tablo: keywordables (id, keyword_id, post_id)
     */
    public function posts()
    {
        return $this->belongsToMany(Post::class, 'keywordables', 'keyword_id', 'post_id')
            ->withTimestamps();
    }


}
