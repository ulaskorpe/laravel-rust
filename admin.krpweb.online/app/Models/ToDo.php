<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ToDo extends Model
{
    use HasFactory, SoftDeletes;
    protected $connection = 'todo_sqlite';
    protected $table = 'todos';

    protected $fillable = [
        'user_id',
        'customer_id',
        'calendar_id',
        'title',
        'description',
        'date',
        'time',
        'is_completed',
        'is_deleted',
        'is_archived',
        'is_important',
        'is_urgent',
    ];

    protected $casts = [
        'time' => 'string',
        'is_completed' => 'datetime',
        'is_deleted' => 'boolean',
        'is_archived' => 'boolean',
        'is_important' => 'boolean',
        'is_urgent' => 'boolean',
    ];

    public function calendar()
    {
        return $this->belongsTo(Calendar::class, 'calendar_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
