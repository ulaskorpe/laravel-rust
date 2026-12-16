<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Message extends Model
{
    use HasFactory ;

    protected $fillable = [
        'customer_id',
        'website_id',
        'from_user_id',
        'to_user_id',
        'subject',
        'message',
        'system_message',
        'is_read',
        'customer_id',
        'website_id',
        'from_deleted',
        'to_deleted',
    ];

    protected $casts = [
        'system_message' => 'boolean',
        'is_read' => 'datetime',
    ];

    public function fromUser()
    {
        return $this->belongsTo(User::class, 'from_user_id');
    }

    public function toUser()
    {
        return $this->belongsTo(User::class, 'to_user_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function website()
    {
        return $this->belongsTo(WebSite::class, 'website_id');
    }
}
