<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Calendar extends Model
{
    use HasFactory;

    protected $connection = 'calendar';

    protected $table = 'calendar';

    public $timestamps = false;

    protected $fillable = [
        'year',
        'month',
        'week',
        'day',
        'week_day',
        'weekday',
    ];

    protected $casts = [
        'year' => 'integer',
        'month' => 'integer',
        'week' => 'integer',
        'day' => 'integer',
    ];

    /**
     * Verilen tarih (Y-m-d) için takvim kaydını getirir veya oluşturur.
     */
    public static function getOrCreateForDate(string $dateString): self
    {
        $dt = Carbon::parse($dateString);
        $year = (int) $dt->year;
        $month = (int) $dt->month;
        $day = (int) $dt->day;
        $week = (int) $dt->weekOfYear;
        $weekday = strtolower($dt->format('l'));

        return self::firstOrCreate(
            [
                'year' => $year,
                'month' => $month,
                'day' => $day,
            ],
            [
                'week' => $week,
                'week_day' => $weekday,
                'weekday' => $weekday,
            ]
        );
    }
}
