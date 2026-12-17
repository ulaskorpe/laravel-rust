<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Counter;
use App\Models\Customer;
use App\Models\User;
use App\Models\WebSite;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class DashboardMetrics
{
    /**
     * Cached visit series and the filters this account is allowed to use.
     *
     * @param  array<string, mixed>  $input
     * @return array{series: array<int, array{date: string, visits: int, visitors: int}>, countries: array<int, string>, cities: array<int, string>, breakdown: string, places: array<int, array{label: string, visits: int}>, customers: array<int, array{id: int, name: string}>, companies: array<int, array{id: int, name: string, customer_id: int}>, websites: array<int, array{id: int, domain: string, company_id: int}>, scopes: array{customer: bool, company: bool}, start: string, end: string}
     */
    public function show(User $user, array $input = []): array
    {
        $catalog = $this->catalog($user);
        $filters = $this->filters($catalog, $input);
        $view = $this->view($user, $catalog, $filters);

        return [
            'series' => $view['series'],
            'countries' => $view['countries'],
            'cities' => $view['cities'],
            'breakdown' => $view['breakdown'],
            'places' => $view['places'],
            'customers' => $catalog['customers'],
            'companies' => $catalog['companies'],
            'websites' => $catalog['websites'],
            'scopes' => $catalog['scopes'],
            'start' => $filters['start'],
            'end' => $filters['end'],
        ];
    }

    /**
     * Drop this account's dashboard cache and build it again.
     *
     * @param  array<string, mixed>  $input
     * @return array{series: array<int, array{date: string, visits: int, visitors: int}>, countries: array<int, string>, cities: array<int, string>, breakdown: string, places: array<int, array{label: string, visits: int}>, customers: array<int, array{id: int, name: string}>, companies: array<int, array{id: int, name: string, customer_id: int}>, websites: array<int, array{id: int, domain: string, company_id: int}>, scopes: array{customer: bool, company: bool}, start: string, end: string}
     */
    public function refresh(User $user, array $input = []): array
    {
        $this->forget($user);

        return $this->show($user, $input);
    }

    /**
     * Remove every dashboard cache entry stored for the account.
     */
    public function forget(User $user): void
    {
        $indexKey = $this->key($user, 'index');
        $index = Cache::get($indexKey, []);

        if (is_array($index)) {
            foreach ($index as $suffix) {
                Cache::forget($this->key($user, (string) $suffix));
            }
        }

        Cache::forget($indexKey);
    }

    public function stored(User $user): bool
    {
        $index = Cache::get($this->key($user, 'index'), []);

        return is_array($index) && $index !== [];
    }

    /**
     * @return array{customers: array<int, array{id: int, name: string}>, companies: array<int, array{id: int, name: string, customer_id: int}>, websites: array<int, array{id: int, domain: string, company_id: int}>, scopes: array{customer: bool, company: bool}}
     */
    private function catalog(User $user): array
    {
        return $this->remember($user, 'catalog', function () use ($user): array {
            $websites = $this->websites($user);

            if ($user->isStaff()) {
                $companies = $user->visibleCompanies()->orderBy('name')->get(['id', 'name', 'customer_id']);
            } elseif ($user->company_id) {
                $companies = Company::query()->whereKey($user->company_id)->get(['id', 'name', 'customer_id']);
            } else {
                $companies = collect();
            }

            if ($user->isSuperAdmin()) {
                $customers = Customer::query()->orderBy('name')->get(['id', 'name']);
            } else {
                $customerId = $user->tenantCustomerId();
                $customers = $customerId > 0
                    ? Customer::query()->whereKey($customerId)->get(['id', 'name'])
                    : collect();
            }

            return [
                'customers' => $customers->map(fn (Customer $customer): array => [
                    'id' => $customer->id,
                    'name' => $customer->name,
                ])->values()->all(),
                'companies' => $companies->map(fn (Company $company): array => [
                    'id' => $company->id,
                    'name' => $company->name,
                    'customer_id' => (int) $company->customer_id,
                ])->values()->all(),
                'websites' => $websites->map(fn ($website): array => [
                    'id' => (int) $website->id,
                    'domain' => (string) $website->domain,
                    'company_id' => (int) $website->company_id,
                ])->values()->all(),
                'scopes' => [
                    'customer' => $user->isSuperAdmin(),
                    'company' => $user->isStaff(),
                ],
            ];
        });
    }

    /**
     * @return Collection<int, WebSite>
     */
    private function websites(User $user): Collection
    {
        $query = $user->visibleWebsites()->orderBy('domain');

        if (! $user->isStaff()) {
            $query->where('company_id', $user->company_id ?? 0);
        }

        return $query->get(['id', 'domain', 'company_id']);
    }

    /**
     * @param  array{customers: array<int, array{id: int, name: string}>, companies: array<int, array{id: int, name: string, customer_id: int}>, websites: array<int, array{id: int, domain: string, company_id: int}>, scopes: array{customer: bool, company: bool}}  $catalog
     * @param  array<string, mixed>  $input
     * @return array{customer_id: int|null, company_id: int|null, website_id: int|null, country: string|null, city: string|null, start: string, end: string}
     */
    private function filters(array $catalog, array $input): array
    {
        $end = $this->day($input['end'] ?? null, now()->toDateString(), 'end');
        $start = $this->day($input['start'] ?? null, $end->subDays(30)->toDateString(), 'start');

        if ($start->gt($end)) {
            throw ValidationException::withMessages([
                'end' => __('The end date must be on or after the start date.'),
            ]);
        }

        if ($start->addYear()->lt($end)) {
            throw ValidationException::withMessages([
                'end' => __('The date range may not be longer than a year.'),
            ]);
        }

        $customerId = $this->optionalId($input['customer_id'] ?? null);
        $companyId = $this->optionalId($input['company_id'] ?? null);
        $websiteId = $this->optionalId($input['website_id'] ?? null);

        if ($customerId !== null && ! collect($catalog['customers'])->contains('id', $customerId)) {
            throw ValidationException::withMessages([
                'customer_id' => __('The selected customer is invalid.'),
            ]);
        }

        if ($companyId !== null && ! collect($catalog['companies'])->contains('id', $companyId)) {
            throw ValidationException::withMessages([
                'company_id' => __('The selected company is invalid.'),
            ]);
        }

        if ($websiteId !== null && ! collect($catalog['websites'])->contains('id', $websiteId)) {
            throw ValidationException::withMessages([
                'website_id' => __('The selected website is invalid.'),
            ]);
        }

        $country = $this->optionalText($input['country'] ?? null);
        $city = $country === null ? null : $this->optionalText($input['city'] ?? null);

        return [
            'customer_id' => $customerId,
            'company_id' => $companyId,
            'website_id' => $websiteId,
            'country' => $country,
            'city' => $city,
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
        ];
    }

    /**
     * @param  array{customers: array<int, array{id: int, name: string}>, companies: array<int, array{id: int, name: string, customer_id: int}>, websites: array<int, array{id: int, domain: string, company_id: int}>, scopes: array{customer: bool, company: bool}}  $catalog
     * @param  array{customer_id: int|null, company_id: int|null, website_id: int|null, country: string|null, city: string|null, start: string, end: string}  $filters
     * @return array{series: array<int, array{date: string, visits: int, visitors: int}>, countries: array<int, string>, cities: array<int, string>, breakdown: string, places: array<int, array{label: string, visits: int}>}
     */
    private function view(User $user, array $catalog, array $filters): array
    {
        $suffix = 'places.'.hash('sha256', json_encode($filters) ?: '');

        return $this->remember($user, $suffix, function () use ($catalog, $filters): array {
            $websiteIds = $this->websiteIds($catalog, $filters);
            $base = $this->counters($websiteIds, $filters);
            $countries = $websiteIds === []
                ? []
                : $base->clone()
                    ->whereNotNull('country')
                    ->where('country', '!=', '')
                    ->distinct()
                    ->orderBy('country')
                    ->pluck('country')
                    ->map(fn (mixed $country): string => (string) $country)
                    ->values()
                    ->all();

            if ($filters['country'] !== null && ! in_array($filters['country'], $countries, true)) {
                throw ValidationException::withMessages([
                    'country' => __('The selected country is invalid.'),
                ]);
            }

            $cities = $filters['country'] === null || $websiteIds === []
                ? []
                : $base->clone()
                    ->where('country', $filters['country'])
                    ->whereNotNull('city')
                    ->where('city', '!=', '')
                    ->distinct()
                    ->orderBy('city')
                    ->pluck('city')
                    ->map(fn (mixed $city): string => (string) $city)
                    ->values()
                    ->all();

            if ($filters['city'] !== null && ! in_array($filters['city'], $cities, true)) {
                throw ValidationException::withMessages([
                    'city' => __('The selected city is invalid.'),
                ]);
            }

            $rows = $websiteIds === []
                ? collect()
                : $base->clone()
                    ->when($filters['country'] !== null, fn ($query) => $query->where('country', $filters['country']))
                    ->when($filters['city'] !== null, fn ($query) => $query->where('city', $filters['city']))
                    ->selectRaw('counters.date as day, SUM(counters.count) as visits, COUNT(DISTINCT counters.ip_address) as visitors')
                    ->groupBy('counters.date')
                    ->orderBy('counters.date')
                    ->get();

            $byDate = [];

            foreach ($rows as $row) {
                $byDate[substr((string) $row->day, 0, 10)] = $row;
            }

            $series = [];
            $cursor = CarbonImmutable::parse($filters['start']);
            $last = CarbonImmutable::parse($filters['end']);

            while ($cursor->lte($last)) {
                $day = $cursor->toDateString();
                $row = $byDate[$day] ?? null;
                $series[] = [
                    'date' => $day,
                    'visits' => (int) ($row->visits ?? 0),
                    'visitors' => (int) ($row->visitors ?? 0),
                ];
                $cursor = $cursor->addDay();
            }

            return [
                'series' => $series,
                'countries' => $countries,
                'cities' => $cities,
                'breakdown' => $filters['country'] === null ? 'country' : 'city',
                'places' => $this->places($base, $filters, $websiteIds),
            ];
        });
    }

    /**
     * Visit totals for the pie chart. A chosen country switches the slices from countries to that country's cities.
     * The city filter stays on the line chart and does not collapse these slices.
     *
     * @param  Builder<Counter>  $base
     * @param  array{customer_id: int|null, company_id: int|null, website_id: int|null, country: string|null, city: string|null, start: string, end: string}  $filters
     * @param  array<int, int>  $websiteIds
     * @return array<int, array{label: string, visits: int}>
     */
    private function places(Builder $base, array $filters, array $websiteIds): array
    {
        if ($websiteIds === []) {
            return [];
        }

        $column = $filters['country'] === null ? 'country' : 'city';

        return $base->clone()
            ->when($filters['country'] !== null, fn (Builder $query) => $query->where('country', $filters['country']))
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->selectRaw($column.' as label, SUM(counters.count) as visits')
            ->groupBy($column)
            ->orderByDesc('visits')
            ->orderBy('label')
            ->get()
            ->map(fn (mixed $row): array => [
                'label' => (string) $row->label,
                'visits' => (int) $row->visits,
            ])
            ->all();
    }

    /**
     * Visits inside the selected customer, company, website and dates.
     * Country and city stay out of this query so their lists do not collapse.
     *
     * @param  array<int, int>  $websiteIds
     * @param  array{customer_id: int|null, company_id: int|null, website_id: int|null, country: string|null, city: string|null, start: string, end: string}  $filters
     */
    private function counters(array $websiteIds, array $filters): Builder
    {
        return Counter::query()
            ->whereIn('website_id', $websiteIds === [] ? [0] : $websiteIds)
            ->whereDate('date', '>=', $filters['start'])
            ->whereDate('date', '<=', $filters['end']);
    }

    /**
     * @param  array{customers: array<int, array{id: int, name: string}>, companies: array<int, array{id: int, name: string, customer_id: int}>, websites: array<int, array{id: int, domain: string, company_id: int}>, scopes: array{customer: bool, company: bool}}  $catalog
     * @param  array{customer_id: int|null, company_id: int|null, website_id: int|null, start: string, end: string}  $filters
     * @return array<int, int>
     */
    private function websiteIds(array $catalog, array $filters): array
    {
        $websites = collect($catalog['websites']);

        if ($filters['customer_id'] !== null) {
            $companyIds = collect($catalog['companies'])
                ->where('customer_id', $filters['customer_id'])
                ->pluck('id');
            $websites = $websites->whereIn('company_id', $companyIds->all());
        }

        if ($filters['company_id'] !== null) {
            $websites = $websites->where('company_id', $filters['company_id']);
        }

        if ($filters['website_id'] !== null) {
            $websites = $websites->where('id', $filters['website_id']);
        }

        return $websites->pluck('id')->map(fn (mixed $id): int => (int) $id)->values()->all();
    }

    private function day(mixed $value, string $fallback, string $field): CarbonImmutable
    {
        $raw = $value === null || $value === '' ? $fallback : (string) $value;

        try {
            return CarbonImmutable::parse($raw)->startOfDay();
        } catch (\Throwable) {
            throw ValidationException::withMessages([
                $field => __('The :attribute is not a valid date.', ['attribute' => $field]),
            ]);
        }
    }

    private function optionalId(mixed $value): ?int
    {
        if ($value === null || $value === '' || (int) $value === 0) {
            return null;
        }

        return (int) $value;
    }

    private function optionalText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    private function remember(User $user, string $suffix, callable $callback): mixed
    {
        $value = Cache::remember($this->key($user, $suffix), $this->ttl(), $callback);
        $indexKey = $this->key($user, 'index');
        $index = Cache::get($indexKey, []);

        if (! is_array($index)) {
            $index = [];
        }

        if (! in_array($suffix, $index, true)) {
            $index[] = $suffix;
            Cache::put($indexKey, $index, $this->ttl());
        }

        return $value;
    }

    private function key(User $user, string $suffix): string
    {
        return 'dashboard.user.'.$user->id.'.'.$suffix;
    }

    private function ttl(): CarbonImmutable
    {
        return CarbonImmutable::now()->addDay();
    }
}
