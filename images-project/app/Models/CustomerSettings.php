<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class CustomerSettings extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'receive_messages',
        'receive_comments_as_email',
    ];

    protected $casts = [
        'receive_messages' => 'boolean',
        'receive_comments_as_email' => 'boolean',
    ];

    /**
     * Müşteri ilişkisi
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
