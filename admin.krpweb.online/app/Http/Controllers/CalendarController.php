<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\Counter;
use App\Models\ToDo;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class CalendarController extends Controller
{
    public function index(Request $request)
    {
        $year = (int) $request->input('year', now()->year);
        $month = (int) $request->input('month', now()->month);
      
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }

        $yearOptions = [];
        for ($i = 0; $i <= 5; $i++) {
            $yearOptions[] = now()->year + $i;
        }

        $monthData = $this->buildMonthData($year, $month);
        $monthData = $this->addDayCountsToMonthData($monthData);
        $yearData = $this->buildYearData($year);

        return view('admin_panel.calendar.index', [
            'year' => $year,
            'month' => $month,
            'yearOptions' => $yearOptions,
            'monthOptions' => range(1, 12),
            'monthData' => $monthData,
            'yearData' => $yearData,
            'selectedLink' => 'calendar',
        ]);
    }

    public function showYear($year)
    {
        $year = (int) $year;
        $yearData = $this->buildYearData($year);

        return view('admin_panel.calendar.show_year', [
            'year' => $year,
            'yearData' => $yearData,
        ]);
    }

    public function showMonth($year, $month)
    {
        $year = (int) $year;
        $month = (int) $month;
        if ($month < 1 || $month > 12) {
            $month = (int) now()->month;
        }

        $monthData = $this->buildMonthData($year, $month);
        $monthData = $this->addDayCountsToMonthData($monthData);

        return view('admin_panel.calendar.show_month', [
            'year' => $year,
            'month' => $month,
            'monthData' => $monthData,
        ]);
    }

    public function showDay($calendarId)
    {
        $calendar = Calendar::findOrFail((int) $calendarId);
        $customerId = Session::get('customer_id');

        $toDosQuery = ToDo::where('calendar_id', $calendar->id)
            ->where('is_deleted', false)
            ->where('customer_id','=',session()->get('customer_id'))
            ;
       
        $toDos = $toDosQuery->orderBy('time')->orderBy('id')->get();

        $dateString = sprintf('%04d-%02d-%02d', $calendar->year, $calendar->month, $calendar->day);
        // Counter icin customer_id var ise bu kritere gore filtrele
        $visitorQuery = Counter::where('date', $dateString);
        if ($customerId) {
            $visitorQuery->where('customer_id', (int) $customerId);
        }
        $visitorCount = (int) $visitorQuery->sum('count');

        // Gunun haftanin hangi gunu oldugunu dil dosyasindan al
        $weekdayRaw = $this->resolveWeekdayName($calendar);
        $weekdayLabel = __('calendar.weekdays.' . $weekdayRaw);

        // ToDo atanabilecek kullanicilar: secili musteriye bagli role_id = 2 olanlar
        $assignableUsers = collect();
        if ($customerId) {
            $assignableUsers = User::where('customer_id', (int) $customerId)
                ->where('role_id', 2)
                ->orderBy('name')
                ->get();
        }

        // ToDo satirlarinda gosterilecek kullanici isimleri (mysql uzerinden)
        $todoUsers = collect();
        if ($toDos->count() > 0) {
            $userIds = $toDos->pluck('user_id')->filter()->unique()->all();
            if (!empty($userIds)) {
                $todoUsers = User::whereIn('id', $userIds)
                    ->pluck('name', 'id');
            }
        }

        return view('admin_panel.calendar.show_day', [
            'calendar' => $calendar,
            'toDos' => $toDos,
            'assignableUsers' => $assignableUsers,
            'currentCustomerId' => $customerId,
            'todoUsers' => $todoUsers,
            'visitorCount' => $visitorCount,
            'weekdayLabel' => $weekdayLabel,
        ]);
    }

    private function buildYearData(int $year): array
    {
        $months = [];
        for ($month = 1; $month <= 12; $month++) {
            $monthRows = Calendar::where('year', $year)
                ->where('month', $month)
                ->orderBy('week')
                ->orderBy('day')
                ->get();

            $months[$month] = [
                'month' => $month,
                'label' => __('calendar.months.' . $month),
                'day_count' => $monthRows->count(),
                'week_count' => $monthRows->pluck('week')->unique()->count(),
                'first_day' => $monthRows->min('day'),
                'last_day' => $monthRows->max('day'),
            ];
        }

        return $months;
    }

    private function buildMonthData(int $year, int $month): array
    {
        $rows = Calendar::where('year', $year)
            ->where('month', $month)
            ->orderBy('week')
            ->orderBy('day')
            ->get();

        $weeks = [];
        foreach ($rows as $row) {
            $weekKey = (int) $row->week;
            $weekdayName = $this->resolveWeekdayName($row);
            $weekdayKey = $this->weekdayToNumber($weekdayName);

            if (!isset($weeks[$weekKey])) {
                $weeks[$weekKey] = [
                    1 => null, 2 => null, 3 => null, 4 => null, 5 => null, 6 => null, 7 => null,
                ];
            }

            $weeks[$weekKey][$weekdayKey] = [
                'id' => (int) $row->id,
                'year' => (int) $row->year,
                'month' => (int) $row->month,
                'week' => (int) $row->week,
                'day' => (int) $row->day, // Ayın günü
                'weekday' => $weekdayName,
            ];
        }

        return [
            'month' => $month,
            'label' => __('calendar.months.' . $month),
            'weeks' => array_values($weeks),
            'rows' => $rows,
            'weekdaysShort' => __('calendar.weekdays_short'),
        ];
    }

    /** Gün hücreleri için görev ve acil görev sayılarını hesaplar (show_day ile aynı customer_id kıstası). */
    private function addDayCountsToMonthData(array $monthData): array
    {
        $rows = $monthData['rows'] ?? collect();
        $calendarIds = $rows->pluck('id')->filter()->unique()->values()->all();
        if (empty($calendarIds)) {
            $monthData['dayCounts'] = [];
            return $monthData;
        }

        $customerId = Session::get('customer_id');
        $query = ToDo::whereIn('calendar_id', $calendarIds)
            ->where('is_deleted', false)
            ->where('customer_id', (int) $customerId);

        $counts = $query
            ->selectRaw('calendar_id, COUNT(*) as todo_count, SUM(CASE WHEN is_urgent = 1 THEN 1 ELSE 0 END) as urgent_count')
            ->groupBy('calendar_id')
            ->get()
            ->keyBy('calendar_id');

        $dayCounts = [];
        foreach ($calendarIds as $id) {
            $row = $counts->get($id);
            $dayCounts[$id] = [
                'todo_count' => $row ? (int) $row->todo_count : 0,
                'urgent_count' => $row ? (int) $row->urgent_count : 0,
            ];
        }
        $monthData['dayCounts'] = $dayCounts;
        return $monthData;
    }

    private function weekdayToNumber(string $weekday): int
    {
        $map = [
            'monday' => 1,
            'tuesday' => 2,
            'wednesday' => 3,
            'thursday' => 4,
            'friday' => 5,
            'saturday' => 6,
            'sunday' => 7,
        ];

        return $map[strtolower(trim($weekday))] ?? 1;
    }

    private function resolveWeekdayName(Calendar $row): string
    {
        $value = $row->week_day ?? $row->weekday ?? '';
        return strtolower(trim((string) $value));
    }
}
