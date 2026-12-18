<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\MovesMysqlTable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CalendarSeeder extends Seeder
{
    use MovesMysqlTable;

    /**
     * Copy calendar days from mysql into calendar.sqlite and remove the mysql table.
     */
    public function run(): void
    {
        $this->moveTable('calendar', [
            'id',
            'year',
            'month',
            'day',
            'week',
            'week_day',
        ], 'calendar');

        DB::connection('calendar')->table('calendar')->whereNull('weekday')->update([
            'weekday' => DB::raw('week_day'),
        ]);
    }
}
