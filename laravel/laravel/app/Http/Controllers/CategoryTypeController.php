<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryTypeRequest;
use App\Http\Requests\ListFilterRequest;
use App\Http\Resources\CategoryTypeResource;
use App\Models\CategoryType;
use App\Models\Company;
use App\Models\User;
use App\Models\WebSite;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class CategoryTypeController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $companyId = $this->scopedId($actor->visibleCompanies(), $request, 'company_id');
        $websiteId = $this->scopedId($actor->visibleWebsites(), $request, 'website_id');

        $types = $actor->visibleCategoryTypes()
            ->with('customer:id,name', 'company:id,name,customer_id', 'website:id,domain,languages,company_id')
            ->withCount('categories')
            ->when($companyId !== null, fn (Builder $query) => $query->where('company_id', $companyId))
            ->when($websiteId !== null, fn (Builder $query) => $query->where('website_id', $websiteId))
            ->when($actor->isSuperAdmin() && $request->filled('customer_id'), function (Builder $query) use ($request) {
                $query->where('customer_id', $request->integer('customer_id'));
            })
            ->when($request->searchTerm(), fn (Builder $query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($request->perPage());

        return CategoryTypeResource::collection($types);
    }

    public function show(Request $request, CategoryType $categoryType): CategoryTypeResource
    {
        $this->ensureVisible($this->actor($request), $categoryType);

        return new CategoryTypeResource($this->present($categoryType));
    }

    public function store(CategoryTypeRequest $request): JsonResponse
    {
        $website = $this->websiteFor($this->actor($request), $request->integer('website_id'));
        $type = CategoryType::query()->create($this->attributes($request, $website));

        return (new CategoryTypeResource($this->present($type)))->response()->setStatusCode(201);
    }

    public function update(CategoryTypeRequest $request, CategoryType $categoryType): CategoryTypeResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $categoryType);
        $website = $this->websiteFor($actor, $request->integer('website_id'));
        $categoryType->update($this->attributes($request, $website));

        return new CategoryTypeResource($this->present($categoryType));
    }

    public function destroy(Request $request, CategoryType $categoryType): Response
    {
        $this->ensureVisible($this->actor($request), $categoryType);
        $linked = $categoryType->categories()->count();

        if ($linked > 0) {
            throw ValidationException::withMessages([
                'category_type' => __('This category type is linked to :count categories.', ['count' => $linked]),
            ]);
        }

        $categoryType->delete();

        return response()->noContent();
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function ensureVisible(User $actor, CategoryType $categoryType): void
    {
        abort_unless($actor->visibleCategoryTypes()->whereKey($categoryType->id)->exists(), 404);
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
        $website = $actor->visibleWebsites()->with('company')->whereKey($websiteId)->first();

        if (! $website instanceof WebSite || $website->company === null) {
            throw ValidationException::withMessages([
                'website_id' => __('The selected website is invalid.'),
            ]);
        }

        return $website;
    }

    private function present(CategoryType $categoryType): CategoryType
    {
        return $categoryType->loadCount('categories')->load(
            'customer:id,name',
            'company:id,name,customer_id',
            'website:id,domain,languages,company_id',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(CategoryTypeRequest $request, WebSite $website): array
    {
        return [
            'customer_id' => (int) $website->company->customer_id,
            'company_id' => (int) $website->company_id,
            'website_id' => $website->id,
            'name' => $request->string('name')->toString(),
            'active' => $request->exists('active') ? $request->boolean('active') : true,
        ];
    }
}
