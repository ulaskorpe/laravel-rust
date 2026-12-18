<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Http\Requests\ListFilterRequest;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use App\Models\CategoryType;
use App\Models\Company;
use App\Models\Keyword;
use App\Models\Media;
use App\Models\User;
use App\Models\WebSite;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CategoryController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $companyId = $this->scopedId($actor->visibleCompanies(), $request, 'company_id');
        $websiteId = $this->scopedId($actor->visibleWebsites(), $request, 'website_id');
        $typeId = $this->typeFilter($actor, $request);

        $categories = $actor->visibleCategories()
            ->with($this->relations())
            ->withCount('children')
            ->when($typeId !== null, fn (Builder $query) => $query->where('category_type_id', $typeId))
            ->when($companyId !== null, function (Builder $query) use ($companyId) {
                $query->whereHas('categoryType', fn (Builder $type) => $type->where('company_id', $companyId));
            })
            ->when($websiteId !== null, function (Builder $query) use ($websiteId) {
                $query->whereHas('categoryType', fn (Builder $type) => $type->where('website_id', $websiteId));
            })
            ->when($actor->isSuperAdmin() && $request->filled('customer_id'), function (Builder $query) use ($request) {
                $query->whereHas('categoryType', fn (Builder $type) => $type->where('customer_id', $request->integer('customer_id')));
            })
            ->when($request->searchTerm(), function (Builder $query, string $search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('name->tr', 'like', "%{$search}%")
                        ->orWhere('name->en', 'like', "%{$search}%");
                });
            })
            ->when($request->searchTerm() === null && $this->hasParentFilter($request), fn (Builder $query) => $query->where('parent_id', $request->integer('parent_id')))
            ->orderBy('category_type_id')
            ->orderBy('count')
            ->orderBy('id')
            ->paginate($request->perPage());

        return CategoryResource::collection($categories);
    }

    public function types(Request $request): JsonResponse
    {
        $types = $this->actor($request)
            ->assignableCategoryTypes()
            ->with('customer:id,name', 'company:id,name', 'website:id,domain,languages')
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        return response()->json([
            'data' => $types->map(fn (CategoryType $type): array => [
                'id' => $type->id,
                'name' => $type->name,
                'active' => (bool) $type->active,
                'languages' => $type->languageCodes(),
                'customer' => $type->customer === null ? null : [
                    'id' => $type->customer->id,
                    'name' => $type->customer->name,
                ],
                'company' => $type->company === null ? null : [
                    'id' => $type->company->id,
                    'name' => $type->company->name,
                ],
                'website' => $type->website === null ? null : [
                    'id' => $type->website->id,
                    'domain' => $type->website->domain,
                    'languages' => $type->website->languages ?? [],
                ],
            ])->values(),
        ]);
    }

    public function tree(Request $request): JsonResponse
    {
        $request->validate([
            'category_type_id' => ['required', 'integer'],
        ]);

        $type = $this->typeFor($this->actor($request), $request->integer('category_type_id'));
        $rows = Category::query()
            ->where('category_type_id', $type->id)
            ->orderBy('count')
            ->orderBy('id')
            ->get(['id', 'parent_id', 'name', 'count', 'active']);

        return response()->json([
            'data' => $this->treeRows($rows),
        ]);
    }

    public function show(Request $request, Category $category): CategoryResource
    {
        $this->ensureVisible($this->actor($request), $category);

        return new CategoryResource($this->present($category));
    }

    public function store(CategoryRequest $request, MediaService $media): JsonResponse
    {
        $actor = $this->actor($request);
        $type = $this->typeFor($actor, $request->integer('category_type_id'));
        $category = DB::transaction(function () use ($request, $actor, $type, $media) {
            $category = Category::query()->create($this->attributes($request, $type));
            $this->placeAmongSiblings($category, null, null, null);
            $this->syncImages($request, $actor, $type, $category, $media);
            $this->assignIcon($category);
            $this->attachTags($category, $request->input('tag_ids', []));

            return $category;
        });

        return (new CategoryResource($this->present($category)))->response()->setStatusCode(201);
    }

    public function update(CategoryRequest $request, Category $category, MediaService $media): CategoryResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $category);
        $category = DB::transaction(function () use ($request, $actor, $category, $media) {
            $previousTypeId = (int) $category->category_type_id;
            $previousParentId = (int) $category->parent_id;
            $previousCount = (int) $category->count;
            $type = $this->typeFor($actor, $request->integer('category_type_id'));
            $category->update($this->attributes($request, $type, $category));

            if ((int) $category->category_type_id !== $previousTypeId) {
                $this->moveDescendants($category, $type);
            }

            $this->placeAmongSiblings($category, $previousParentId, $previousTypeId, $previousCount);

            if ($request->hasFile('images') || $request->exists('remove_images') || $request->exists('image_slots')) {
                $this->syncImages($request, $actor, $type, $category, $media);
                $this->assignIcon($category);
            }

            return $category;
        });

        return new CategoryResource($this->present($category));
    }

    public function destroy(Request $request, Category $category): Response
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $category);
        abort_unless($actor->isStaff(), 403);

        if ($category->children()->exists()) {
            throw ValidationException::withMessages([
                'category' => __('This category has subcategories.'),
            ]);
        }

        if ((int) $category->product_count > 0) {
            throw ValidationException::withMessages([
                'category' => __('This category is linked to :count records.', ['count' => $category->product_count]),
            ]);
        }

        $category->delete();

        return response()->noContent();
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function ensureVisible(User $actor, Category $category): void
    {
        abort_unless($actor->visibleCategories()->whereKey($category->id)->exists(), 404);
    }

    private function libraryMedia(User $actor, WebSite $website, int $id): Media
    {
        $row = $actor->visibleMedia()
            ->where('website_id', $website->id)
            ->whereKey($id)
            ->first();

        if (! $row instanceof Media || ! is_string($row->path) || $row->path === '') {
            throw ValidationException::withMessages([
                'image_slots' => __('The selected image is invalid.'),
            ]);
        }

        return $row;
    }

    /**
     * @param  Builder<WebSite>|Builder<Company>  $visible
     */
    private function scopedId(Builder $visible, ListFilterRequest $request, string $key): ?int
    {
        if (! $request->filled($key)) {
            return null;
        }

        return $visible->whereKey($request->integer($key))->exists()
            ? $request->integer($key)
            : 0;
    }

    private function hasParentFilter(ListFilterRequest $request): bool
    {
        return $request->exists('parent_id')
            && $request->input('parent_id') !== ''
            && $request->input('parent_id') !== null;
    }

    private function typeFilter(User $actor, ListFilterRequest $request): ?int
    {
        if (! $request->filled('category_type_id')) {
            return null;
        }

        return $actor->assignableCategoryTypes()->whereKey($request->integer('category_type_id'))->exists()
            ? $request->integer('category_type_id')
            : 0;
    }

    private function typeFor(User $actor, int $typeId): CategoryType
    {
        $type = $actor->assignableCategoryTypes()
            ->with('website', 'company', 'customer')
            ->whereKey($typeId)
            ->first();

        if (! $type instanceof CategoryType) {
            throw ValidationException::withMessages([
                'category_type_id' => __('The selected category type is invalid.'),
            ]);
        }

        return $type;
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(CategoryRequest $request, CategoryType $type, ?Category $current = null): array
    {
        return [
            'category_type_id' => $type->id,
            'name' => $this->names($request->input('name', []), $type),
            'icon' => $current?->icon,
            'active' => $type->active && ($request->exists('active') ? $request->boolean('active') : true),
            'description' => $this->description($request->input('description')),
            'count' => max(1, $request->integer('count', 1)),
            'parent_id' => $this->parentId($request->integer('parent_id'), $type, $current),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function names(mixed $input, CategoryType $type): array
    {
        $input = is_array($input) ? $input : [];
        $names = [];

        foreach ($type->languageCodes() as $code) {
            $value = trim((string) ($input[$code] ?? ''));

            if ($value === '') {
                throw ValidationException::withMessages([
                    "name.{$code}" => __('A name is required for :language.', ['language' => strtoupper($code)]),
                ]);
            }

            $names[$code] = $value;
        }

        return $names;
    }

    private function description(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    /**
     * The first gallery image is the category icon.
     */
    private function assignIcon(Category $category): void
    {
        $firstId = $category->images()->value('id');
        $icon = $firstId === null ? null : (int) $firstId;

        if ($category->icon !== $icon) {
            $category->forceFill(['icon' => $icon])->save();
        }
    }

    /**
     * @param  array<int, mixed>  $ids
     */
    private function attachTags(Category $category, array $ids): void
    {
        $category->loadMissing('categoryType');
        $customerId = (int) $category->categoryType?->customer_id;

        foreach (array_values(array_unique(array_map(intval(...), $ids))) as $id) {
            if ($id === 0) {
                continue;
            }

            $keyword = Keyword::query()->whereKey($id)->where('customer_id', $customerId)->first();

            if (! $keyword instanceof Keyword) {
                throw ValidationException::withMessages([
                    'tag_ids' => __('The selected tag is invalid.'),
                ]);
            }

            $keyword->attachTo(Keyword::CATEGORY, $category->id);
        }
    }

    /**
     * Delete removed images, then write 1..n from image_slots. Without slots, new files are appended.
     */
    private function syncImages(CategoryRequest $request, User $actor, CategoryType $type, Category $category, MediaService $media): void
    {
        $type->loadMissing('website');

        if (! $type->website instanceof WebSite) {
            throw ValidationException::withMessages([
                'images' => __('The selected icon is invalid.'),
            ]);
        }

        $category->images()
            ->whereIn('id', $request->input('remove_images', []))
            ->get()
            ->each(fn (Media $row) => $row->delete());

        $slots = array_values($request->input('image_slots', []));
        $files = $request->file('images', []);
        $thumbnailSizes = $type->website->thumbnailSizes();

        if ($slots === []) {
            $next = (int) $category->images()->max('count');

            foreach ($files as $file) {
                $next++;
                $media->store($actor, $type->website, $file, 'image', Media::CATEGORY, $category->id, $next, $thumbnailSizes);
            }

            return;
        }

        $remaining = $category->images()->get()->keyBy('id');
        $seenIds = [];
        $seenFiles = [];
        $seenLibrary = [];

        foreach ($slots as $index => $slot) {
            $position = $index + 1;

            if (preg_match('/^id:(\d+)$/', (string) $slot, $match) === 1) {
                $id = (int) $match[1];
                $row = $remaining->get($id);

                if ($row === null || isset($seenIds[$id])) {
                    throw ValidationException::withMessages([
                        'image_slots' => __('The image order is not valid.'),
                    ]);
                }

                $seenIds[$id] = true;

                if ((int) $row->count !== $position) {
                    $row->update(['count' => $position]);
                }

                continue;
            }

            if (preg_match('/^new:(\d+)$/', (string) $slot, $match) === 1) {
                $fileIndex = (int) $match[1];
                $file = $files[$fileIndex] ?? null;

                if ($file === null || isset($seenFiles[$fileIndex])) {
                    throw ValidationException::withMessages([
                        'image_slots' => __('The image order is not valid.'),
                    ]);
                }

                $seenFiles[$fileIndex] = true;
                $media->store($actor, $type->website, $file, 'image', Media::CATEGORY, $category->id, $position, $thumbnailSizes);

                continue;
            }

            if (preg_match('/^lib:(\d+)$/', (string) $slot, $match) === 1) {
                $sourceId = (int) $match[1];

                if (isset($seenLibrary[$sourceId])) {
                    throw ValidationException::withMessages([
                        'image_slots' => __('The image order is not valid.'),
                    ]);
                }

                $seenLibrary[$sourceId] = true;
                $media->attach($actor, $type->website, $this->libraryMedia($actor, $type->website, $sourceId), Media::CATEGORY, $category->id, $position);

                continue;
            }

            throw ValidationException::withMessages([
                'image_slots' => __('The image order is not valid.'),
            ]);
        }

        if (count($seenIds) !== $remaining->count() || count($seenFiles) !== count($files)) {
            throw ValidationException::withMessages([
                'image_slots' => __('The image order is not valid.'),
            ]);
        }
    }

    private function parentId(int $parentId, CategoryType $type, ?Category $current): int
    {
        if ($parentId <= 0) {
            return 0;
        }

        $parent = Category::query()
            ->whereKey($parentId)
            ->where('category_type_id', $type->id)
            ->first();

        if (! $parent instanceof Category || ($current instanceof Category && $parent->id === $current->id)) {
            throw ValidationException::withMessages([
                'parent_id' => __('The selected parent category is invalid.'),
            ]);
        }

        if ($current instanceof Category && $this->createsCycle($current, $parent->id)) {
            throw ValidationException::withMessages([
                'parent_id' => __('A category cannot be placed under itself.'),
            ]);
        }

        return $parent->id;
    }

    private function createsCycle(Category $category, int $parentId): bool
    {
        $current = $parentId;
        $guard = 0;

        while ($current > 0 && $guard < 64) {
            if ($current === (int) $category->id) {
                return true;
            }

            $current = (int) Category::query()->whereKey($current)->value('parent_id');
            $guard++;
        }

        return false;
    }

    /**
     * Opening a slot shifts siblings at or after that position. Leaving a parent
     * closes the slot the same way. A move inside one parent only shifts the
     * positions between the old and new slot.
     */
    private function placeAmongSiblings(Category $category, ?int $previousParentId, ?int $previousTypeId, ?int $previousCount): void
    {
        $typeId = (int) $category->category_type_id;
        $parentId = (int) $category->parent_id;
        $siblings = Category::query()
            ->where('category_type_id', $typeId)
            ->where('parent_id', $parentId)
            ->whereKeyNot($category->id)
            ->count();
        $position = max(1, min((int) $category->count, $siblings + 1));
        $leftGroup = $previousParentId !== null && (
            $previousParentId !== $parentId || (int) $previousTypeId !== $typeId
        );

        if ($previousParentId === null) {
            $this->shiftCounts($typeId, $parentId, (int) $category->id, $position, 1);
        } elseif ($leftGroup) {
            $this->shiftCounts((int) $previousTypeId, (int) $previousParentId, (int) $category->id, (int) $previousCount, -1);
            $this->shiftCounts($typeId, $parentId, (int) $category->id, $position, 1);
        } elseif ($position > (int) $previousCount) {
            Category::query()
                ->where('category_type_id', $typeId)
                ->where('parent_id', $parentId)
                ->whereKeyNot($category->id)
                ->where('count', '>', $previousCount)
                ->where('count', '<=', $position)
                ->decrement('count');
        } elseif ($position < (int) $previousCount) {
            Category::query()
                ->where('category_type_id', $typeId)
                ->where('parent_id', $parentId)
                ->whereKeyNot($category->id)
                ->where('count', '>=', $position)
                ->where('count', '<', $previousCount)
                ->increment('count');
        }

        if ((int) $category->count !== $position) {
            $category->forceFill(['count' => $position])->save();
        }
    }

    private function shiftCounts(int $typeId, int $parentId, int $exceptId, int $from, int $delta): void
    {
        if ($from < 1 || $delta === 0) {
            return;
        }

        $query = Category::query()
            ->where('category_type_id', $typeId)
            ->where('parent_id', $parentId)
            ->whereKeyNot($exceptId)
            ->where('count', '>=', $from);

        if ($delta > 0) {
            $query->increment('count', $delta);

            return;
        }

        $query->decrement('count', abs($delta));
    }

    private function moveDescendants(Category $category, CategoryType $type): void
    {
        $ids = [];
        $frontier = [$category->id];
        $guard = 0;

        while ($frontier !== [] && $guard < 64) {
            $children = Category::query()->whereIn('parent_id', $frontier)->pluck('id')->all();
            $frontier = array_values(array_diff($children, $ids));
            $ids = array_merge($ids, $frontier);
            $guard++;
        }

        if ($ids === []) {
            return;
        }

        $payload = [
            'category_type_id' => $type->id,
            'updated_at' => now(),
        ];

        if (! $type->active) {
            $payload['active'] = false;
        }

        Category::query()->whereIn('id', $ids)->update($payload);
    }

    private function present(Category $category): Category
    {
        return $category->loadCount('children')->load([
            ...$this->relations(),
            'images',
            'keywords:id,name,approved',
        ]);
    }

    /**
     * @return list<string>
     */
    private function relations(): array
    {
        return [
            'iconMedia',
            'parent:id,name',
            'categoryType.customer:id,name',
            'categoryType.company:id,name',
            'categoryType.website:id,domain,languages',
        ];
    }

    /**
     * @param  Collection<int, Category>  $rows
     * @return list<array{id: int, parent_id: int, name: array{tr: string, en: string}, count: int, active: bool, depth: int}>
     */
    private function treeRows(Collection $rows): array
    {
        $known = array_fill_keys($rows->pluck('id')->all(), true);
        $byParent = [];

        foreach ($rows as $row) {
            $parentId = (int) $row->parent_id;

            if ($parentId !== 0 && ! isset($known[$parentId])) {
                $parentId = 0;
            }

            $byParent[$parentId][] = $row;
        }

        $flat = [];
        $seen = [];
        $walk = function (int $parentId, int $depth) use (&$walk, &$flat, &$seen, $byParent): void {
            foreach ($byParent[$parentId] ?? [] as $row) {
                if (isset($seen[$row->id]) || $depth > 64) {
                    continue;
                }

                $seen[$row->id] = true;
                $flat[] = [
                    'id' => $row->id,
                    'parent_id' => (int) $row->parent_id,
                    'name' => [
                        'tr' => (string) data_get($row->name, 'tr', ''),
                        'en' => (string) data_get($row->name, 'en', ''),
                    ],
                    'count' => (int) $row->count,
                    'active' => (bool) $row->active,
                    'depth' => $depth,
                ];
                $walk($row->id, $depth + 1);
            }
        };
        $walk(0, 0);

        return $flat;
    }
}
