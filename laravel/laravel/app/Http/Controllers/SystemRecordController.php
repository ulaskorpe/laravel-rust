<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Models\City;
use App\Models\Country;
use App\Models\District;
use App\Models\Neighborhood;
use App\Models\Town;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SystemRecordController extends Controller
{
    public function index(ListFilterRequest $request, string $resource): JsonResponse
    {
        $definition = $this->definition($resource);
        $model = $definition['model'];
        $query = $model::query();

        if ($this->relations($resource) !== []) {
            $query->with($this->relations($resource));
        }

        $this->filter($resource, $query, $request);
        $this->search($query, $definition['search'], $request->searchTerm());

        if ($resource === 'countries') {
            $query->select(['id', 'name', 'iso2', 'iso3', 'capital', 'phonecode', 'flag']);
        }

        $page = $query
            ->orderBy($definition['order'], $definition['direction'])
            ->paginate($request->perPage());

        return response()->json([
            'data' => $page->getCollection()->map(fn (Model $record): array => $this->present($record))->values(),
            'meta' => [
                'total' => $page->total(),
                'current_page' => $page->currentPage(),
                'per_page' => $page->perPage(),
            ],
        ]);
    }

    public function options(Request $request, string $resource): JsonResponse
    {
        $this->definition($resource);

        $rows = match ($resource) {
            'cities' => City::query()->orderBy('name')->get(['id', 'name']),
            'towns' => Town::query()
                ->when($request->filled('city_id'), fn (Builder $query) => $query->where('city_id', $request->integer('city_id')))
                ->orderBy('name')
                ->get(['id', 'name', 'city_id']),
            'districts' => District::query()
                ->when($request->filled('town_id'), fn (Builder $query) => $query->where('town_id', $request->integer('town_id')))
                ->orderBy('name')
                ->get(['id', 'name', 'town_id']),
            default => collect(),
        };

        return response()->json(['data' => $rows]);
    }

    public function store(Request $request, string $resource): JsonResponse
    {
        $data = $this->validated($request, $resource);
        $model = $this->definition($resource)['model'];
        $record = $model::query()->create($data);

        return response()->json(['data' => $this->presentSaved($resource, $record)], 201);
    }

    public function show(string $resource, int $record): JsonResponse
    {
        return response()->json(['data' => $this->presentSaved($resource, $this->find($resource, $record))]);
    }

    public function update(Request $request, string $resource, int $record): JsonResponse
    {
        $model = $this->find($resource, $record);
        $model->fill($this->validated($request, $resource));
        $model->save();

        return response()->json(['data' => $this->presentSaved($resource, $model)]);
    }

    public function destroy(string $resource, int $record): JsonResponse
    {
        $model = $this->find($resource, $record);
        $this->ensureDetachable($resource, $model->getKey());
        $model->delete();

        return response()->json(null, 204);
    }

    /**
     * @return array{model: class-string<Model>, search: list<string>, order: string, direction: string}
     */
    private function definition(string $resource): array
    {
        $definitions = [
            'countries' => ['model' => Country::class, 'search' => ['name', 'iso2', 'iso3', 'native', 'capital'], 'order' => 'name', 'direction' => 'asc'],
            'cities' => ['model' => City::class, 'search' => ['name'], 'order' => 'name', 'direction' => 'asc'],
            'towns' => ['model' => Town::class, 'search' => ['name'], 'order' => 'name', 'direction' => 'asc'],
            'districts' => ['model' => District::class, 'search' => ['name'], 'order' => 'name', 'direction' => 'asc'],
            'neighborhoods' => ['model' => Neighborhood::class, 'search' => ['name', 'postal_code'], 'order' => 'name', 'direction' => 'asc'],
        ];

        if (! isset($definitions[$resource])) {
            abort(404);
        }

        return $definitions[$resource];
    }

    private function find(string $resource, int $id): Model
    {
        $class = $this->definition($resource)['model'];
        $model = $class::query()->find($id);

        if ($model === null) {
            abort(404);
        }

        return $model;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $resource): array
    {
        $input = collect($request->all())
            ->map(fn (mixed $value): mixed => $value === '' ? null : $value)
            ->all();

        $data = validator($input, $this->rules($resource))->validate();

        if ($resource === 'countries') {
            $data['timezones'] = $this->jsonValue($data['timezones'] ?? null, 'timezones');
            $data['translations'] = $this->jsonValue($data['translations'] ?? null, 'translations');
            $data['flag'] = (bool) ($data['flag'] ?? true);
        }

        $this->assertParents($resource, $data);

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function rules(string $resource): array
    {
        return match ($resource) {
            'countries' => [
                'name' => ['required', 'string', 'max:100'],
                'iso3' => ['nullable', 'string', 'max:3'],
                'numeric_code' => ['nullable', 'string', 'max:3'],
                'iso2' => ['nullable', 'string', 'max:2'],
                'phonecode' => ['nullable', 'string', 'max:255'],
                'capital' => ['nullable', 'string', 'max:255'],
                'currency' => ['nullable', 'string', 'max:255'],
                'currency_name' => ['nullable', 'string', 'max:255'],
                'currency_symbol' => ['nullable', 'string', 'max:255'],
                'tld' => ['nullable', 'string', 'max:255'],
                'native' => ['nullable', 'string', 'max:255'],
                'region' => ['nullable', 'string', 'max:255'],
                'subregion' => ['nullable', 'string', 'max:255'],
                'timezones' => ['nullable'],
                'translations' => ['nullable'],
                'latitude' => ['nullable', 'numeric'],
                'longitude' => ['nullable', 'numeric'],
                'emoji' => ['nullable', 'string', 'max:191'],
                'emojiU' => ['nullable', 'string', 'max:191'],
                'flag' => ['nullable', 'boolean'],
                'wikiDataId' => ['nullable', 'string', 'max:255'],
            ],
            'cities' => [
                'name' => ['required', 'string', 'max:20'],
            ],
            'towns' => [
                'name' => ['required', 'string', 'max:100'],
                'city_id' => ['required', 'integer'],
            ],
            'districts' => [
                'name' => ['required', 'string', 'max:100'],
                'town_id' => ['required', 'integer'],
            ],
            'neighborhoods' => [
                'name' => ['required', 'string', 'max:255'],
                'district_id' => ['required', 'integer'],
                'postal_code' => ['required', 'string', 'max:20'],
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertParents(string $resource, array $data): void
    {
        if ($resource === 'towns' && ! City::query()->whereKey($data['city_id'])->exists()) {
            throw ValidationException::withMessages(['city_id' => __('The selected city is invalid.')]);
        }

        if ($resource === 'districts' && ! Town::query()->whereKey($data['town_id'])->exists()) {
            throw ValidationException::withMessages(['town_id' => __('The selected town is invalid.')]);
        }

        if ($resource === 'neighborhoods' && ! District::query()->whereKey($data['district_id'])->exists()) {
            throw ValidationException::withMessages(['district_id' => __('The selected district is invalid.')]);
        }
    }

    private function jsonValue(mixed $value, string $field): mixed
    {
        if ($value === null) {
            return null;
        }

        if (is_array($value)) {
            return $value;
        }

        if (! is_string($value)) {
            throw ValidationException::withMessages([$field => __('The :name field must be valid JSON.', ['name' => $field])]);
        }

        $decoded = json_decode($value, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw ValidationException::withMessages([$field => __('The :name field must be valid JSON.', ['name' => $field])]);
        }

        return $decoded;
    }

    private function ensureDetachable(string $resource, int $id): void
    {
        $linked = match ($resource) {
            'cities' => Town::query()->where('city_id', $id)->exists(),
            'towns' => District::query()->where('town_id', $id)->exists(),
            'districts' => Neighborhood::query()->where('district_id', $id)->exists(),
            default => false,
        };

        if ($linked) {
            throw ValidationException::withMessages([
                'record' => __('This record is linked to other records.'),
            ]);
        }
    }

    /**
     * @return list<string>
     */
    private function relations(string $resource): array
    {
        return match ($resource) {
            'towns' => ['city:id,name'],
            'districts' => ['town:id,name,city_id'],
            'neighborhoods' => ['district:id,name,town_id', 'district.town:id,city_id'],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function presentSaved(string $resource, Model $record): array
    {
        $this->loadRecord($resource, $record);

        return $this->present($record);
    }

    private function loadRecord(string $resource, Model $record): void
    {
        if ($this->relations($resource) !== []) {
            $record->load($this->relations($resource));
        }
    }

    private function filter(string $resource, Builder $query, Request $request): void
    {
        if ($resource === 'towns' && $request->filled('city_id')) {
            $query->where('city_id', $request->integer('city_id'));
        }

        if ($resource === 'districts') {
            if ($request->filled('town_id')) {
                $query->where('town_id', $request->integer('town_id'));
            } elseif ($request->filled('city_id')) {
                $query->whereHas('town', fn (Builder $town) => $town->where('city_id', $request->integer('city_id')));
            }
        }

        if ($resource === 'neighborhoods') {
            if ($request->filled('district_id')) {
                $query->where('district_id', $request->integer('district_id'));
            } elseif ($request->filled('town_id')) {
                $query->whereHas('district', fn (Builder $district) => $district->where('town_id', $request->integer('town_id')));
            } elseif ($request->filled('city_id')) {
                $query->whereHas('district.town', fn (Builder $town) => $town->where('city_id', $request->integer('city_id')));
            }
        }
    }

    /**
     * @param  list<string>  $columns
     */
    private function search(Builder $query, array $columns, ?string $term): void
    {
        if ($term === null) {
            return;
        }

        $query->where(function (Builder $inner) use ($columns, $term): void {
            foreach ($columns as $column) {
                $inner->orWhere($column, 'like', "%{$term}%");
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Model $record): array
    {
        return $record->toArray();
    }
}
