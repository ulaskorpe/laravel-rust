<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Newsletter (e-posta abone) kayıtları - customer_id ve website_id'ye ait
 */
class Newsletter extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_id',
        'website_id',
        'email',
        'name',
        'ip',
        'sent_at',
        'status',
    ];

    /**
     * Müşteri ilişkisi
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Web sitesi ilişkisi
     */
    public function website()
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }
}
