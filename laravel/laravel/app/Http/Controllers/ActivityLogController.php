<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Models\Activity;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ActivityLogController extends Controller
{
    public function index(ListFilterRequest $request): JsonResponse
    {
        $query = $this->filtered($request, true)->orderByDesc('id');
        $page = $query->paginate($request->perPage());

        return response()->json([
            'data' => $this->present($page->getCollection())->values(),
            'meta' => [
                'total' => $page->total(),
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
            ],
        ]);
    }

    public function users(ListFilterRequest $request): JsonResponse
    {
        $ids = $this->filtered($request, false)
            ->where('causer_type', (new User)->getMorphClass())
            ->whereNotNull('causer_id')
            ->distinct()
            ->pluck('causer_id');

        return response()->json([
            'data' => User::query()->withTrashed()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function options(): JsonResponse
    {
        $subjects = Activity::query()
            ->whereNotNull('subject_type')
            ->distinct()
            ->orderBy('subject_type')
            ->pluck('subject_type')
            ->map(fn (string $type): array => ['type' => $type, 'label' => class_basename($type)])
            ->values();

        return response()->json([
            'log_names' => Activity::query()->whereNotNull('log_name')->distinct()->orderBy('log_name')->pluck('log_name')->values(),
            'events' => Activity::query()->whereNotNull('event')->distinct()->orderBy('event')->pluck('event')->values(),
            'subjects' => $subjects,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $record = Activity::query()->create([
            'log_name' => $data['log_name'] ?? 'manual',
            'description' => $data['description'],
            'event' => $data['event'] ?? null,
            'properties' => $data['properties'] ?? [],
            'causer_type' => $request->user()?->getMorphClass(),
            'causer_id' => $request->user()?->getKey(),
        ]);

        return response()->json([
            'data' => $this->present(new Collection([$record]))->first(),
        ], 201);
    }

    public function show(int $activity): JsonResponse
    {
        return response()->json([
            'data' => $this->present(new Collection([$this->find($activity)]))->first(),
        ]);
    }

    public function update(Request $request, int $activity): JsonResponse
    {
        $record = $this->find($activity);
        $data = $this->validated($request);
        $record->fill([
            'log_name' => $data['log_name'] ?? $record->log_name,
            'description' => $data['description'],
            'event' => $data['event'] ?? null,
            'properties' => $data['properties'] ?? [],
        ]);
        $record->save();

        return response()->json([
            'data' => $this->present(new Collection([$record]))->first(),
        ]);
    }

    public function destroy(int $activity): JsonResponse
    {
        $this->find($activity)->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'log_name' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'event' => ['nullable', 'string', 'max:255'],
            'properties' => ['nullable', 'array'],
        ]);
    }

    /**
     * The user list ignores causer_id so the selected user stays in it.
     *
     * @return Builder<Activity>
     */
    private function filtered(ListFilterRequest $request, bool $withCauser): Builder
    {
        $request->validate([
            'log_name' => ['nullable', 'string', 'max:255'],
            'event' => ['nullable', 'string', 'max:255'],
            'subject_type' => ['nullable', 'string', 'max:255'],
            'causer_id' => ['nullable', 'integer'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
        ]);
        [$start, $end] = $this->range($request);
        $query = Activity::query();

        if ($request->filled('log_name')) {
            $query->where('log_name', $request->string('log_name'));
        }

        if ($request->filled('event')) {
            $query->where('event', $request->string('event'));
        }

        if ($request->filled('subject_type')) {
            $query->where('subject_type', $request->string('subject_type'));
        }

        if ($withCauser && $request->filled('causer_id')) {
            $query->where('causer_type', (new User)->getMorphClass())->where('causer_id', $request->integer('causer_id'));
        }

        if ($start !== null) {
            $query->whereDate('created_at', '>=', $start->toDateString());
        }

        if ($end !== null) {
            $query->whereDate('created_at', '<=', $end->toDateString());
        }

        if ($search = $request->searchTerm()) {
            $query->where(function ($inner) use ($search): void {
                $inner->where('description', 'like', "%{$search}%")
                    ->orWhere('log_name', 'like', "%{$search}%")
                    ->orWhere('event', 'like', "%{$search}%")
                    ->orWhere('subject_type', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null}
     */
    private function range(Request $request): array
    {
        $start = $request->filled('start') ? CarbonImmutable::parse($request->string('start'))->startOfDay() : null;
        $end = $request->filled('end') ? CarbonImmutable::parse($request->string('end'))->startOfDay() : null;

        if ($start !== null && $end !== null && $start->gt($end)) {
            throw ValidationException::withMessages([
                'end' => __('The end date must be on or after the start date.'),
            ]);
        }

        return [$start, $end];
    }

    private function find(int $id): Activity
    {
        $record = Activity::query()->find($id);

        if ($record === null) {
            abort(404);
        }

        return $record;
    }

    /**
     * @param  Collection<int, Activity>  $records
     * @return Collection<int, array<string, mixed>>
     */
    private function present(Collection $records): Collection
    {
        $userIds = $records
            ->filter(fn (Activity $record): bool => $record->causer_type === (new User)->getMorphClass())
            ->pluck('causer_id')
            ->filter()
            ->unique();
        $users = User::query()->whereIn('id', $userIds)->get(['id', 'name'])->keyBy('id');

        return $records->map(function (Activity $record) use ($users): array {
            $causer = $users->get($record->causer_id);

            return [
                'id' => $record->id,
                'log_name' => $record->log_name,
                'description' => $record->description,
                'event' => $record->event,
                'subject_type' => $record->subject_type,
                'subject_id' => $record->subject_id,
                'subject' => $record->subject_type ? class_basename($record->subject_type).' #'.$record->subject_id : null,
                'causer_id' => $record->causer_id,
                'causer_type' => $record->causer_type,
                'causer' => $causer ? ['id' => $causer->id, 'name' => $causer->name] : null,
                'attribute_changes' => $record->attribute_changes?->toArray(),
                'properties' => $record->properties?->toArray() ?? [],
                'created_at' => $record->created_at?->toDateTimeString(),
            ];
        });
    }
}
