<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class Product extends Model
{
    use HasFactory,SoftDeletes;
    protected $table = 'products';
    protected $fillable = ['title',  'description','prologue'
    ,'slug','category_id','user_id','youtube_link','verified','verified_by',
    'start_price','count'
    ,'buy_now_price','current_price','bid_price','winner_id','customer_id','website_id'];


    public function bids()
    {
        return $this->hasMany( ProductBid::class, 'product_id')->orderBy('created_at', 'desc');
    }
    public function images()
    {
        return $this->hasMany(ProductMedia::class, 'product_id');
    }

    public function comments()
    {
        // Comments şimdilik ignore ediliyor - Comment modelinde product_id kolonu yok
        // return $this->hasMany(\App\Models\Comment::class, 'product_id')->where('parent_id', 0);
        return $this->hasMany( Comment::class, 'post_id')->where('type', 'product')->where('parent_id', 0);
    }
    public function keywords()
    {
        return $this->belongsToMany(Keyword::class, 'keywordables', 'product_id', 'keyword_id');
    }
    public function category()
    {
        return $this->belongsTo( Category::class, 'category_id');
    }
    public function user()
    {
        return $this->belongsTo( User::class, 'user_id');
    }
    public function winner()
    {
        return $this->belongsTo( User::class, 'winner_id');
    }

    public function verified_by()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function website()
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }

    public function siteItems()
    {
        return $this->morphMany(SiteItem::class, 'itemable');
    }




}
