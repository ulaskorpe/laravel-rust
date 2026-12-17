<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductMedia extends Model
{
    use HasFactory ;

    protected $table = 'product_media';
    protected $fillable = [
        'user_id',
        'path',
        'name',
        'mime_type',
        'size',
        'customer_id',
        'website_id',
        'product_id',
        'count',
    ];

    /**
     * Media'ya sahip kullanıcı
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function website()
    {
        return $this->belongsTo(WebSite::class);
    }
}
