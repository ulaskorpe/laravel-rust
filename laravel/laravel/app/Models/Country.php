<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    protected $connection = 'locations';

    protected $fillable = [
        'name',
        'iso3',
        'numeric_code',
        'iso2',
        'phonecode',
        'capital',
        'currency',
        'currency_name',
        'currency_symbol',
        'tld',
        'native',
        'region',
        'subregion',
        'timezones',
        'translations',
        'latitude',
        'longitude',
        'emoji',
        'emojiU',
        'flag',
        'wikiDataId',
    ];

    protected $casts = [
        'timezones' => 'array',
        'translations' => 'array',
    ];

    // public function states(){
    // 	return $this->hasMany(State::class);
    // }

    // public function cities(){
    // 	return $this->hasMany(City::class);
    // }

}
