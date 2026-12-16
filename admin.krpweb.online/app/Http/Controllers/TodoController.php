<?php

namespace App\Http\Controllers;

use App\Models\Calendar;
use App\Models\ToDo;
use App\Models\User;
use App\Models\Counter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Carbon\Carbon;

class TodoController extends Controller
{


    public function index(Request $request, $userId = null)
    {
        $customerId = Session::get('customer_id');
        $userId = $userId ?? $request->input('user_id');
        $status = $request->input('status'); // 'pending' | 'completed' | null (all)
        $urgent = $request->input('urgent'); // '1' | null
        $dateBefore = $request->input('date_before'); // Y-m-d veya Y-m-d H:i:s
        $dateAfter = $request->input('date_after');   // Y-m-d veya Y-m-d H:i:s

        // Seçim yapılmamışsa varsayılan: mevcut ayın 1'i ve son günü
        if (empty($dateAfter)) {
            $dateAfter = Carbon::now()->startOfMonth()->format('Y-m-d');
        }
        if (empty($dateBefore)) {
            $dateBefore = Carbon::now()->endOfMonth()->format('Y-m-d');
        }

        $todos = ToDo::where('is_deleted', false);

        $assignableUsers = collect();
        if ($customerId) {
            $todos->where('customer_id', $customerId);
            $assignableUsers = User::where('customer_id', (int) $customerId)
                ->where('role_id', 2)
                ->orderBy('name')
                ->get();

            if ($userId) {
                $todos->where('user_id', $userId);
            }
        }

        if ($status === 'pending') {
            $todos->whereNull('is_completed');
        } elseif ($status === 'completed') {
            $todos->whereNotNull('is_completed');
        }

        if ($urgent === '1') {
            $todos->where('is_urgent', true);
        }

        // Tarih filtreleri: DB'de date datetime (2026-03-20 17:28:24) olduğu için datetime ile karşılaştır
        // date_after: o gün ve sonrası (>= başlangıç 00:00), date_before: o gün dahil (<= bitiş 23:59:59)
        if ($dateAfter) {
            $todos->where('date', '>=', Carbon::parse($dateAfter)->startOfDay()->format('Y-m-d H:i:s'));
        }
        if ($dateBefore) {
            $todos->where('date', '<=', Carbon::parse($dateBefore)->endOfDay()->format('Y-m-d H:i:s'));
        }

        $todos = $todos->orderBy('date', 'desc')
            ->orderBy('time', 'desc')
            ->get();

        $todoUsers = collect();
        if ($todos->count() > 0) {
            $userIds = $todos->pluck('user_id')->filter()->unique()->values()->all();
            if (!empty($userIds)) {
                $todoUsers = User::whereIn('id', $userIds)->pluck('name', 'id');
            }
        }

        return view('admin_panel.calendar.todo_list', [
            'todos' => $todos,
            'assignableUsers' => $assignableUsers,
            'todoUsers' => $todoUsers,
            'selectedLink' => 'todo',
            'selectedUserId' => $userId,
            'selectedStatus' => $status,
            'selectedUrgent' => $urgent === '1',
            'selectedDateBefore' => $dateBefore,
            'selectedDateAfter' => $dateAfter,
        ]);
    }
    /**
     * Todo listesi sayfasından yeni görev ekler (tarih ile).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'time' => ['nullable', 'date_format:H:i'],
            'user_id' => ['required', 'integer'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        $customerId = Session::get('customer_id');
        if (!$customerId) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => __('calendar.customer_required_text'),
                ], 422);
            }
            return redirect()->route('todo.index')
                ->with('error', __('calendar.customer_required_text'));
        }

        if (!env('DEMO_MODE')) {
        $calendar = Calendar::getOrCreateForDate($validated['date']);

        $todo = new ToDo();
        $todo->user_id = $request->user_id;
        $todo->customer_id = $customerId;
        $todo->calendar_id = $calendar->id;
        $todo->title = $validated['title'];
        $todo->description = $validated['description'] ?? '';
        $todo->date = Carbon::parse($validated['date']);
        $todo->time = $validated['time'] ?? null;
        $todo->is_completed = null;
        $todo->is_deleted = false;
        $todo->is_archived = false;
        $todo->is_important = false;
        $todo->is_urgent = $request->boolean('is_urgent');
        $todo->save();
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'message' => __('calendar.todo_created'),
                'redirect' => route('todo.index'),
            ]);
        }

        return redirect()->route('todo.index')
            ->with('success', __('calendar.todo_created'));
    }

    /**
     * Secili Calendar gunune yeni ToDo kaydi ekler.
     */
    public function storeForCalendar(Request $request, $calendarId)
    {
        $calendar = Calendar::findOrFail((int) $calendarId);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'time' => ['nullable', 'date_format:H:i'],
            'user_id' => ['required', 'integer'],
            'is_important' => ['nullable', 'boolean'],
            'is_urgent' => ['nullable', 'boolean'],
        ]);

        $customerId = Session::get('customer_id');

        // Musteri secili degilse islem yapma
        if (!$customerId) {
            return response()->json([
                'status' => 'error',
                'message' => __('calendar.customer_required_text'),
            ], 422);
        }

        // Secilen kullanicinin bu musteriye ait role_id = 2 oldugunu dogrula
        // $user = User::where('id', $validated['user_id'] ?? 0)
        //     ->where('customer_id', (int) $customerId)
        //     ->where('role_id', 2)
        //     ->firstOrFail();

        if (!env('DEMO_MODE')) {
        $todo = new ToDo();
        $todo->user_id = $request->user_id;
        $todo->customer_id = session()->get('customer_id');
        $todo->calendar_id = $calendar->id;
        $todo->title = $validated['title'];
        // Sqlite tablosunda description nullable degil, bu nedenle bos string gonderiyoruz
        $todo->description = $validated['description'] ?? '';
        $todo->date = Carbon::createFromDate($calendar->year, $calendar->month, $calendar->day);
        $todo->time = $validated['time'] ?? null;
        $todo->is_completed = null;
        $todo->is_deleted = false;
        $todo->is_archived = false;
        $todo->is_important = false;
        $todo->is_urgent = $request->boolean('is_urgent');
        $todo->save();
        }

        if ($request->ajax()) {
            $toDosQuery = ToDo::where('calendar_id', $calendar->id)
                ->where('is_deleted', false);
            if ($customerId !== null && $customerId !== '') {
                $toDosQuery->where('customer_id', (int) $customerId);
            } else {
                $toDosQuery->whereNull('customer_id');
            }
            $toDos = $toDosQuery->orderBy('time')->orderBy('id')->get();

            $dateString = sprintf('%04d-%02d-%02d', $calendar->year, $calendar->month, $calendar->day);

            $visitorQuery = Counter::where('date', $dateString);
            if ($customerId) {
                $visitorQuery->where('customer_id', (int) $customerId);
            }
            $visitorCount = (int) $visitorQuery->sum('count');

            $assignableUsers = User::where('customer_id', (int) $customerId)
                ->where('role_id', 2)
                ->orderBy('name')
                ->get();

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
            ]);
        }

        return redirect()
            ->route('calendar.show-day', ['calendar_id' => $calendar->id])
            ->with('success', __('calendar.todo_created'));
    }

    /**
     * Var olan bir ToDo kaydini gunceller.
     */
    public function update(Request $request, ToDo $todo)
    {
        $calendar = Calendar::findOrFail((int) $todo->calendar_id);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'time' => ['nullable', 'date_format:H:i'],
            'user_id' => ['required', 'integer'],
            'is_urgent' => ['nullable', 'boolean'],
            'is_completed' => ['nullable', 'boolean'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $customerId = Session::get('customer_id');

        if (!$customerId) {
            return response()->json([
                'status' => 'error',
                'message' => __('calendar.customer_required_text'),
            ], 422);
        }

        if (!env('DEMO_MODE')) {
        if (!empty($validated['date'])) {
            $newCalendar = Calendar::getOrCreateForDate($validated['date']);
            $todo->calendar_id = $newCalendar->id;
            $todo->date = Carbon::parse($validated['date']);
        }

        $todo->user_id = $request->user_id;
        $todo->title = $validated['title'];
        $todo->description = $validated['description'] ?? '';
        $todo->time = $validated['time'] ?? null;
        $todo->is_completed = $request->has('is_completed') ? now() : null;
        // Tamamlandiysa acil bayragi otomatik sifirlanir
        $todo->is_urgent = $todo->is_completed ? false : $request->boolean('is_urgent');
        $todo->save();
        }

        if ($request->ajax() && $request->input('redirect') === 'todo') {
            return response()->json([
                'message' => __('calendar.todo_updated_success'),
                'redirect' => route('todo.index'),
            ]);
        }

        if ($request->ajax()) {
            $toDos = ToDo::where('calendar_id', $calendar->id)
                ->where('is_deleted', false)
                ->where('customer_id', (int) $customerId)
                ->orderBy('time')
                ->orderBy('id')
                ->get();

            $dateString = sprintf('%04d-%02d-%02d', $calendar->year, $calendar->month, $calendar->day);

            $visitorQuery = Counter::where('date', $dateString);
            if ($customerId) {
                $visitorQuery->where('customer_id', (int) $customerId);
            }
            $visitorCount = (int) $visitorQuery->sum('count');

            $assignableUsers = User::where('customer_id', (int) $customerId)
                ->where('role_id', 2)
                ->orderBy('name')
                ->get();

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
            ]);
        }

        return redirect()
            ->to($request->input('redirect') === 'todo' ? route('todo.index') : route('calendar.show-day', ['calendar_id' => $calendar->id]))
            ->with('success', __('calendar.todo_updated_success'));
    }

    /**
     * Bir ToDo kaydini tamamlandi olarak isaretler.
     */
    public function complete(Request $request, ToDo $todo)
    {
        $calendar = Calendar::findOrFail((int) $todo->calendar_id);

        if (!env('DEMO_MODE')) {
        $todo->is_completed = now();
        $todo->is_urgent = false;
        $todo->save();
        }

        $customerId = Session::get('customer_id');

        if ($request->ajax() && $request->input('redirect') === 'todo') {
            return response()->json([
                'success' => true,
                'message' => __('calendar.todo_completed_success'),
            ]);
        }

        $toDosQuery = ToDo::where('calendar_id', $calendar->id)
            ->where('is_deleted', false);
        if ($customerId !== null && $customerId !== '') {
            $toDosQuery->where('customer_id', (int) $customerId);
        } else {
            $toDosQuery->whereNull('customer_id');
        }
        $toDos = $toDosQuery->orderBy('time')->orderBy('id')->get();

        if ($request->ajax()) {
            $dateString = sprintf('%04d-%02d-%02d', $calendar->year, $calendar->month, $calendar->day);

            $visitorQuery = Counter::where('date', $dateString);
            if ($customerId) {
                $visitorQuery->where('customer_id', (int) $customerId);
            }
            $visitorCount = (int) $visitorQuery->sum('count');

            $assignableUsers = $customerId ? User::where('customer_id', (int) $customerId)
                ->where('role_id', 2)
                ->orderBy('name')
                ->get() : collect();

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
            ]);
        }

        return redirect()
            ->to($request->input('redirect') === 'todo' ? route('todo.index') : route('calendar.show-day', ['calendar_id' => $calendar->id]))
            ->with('success', __('calendar.todo_completed_success'));
    }

    /**
     * Bir ToDo kaydini siler (soft delete flag ile).
     */
    public function destroy(Request $request, ToDo $todo)
    {
        $calendar = Calendar::findOrFail((int) $todo->calendar_id);

        if (!env('DEMO_MODE')) {
        $todo->is_deleted = true;
        $todo->save();
        }

        $customerId = Session::get('customer_id');

        $toDosQuery = ToDo::where('calendar_id', $calendar->id)
            ->where('is_deleted', false);
        if ($customerId !== null && $customerId !== '') {
            $toDosQuery->where('customer_id', (int) $customerId);
        } else {
            $toDosQuery->whereNull('customer_id');
        }
        $toDos = $toDosQuery->orderBy('time')->orderBy('id')->get();

        if ($request->ajax()) {
            $dateString = sprintf('%04d-%02d-%02d', $calendar->year, $calendar->month, $calendar->day);

            $visitorQuery = Counter::where('date', $dateString);
            if ($customerId) {
                $visitorQuery->where('customer_id', (int) $customerId);
            }
            $visitorCount = (int) $visitorQuery->sum('count');

            $assignableUsers = $customerId ? User::where('customer_id', (int) $customerId)
                ->where('role_id', 2)
                ->orderBy('name')
                ->get() : collect();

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
            ]);
        }

        return redirect()
            ->to($request->input('redirect') === 'todo' ? route('todo.index') : route('calendar.show-day', ['calendar_id' => $calendar->id]))
            ->with('success', __('calendar.todo_deleted_success'));
    }
}
