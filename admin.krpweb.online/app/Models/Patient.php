<?php

namespace App\Models;

use App\Models\City;
use App\Models\Country;
use App\Models\State;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Scopes\CustomerScope;
 
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\SoftDeletes;
 
class Patient extends Model {


    use HasApiTokens, Notifiable, SoftDeletes;

    protected $connection = 'mysql';    // switch connection

    protected $table = 'patients';

    protected $fillable = [
        'uuid',
        'name',
        'phone',
        'email',
        'tckn',
        'image_url',
        'birthday',
        'address',
        'country_id',
        'state_id',
        'city_id',
        'zipcode',
        'language',
        'currency',
        'genre',
        'json_data',
        'update_history',
        'customer_id',
        'password'
    ];

    protected $dates = [
        'birthday'
    ];

    protected $casts = [
        'json_data' => 'array',
        'language' => 'array',
        'update_history' => 'array',
    ];

    protected $hidden = [
        'customer_id',
        'update_history'
    ];


 

  
   
}
