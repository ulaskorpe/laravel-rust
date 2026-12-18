<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\MovesMysqlTable;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    use MovesMysqlTable;

    /**
     * Copy static location tables from mysql into location.sqlite and remove the mysql tables.
     */
    public function run(): void
    {
        $this->moveTable('countries', [
            'id',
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
            'created_at',
            'updated_at',
            'flag',
            'wikiDataId',
        ], 'locations');

        $this->moveTable('cities', [
            'id',
            'name',
        ], 'locations');

        $this->moveTable('towns', [
            'id',
            'city_id',
            'name',
        ], 'locations');

        $this->moveTable('districts', [
            'id',
            'town_id',
            'name',
        ], 'locations');

        $this->moveTable('neighborhoods', [
            'id',
            'district_id',
            'name',
            'postal_code',
        ], 'locations');
    }
}
