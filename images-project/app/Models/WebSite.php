<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class WebSite extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'web_sites';

    protected $fillable = [
        'customer_id',
        'domain',
        'social_media_links',
        'contact_information',
        'seo_information',
        'template_id',
        'component_list',
        'languages',
        'allow_comments',
        'suspend_data',
        'share_sm',
        'media_library'
      
    ];

    protected $casts = [
        'social_media_links' => 'array',
        'contact_information' => 'array',
        'seo_information' => 'array',
        'component_list' => 'array',
        'languages' => 'array',
        'suspend_data' => 'array', 
        'media_library'=>'array',     
    ];

    /**
     * Müşteri ilişkisi
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Template ilişkisi
     */
    public function template()
    {
        return $this->belongsTo(Template::class, 'template_id');
    }
}
