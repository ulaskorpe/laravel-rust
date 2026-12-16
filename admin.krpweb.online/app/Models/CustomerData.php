<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerData extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'type',
        'count',
        'default',
    ];

    protected $casts = [
        'default' => 'boolean',
    ];

    /**
     * Müşteri ilişkisi
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
