<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContentTypeRequest;
use App\Http\Requests\ListFilterRequest;
use App\Http\Resources\ContentTypeResource;
use App\Models\Company;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\User;
use App\Models\WebSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ContentTypeController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $companyId = $this->scopedId($actor->visibleCompanies(), $request, 'company_id');
        $websiteId = $this->scopedId($actor->visibleWebsites(), $request, 'website_id');

        $types = $actor->visibleContentTypes()
            ->with('company.customer:id,name', 'website:id,domain,company_id')
            ->withCount('contents')
            ->when($companyId !== null, fn (Builder $query) => $query->where('company_id', $companyId))
            ->when($websiteId !== null, fn (Builder $query) => $query->where('website_id', $websiteId))
            ->when($actor->isSuperAdmin() && $request->filled('customer_id'), function (Builder $query) use ($request) {
                $query->whereHas('company', fn (Builder $company) => $company->where('customer_id', $request->integer('customer_id')));
            })
            ->when($request->searchTerm(), function (Builder $query, string $search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('title->tr', 'like', "%{$search}%")
                        ->orWhere('title->en', 'like', "%{$search}%");
                });
            })
            ->orderBy('website_id')
            ->orderBy('count')
            ->orderBy('id')
            ->paginate($request->perPage());

        return ContentTypeResource::collection($types);
    }

    public function catalog(): JsonResponse
    {
        return response()->json([
            'data' => ContentType::fieldCatalog(),
        ]);
    }

    public function menuOrders(Request $request): JsonResponse
    {
        $request->validate([
            'website_id' => ['required', 'integer'],
        ]);

        $website = $this->websiteFor($this->actor($request), $request->integer('website_id'));

        $rows = ContentType::query()
            ->where('website_id', $website->id)
            ->where('show_in_menu', true)
            ->orderBy('count')
            ->orderBy('id')
            ->get(['id', 'count']);

        return response()->json([
            'data' => $rows->map(fn (ContentType $type): array => [
                'id' => $type->id,
                'count' => (int) $type->count,
            ])->values(),
        ]);
    }

    public function show(Request $request, ContentType $contentType): ContentTypeResource
    {
        $this->ensureVisible($this->actor($request), $contentType);

        return new ContentTypeResource($this->present($contentType));
    }

    public function store(ContentTypeRequest $request): JsonResponse
    {
        $contentType = DB::transaction(function () use ($request) {
            $actor = $this->actor($request);
            $website = $this->websiteFor($actor, $request->integer('website_id'));
            $contentType = ContentType::query()->create($this->attributes($request, $website));
            $this->syncMenu($contentType, $website, null);

            return $contentType;
        });

        return (new ContentTypeResource($this->present($contentType)))->response()->setStatusCode(201);
    }

    public function update(ContentTypeRequest $request, ContentType $contentType): ContentTypeResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $contentType);

        $contentType = DB::transaction(function () use ($request, $actor, $contentType) {
            $previousWebsiteId = $contentType->show_in_menu ? (int) $contentType->website_id : null;
            $previousFieldIds = $this->fieldIds($contentType);
            $website = $this->websiteFor($actor, $request->integer('website_id'));
            $contentType->update($this->attributes($request, $website, $contentType));
            $this->syncMenu($contentType, $website, $previousWebsiteId);
            $this->deleteRemovedFieldItems($contentType, $previousFieldIds);

            return $contentType;
        });

        return new ContentTypeResource($this->present($contentType));
    }

    public function destroy(Request $request, ContentType $contentType): Response
    {
        $this->ensureVisible($this->actor($request), $contentType);

        $linked = $contentType->contents()->count();

        if ($linked > 0) {
            throw ValidationException::withMessages([
                'content_type' => __('This content type is linked to :count records.', ['count' => $linked]),
            ]);
        }

        DB::transaction(function () use ($contentType) {
            $websiteId = (int) $contentType->website_id;
            $inMenu = (bool) $contentType->show_in_menu;
            $contentType->delete();

            if ($inMenu) {
                $this->compactMenu($websiteId);
            }
        });

        return response()->noContent();
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function ensureVisible(User $actor, ContentType $contentType): void
    {
        abort_unless($actor->visibleContentTypes()->whereKey($contentType->id)->exists(), 404);
    }

    /**
     * A missing filter stays open. An id outside the actor's scope matches nothing.
     *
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

    private function websiteFor(User $actor, int $websiteId): WebSite
    {
        $website = $actor->visibleWebsites()->whereKey($websiteId)->first();

        if (! $website instanceof WebSite) {
            throw ValidationException::withMessages([
                'website_id' => __('The selected website is invalid.'),
            ]);
        }

        return $website;
    }

    private function present(ContentType $contentType): ContentType
    {
        return $contentType->loadCount('contents')->load('company.customer:id,name', 'website:id,domain,company_id');
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(ContentTypeRequest $request, WebSite $website, ?ContentType $current = null): array
    {
        $validated = $request->validated();
        $showInMenu = $request->boolean('show_in_menu');
        $hasImages = $request->boolean('has_images');
        $single = $request->boolean('single');
        $count = $showInMenu ? (int) $validated['count'] : null;

        return [
            'company_id' => $website->company_id,
            'website_id' => $website->id,
            'title' => $validated['title'],
            'fields' => $this->fields($validated['fields'] ?? [], $current),
            'single' => $single,
            'active' => $request->boolean('active'),
            'has_keywords' => $request->boolean('has_keywords'),
            'has_images' => $hasImages,
            'has_seo' => $request->boolean('has_seo'),
            'has_lang' => $request->boolean('has_lang'),
            'has_view_until' => $request->boolean('has_view_until'),
            'has_link' => $request->boolean('has_link'),
            'has_count' => $single ? true : $request->boolean('has_count', true),
            'has_priority' => $single ? false : $request->boolean('has_priority'),
            'resize_array' => $hasImages ? $this->resize($validated['resize_array'] ?? []) : null,
            'show_in_menu' => $showInMenu,
            'count' => $count,
            'icon' => $showInMenu ? trim((string) $validated['icon']) : null,
            'share_sm' => $request->boolean('share_sm'),
        ];
    }

    /**
     * @param  array<int, mixed>  $input
     * @return list<array{id: string, name: string, type: string, required: bool, sort: int}>
     */
    private function fields(array $input, ?ContentType $current = null): array
    {
        $known = array_fill_keys($this->fieldIds($current), true);
        $used = [];
        $fields = [];

        foreach ($input as $row) {
            if (! is_array($row)) {
                continue;
            }

            $id = (string) ($row['id'] ?? '');

            if ($id === '' || ! isset($known[$id]) || isset($used[$id])) {
                $id = (string) Str::uuid();
            }

            $used[$id] = true;
            $fields[] = [
                'id' => $id,
                'name' => trim((string) $row['name']),
                'type' => (string) $row['type'],
                'required' => filter_var($row['required'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'sort' => (int) $row['sort'],
            ];
        }

        usort($fields, fn (array $left, array $right): int => $left['sort'] <=> $right['sort']);

        foreach ($fields as $index => $field) {
            $fields[$index]['sort'] = $index + 1;
        }

        return $fields;
    }

    /**
     * @return list<string>
     */
    private function fieldIds(?ContentType $contentType): array
    {
        if ($contentType === null) {
            return [];
        }

        $ids = [];

        foreach ($contentType->fields ?? [] as $field) {
            $id = is_array($field) ? (string) ($field['id'] ?? '') : '';

            if (Str::isUuid($id)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

    /**
     * A field that leaves the content type takes its stored values with it.
     *
     * @param  list<string>  $previousIds
     */
    private function deleteRemovedFieldItems(ContentType $contentType, array $previousIds): void
    {
        $removed = array_values(array_diff($previousIds, $this->fieldIds($contentType)));

        if ($removed === []) {
            return;
        }

        ContentItem::query()
            ->whereIn('field_id', $removed)
            ->whereHas('content', fn (Builder $query) => $query->where('content_type_id', $contentType->id))
            ->delete();
    }

    /**
     * @param  array<int, mixed>  $input
     * @return array<int, array{name: string, width: int, height: int}>
     */
    private function resize(array $input): array
    {
        $sizes = [];

        foreach ($input as $row) {
            if (! is_array($row)) {
                continue;
            }

            $sizes[] = [
                'name' => strtolower(trim((string) ($row['name'] ?? ''))),
                'width' => (int) $row['width'],
                'height' => (int) $row['height'],
            ];
        }

        return $sizes;
    }

    private function syncMenu(ContentType $contentType, WebSite $website, ?int $previousWebsiteId): void
    {
        if ($previousWebsiteId !== null && $previousWebsiteId !== (int) $website->id) {
            $this->compactMenu($previousWebsiteId);
        }

        if (! $contentType->show_in_menu) {
            if ($previousWebsiteId === (int) $website->id) {
                $this->compactMenu($website->id);
            }

            return;
        }

        $this->reorderMenu($website->id, $contentType, (int) $contentType->count);
    }

    private function reorderMenu(int $websiteId, ContentType $placed, int $position): void
    {
        $others = ContentType::query()
            ->where('website_id', $websiteId)
            ->where('show_in_menu', true)
            ->whereKeyNot($placed->id)
            ->orderBy('count')
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->all();

        $max = count($others) + 1;

        if ($position < 1 || $position > $max) {
            throw ValidationException::withMessages([
                'count' => __('The menu order must be at most :max.', ['max' => $max]),
            ]);
        }

        array_splice($others, $position - 1, 0, [$placed]);

        foreach ($others as $index => $item) {
            $next = $index + 1;

            if ((int) $item->count !== $next) {
                $item->forceFill(['count' => $next])->save();
            }
        }
    }

    private function compactMenu(int $websiteId): void
    {
        $items = ContentType::query()
            ->where('website_id', $websiteId)
            ->where('show_in_menu', true)
            ->orderBy('count')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        foreach ($items as $index => $item) {
            $next = $index + 1;

            if ((int) $item->count !== $next) {
                $item->forceFill(['count' => $next])->save();
            }
        }
    }
}
