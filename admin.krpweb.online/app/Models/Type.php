<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Type extends Model
{
    use HasFactory,SoftDeletes;


    protected $fillable = [
        'customer_id',
        'website_id',
        'name',
        'title',
        'description',
        'slug',
        'fields',
        'single','resize_array','children',
        'active',
        'has_keywords',
        'has_images',
        'show_in_menu','count','icon','share_sm'
    ];

    protected $casts = [
        'single' => 'boolean',
        'active' => 'boolean',
        'title'=>'array',
        'description' => 'array',
        'has_keywords' => 'boolean',
        'has_images' => 'boolean',
        'show_in_menu' => 'boolean',
    ];
    /**
     * A type has many posts.
     */


    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
    public function website()
    {
        return $this->belongsTo(WebSite::class);
    }
    public function posts()
    {
        return $this->hasMany(Post::class);
    }
    public function resizeFields()
    {
        return $this->hasMany(ResizeField::class);
    }
}
