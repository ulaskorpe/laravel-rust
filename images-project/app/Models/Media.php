<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Media extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'path',
        'name',
        'mime_type',
        'size',
        'customer_id',
        'website_id',
        'post_id',
        'count',
    ];

    /**
     * Media'ya sahip kullanıcı
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }
    public function post()
    {
        return $this->belongsTo(Post::class);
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
