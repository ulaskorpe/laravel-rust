<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Models\Company;
use App\Models\Counter;
use App\Models\Customer;
use App\Models\WebSite;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class CounterController extends Controller
{
    /**
     * @var list<array{0: string, 1: string}>
     */
    private const VISIT_MIN = 1;

    private const VISIT_MAX = 20;

    private const PLACES = [
        ['Turkey', 'Istanbul'],
        ['Turkey', 'Ankara'],
        ['Turkey', 'Izmir'],
        ['Germany', 'Berlin'],
        ['United States', 'New York'],
        ['United Kingdom', 'London'],
        ['France', 'Paris'],
        ['Netherlands', 'Amsterdam'],
    ];

    public function index(ListFilterRequest $request): JsonResponse
    {
        $request->validate([
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
        ]);
        [$start, $end] = $this->range($request, false);
        $query = Counter::query()->orderByDesc('id');

        if ($request->filled('website_id')) {
            $query->where('website_id', $request->integer('website_id'));
        } elseif ($request->filled('company_id')) {
            $query->where('company_id', $request->integer('company_id'));
        } elseif ($request->filled('customer_id')) {
            $companyIds = Company::query()->where('customer_id', $request->integer('customer_id'))->pluck('id');
            $query->whereIn('company_id', $companyIds->isEmpty() ? [0] : $companyIds);
        }

        if ($start !== null) {
            $query->whereDate('date', '>=', $start->toDateString());
        }

        if ($end !== null) {
            $query->whereDate('date', '<=', $end->toDateString());
        }

        if ($search = $request->searchTerm()) {
            $query->where(function ($inner) use ($search): void {
                $inner->where('ip_address', 'like', "%{$search}%")
                    ->orWhere('country', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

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

    public function options(): JsonResponse
    {
        return response()->json([
            'customers' => Customer::query()->orderBy('name')->get(['id', 'name']),
            'companies' => Company::query()->orderBy('name')->get(['id', 'name', 'customer_id']),
            'websites' => WebSite::query()->orderBy('domain')->get(['id', 'domain', 'company_id']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'website_id' => ['nullable', 'integer'],
            'start' => ['required', 'date'],
            'end' => ['required', 'date'],
            'count_min' => ['required', 'integer', 'min:1', 'max:500'],
            'count_max' => ['required', 'integer', 'gte:count_min', 'max:500'],
        ]);

        [$start, $end] = $this->range($request, true);
        $websites = $this->websites($data);
        $rows = [];
        $now = now();

        foreach (CarbonPeriod::create($start, $end) as $day) {
            foreach ($websites as $website) {
                $seen = [];
                $visitors = random_int((int) $data['count_min'], (int) $data['count_max']);

                for ($visitor = 0; $visitor < $visitors; $visitor++) {
                    $place = self::PLACES[array_rand(self::PLACES)];
                    $rows[] = [
                        'company_id' => $website->company_id,
                        'website_id' => $website->id,
                        'ip_address' => $this->uniqueIp($seen),
                        'country' => $place[0],
                        'city' => $place[1],
                        'count' => random_int(self::VISIT_MIN, self::VISIT_MAX),
                        'date' => $day->toDateString(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        foreach (array_chunk($rows, 400) as $chunk) {
            Counter::query()->insert($chunk);
        }

        return response()->json(['created' => count($rows)], 201);
    }

    public function show(int $counter): JsonResponse
    {
        return response()->json([
            'data' => $this->present(new Collection([$this->find($counter)]))->first(),
        ]);
    }

    public function update(Request $request, int $counter): JsonResponse
    {
        $record = $this->find($counter);
        $data = $request->validate([
            'company_id' => ['required', 'integer'],
            'website_id' => ['required', 'integer'],
            'ip_address' => ['required', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'count' => ['required', 'integer', 'min:0'],
            'date' => ['nullable', 'date'],
        ]);
        $this->assertWebsite($data['company_id'], $data['website_id']);
        $record->fill($data);
        $record->save();

        return response()->json([
            'data' => $this->present(new Collection([$record]))->first(),
        ]);
    }

    public function destroy(int $counter): JsonResponse
    {
        $this->find($counter)->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array{0: CarbonImmutable|null, 1: CarbonImmutable|null}
     */
    private function range(Request $request, bool $required): array
    {
        if (! $required && ! $request->filled('start') && ! $request->filled('end')) {
            return [null, null];
        }

        $start = $request->filled('start') ? CarbonImmutable::parse($request->string('start'))->startOfDay() : null;
        $end = $request->filled('end') ? CarbonImmutable::parse($request->string('end'))->startOfDay() : null;

        if ($required && ($start === null || $end === null)) {
            throw ValidationException::withMessages([
                'end' => __('The end date must be on or after the start date.'),
            ]);
        }

        if ($start !== null && $end !== null && $start->gt($end)) {
            throw ValidationException::withMessages([
                'end' => __('The end date must be on or after the start date.'),
            ]);
        }

        if ($start !== null && $end !== null && $start->addYear()->lt($end)) {
            throw ValidationException::withMessages([
                'end' => __('The date range may not be longer than a year.'),
            ]);
        }

        return [$start, $end];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return Collection<int, WebSite>
     */
    private function websites(array $data): Collection
    {
        if (empty($data['customer_id']) && empty($data['company_id']) && empty($data['website_id'])) {
            throw ValidationException::withMessages([
                'website_id' => __('Pick a customer, company, or website.'),
            ]);
        }

        $query = WebSite::query();

        if (! empty($data['website_id'])) {
            $query->whereKey($data['website_id']);
        }

        if (! empty($data['company_id'])) {
            $query->where('company_id', $data['company_id']);
        }

        if (! empty($data['customer_id'])) {
            $customerId = (int) $data['customer_id'];
            $query->whereHas('company', fn ($company) => $company->where('customer_id', $customerId));
        }

        $websites = $query->get(['id', 'company_id']);

        if ($websites->isEmpty()) {
            throw ValidationException::withMessages([
                'website_id' => __('No website matches this selection.'),
            ]);
        }

        return $websites;
    }

    private function assertWebsite(int $companyId, int $websiteId): void
    {
        $website = WebSite::query()->find($websiteId);

        if ($website === null || (int) $website->company_id !== $companyId || ! Company::query()->whereKey($companyId)->exists()) {
            throw ValidationException::withMessages([
                'website_id' => __('The selected website is invalid.'),
            ]);
        }
    }

    private function find(int $id): Counter
    {
        $record = Counter::query()->find($id);

        if ($record === null) {
            abort(404);
        }

        return $record;
    }

    /**
     * @param  Collection<int, Counter>  $records
     * @return Collection<int, array<string, mixed>>
     */
    private function present(Collection $records): Collection
    {
        $companies = Company::query()
            ->whereIn('id', $records->pluck('company_id')->filter()->unique())
            ->get(['id', 'name'])
            ->keyBy('id');
        $websites = WebSite::query()
            ->whereIn('id', $records->pluck('website_id')->filter()->unique())
            ->get(['id', 'domain', 'company_id'])
            ->keyBy('id');

        return $records->map(function (Counter $record) use ($companies, $websites): array {
            $data = $record->attributesToArray();
            $data['date'] = $record->date?->toDateString();
            $data['company'] = $companies->get($record->company_id);
            $data['website'] = $websites->get($record->website_id);

            return $data;
        });
    }

    /**
     * @param  array<string, true>  $seen
     */
    private function uniqueIp(array &$seen): string
    {
        do {
            $ip = sprintf('%d.%d.%d.%d', random_int(1, 223), random_int(0, 255), random_int(0, 255), random_int(1, 254));
        } while (isset($seen[$ip]));

        $seen[$ip] = true;

        return $ip;
    }
}
