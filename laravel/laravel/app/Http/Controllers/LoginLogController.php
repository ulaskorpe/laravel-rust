<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Models\LoginLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LoginLogController extends Controller
{
    public function index(ListFilterRequest $request): JsonResponse
    {
        $page = $this->filtered($request, true)->orderByDesc('id')->paginate($request->perPage());
        $users = User::query()
            ->withTrashed()
            ->whereIn('id', $page->getCollection()->pluck('user_id')->filter()->unique())
            ->get(['id', 'name'])
            ->keyBy('id');

        return response()->json([
            'data' => $page->getCollection()->map(fn (LoginLog $log): array => [
                'id' => $log->id,
                'event' => $log->event,
                'email' => $log->email,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'user' => $users->get($log->user_id)?->only(['id', 'name']),
                'created_at' => $log->created_at?->toDateTimeString(),
            ])->values(),
            'meta' => [
                'total' => $page->total(),
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
            ],
        ]);
    }

    public function users(ListFilterRequest $request): JsonResponse
    {
        $query = $this->filtered($request, false)->whereNotNull('user_id');

        if (! $request->filled('event')) {
            $query->where('event', LoginLog::LOGIN);
        }

        $ids = $query->distinct()->pluck('user_id');

        return response()->json([
            'data' => User::query()->withTrashed()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function options(): JsonResponse
    {
        return response()->json([
            'events' => LoginLog::EVENTS,
        ]);
    }

    /**
     * @return Builder<LoginLog>
     */
    private function filtered(ListFilterRequest $request, bool $withUser): Builder
    {
        $request->validate([
            'event' => ['nullable', Rule::in(LoginLog::EVENTS)],
            'user_id' => ['nullable', 'integer'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
        ]);

        if ($request->filled('start') && $request->filled('end') && $request->date('start')->gt($request->date('end'))) {
            throw ValidationException::withMessages([
                'end' => __('The end date must be on or after the start date.'),
            ]);
        }

        $query = LoginLog::query();

        if ($request->filled('event')) {
            $query->where('event', $request->string('event'));
        }

        if ($withUser && $request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        if ($request->filled('start')) {
            $query->whereDate('created_at', '>=', $request->date('start')->toDateString());
        }

        if ($request->filled('end')) {
            $query->whereDate('created_at', '<=', $request->date('end')->toDateString());
        }

        if ($search = $request->searchTerm()) {
            $query->where(function ($inner) use ($search): void {
                $inner->where('email', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('user_agent', 'like', "%{$search}%");
            });
        }

        return $query;
    }
}
