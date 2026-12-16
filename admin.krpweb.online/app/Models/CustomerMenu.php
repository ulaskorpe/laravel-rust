<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerMenu extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'customer_menus';

    protected $fillable = [
        'customer_id',
        'website_id',
        'title',
        'url',
        'icon',
        'count',
        'parent_id'
    ];

    

    protected $casts = [
        'count' => 'integer',
        'title'=>'array',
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
        return $this->belongsTo(WebSite::class);
    }
}
