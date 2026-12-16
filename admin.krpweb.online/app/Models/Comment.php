<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Comment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'comments';

    protected $fillable = [
        'customer_id',
        'website_id',
        'post_id',
        'parent_id',
        'type',
        'name',
        'email',
        'comment',
        'approved',
    ];

    protected $casts = [
        'approved' => 'boolean',
        'type' => 'enum:product,post',

    ];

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

    /**
     * Post ilişkisi
     */
    public function post()
    {
        return $this->belongsTo(Post::class, 'post_id');
    }

    /**
     * Üst yorum ilişkisi (parent comment)
     */
    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    /**
     * Alt yorumlar ilişkisi (replies)
     */
    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }
}
