<?php

namespace Database\Seeders;

use App\Models\Calendar;
use App\Models\ToDo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class EventSeeder extends Seeder
{
    private int $customerId = 7;

    private int $year = 2026;

    private int $month = 3;
//aslında TODO SEEDER
    /**
     * Verilen customer_id için todo'ları siler, year/month takvim günleri için
     * Faker ile kullanıcılara atanmış görevler oluşturur.
     * Bugün için is_completed null; geçmiş günlerde bazıları tamamlanmış (datetime), bazıları null.
     */
    public function run(): void
    {
        $faker = \Faker\Factory::create();

        // 1. Verilen customer_id için tüm todo kayıtlarını sil (kalıcı sil)
        ToDo::where('customer_id', $this->customerId)->forceDelete();

        // 2. Calendar'dan verilen year ve month için günleri al
        $calendars = Calendar::where('year', $this->year)
            ->where('month', $this->month)
            ->orderBy('day')
            ->get();

        if ($calendars->isEmpty()) {
            $this->command->warn("Calendar'da {$this->year}-{$this->month} için kayıt yok. Önce calendar kayıtları oluşturulmalı.");
            return;
        }

        // 3. Müşteriye ait atanabilir kullanıcılar (role_id = 2)
        $userIds = User::where('customer_id', $this->customerId)
            ->where('role_id', 2)
            ->pluck('id')
            ->toArray();

        if (empty($userIds)) {
            $this->command->warn("Customer_id {$this->customerId} için role_id=2 kullanıcı bulunamadı. Todo atanmayacak.");
            return;
        }

        $todayStart = Carbon::now()->startOfDay();
        $created = 0;

        foreach ($calendars as $calendar) {
            $date = Carbon::createFromDate($calendar->year, $calendar->month, $calendar->day);
            $isPast = $date->lt($todayStart);

            // Gün başına 1–4 arası görev
            $count = $faker->numberBetween(1, 4);
            for ($i = 0; $i < $count; $i++) {
                $todo = new ToDo();
                $todo->customer_id = $this->customerId;
                $todo->calendar_id = $calendar->id;
                $todo->user_id = $faker->randomElement($userIds);
                $todo->title = $faker->sentence(3);
                $todo->description = $faker->sentence(5) ;
                $todo->date = $date;
                $todo->time = $faker->optional(0.7)->time('H:i');
                $todo->is_deleted = false;
                $todo->is_archived = false;
                $todo->is_important = false;
                $todo->is_urgent = $faker->boolean(20);

                if ($isPast) {
                    // Geçmiş: bazıları tamamlanmış (datetime), bazıları null
                    $todo->is_completed = $faker->boolean(60)
                        ? $faker->dateTimeBetween($date->toDateTimeString(), 'now')
                        : null;
                } else {
                    // Bugün ve sonrası: hepsi null
                    $todo->is_completed = null;
                }

                $todo->save();
                $created++;
            }
        }

        $this->command->info("EventSeeder: {$created} todo oluşturuldu (customer_id={$this->customerId}, {$this->year}-{$this->month}).");
    }
}
