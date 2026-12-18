<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Http\Resources\KeywordResource;
use App\Models\Category;
use App\Models\Content;
use App\Models\ContentType;
use App\Models\Keyword;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class KeywordController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $keywords = $this->visible($actor, $request->filled('customer_id') ? $request->integer('customer_id') : null);
        $pendingCount = (clone $keywords)->where('approved', false)->count();

        if (! $actor->isStaff()) {
            $keywords->where('approved', true);
        } elseif ($request->boolean('pending')) {
            $keywords->where('approved', false);
        }

        if ($search = $request->searchTerm()) {
            $keywords->where('name', 'like', "%{$search}%");
        }

        $page = $keywords->orderBy('name')->paginate($request->perPage());

        return KeywordResource::collection($page)->additional([
            'pending_count' => $pendingCount,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer'],
        ]);

        $actor = $this->actor($request);
        $customerId = Keyword::customerIdFor($actor, isset($validated['customer_id']) ? (int) $validated['customer_id'] : null);
        $result = Keyword::findOrCreateFor($actor, $customerId, $validated['name']);
        $result['keyword']->load('customer:id,name');

        return (new KeywordResource($result['keyword']))
            ->additional(['created' => $result['created']])
            ->response()
            ->setStatusCode($result['created'] ? 201 : 200);
    }

    public function destroy(Request $request, Keyword $keyword): JsonResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->isStaff(), 403);
        $this->ensureSameCustomer($actor, $keyword);
        $keyword->delete();

        return response()->json(null, 204);
    }

    public function approve(Request $request, Keyword $keyword): KeywordResource
    {
        $actor = $this->actor($request);
        abort_unless($actor->isStaff(), 403);
        $this->ensureSameCustomer($actor, $keyword);

        if (! $keyword->approved) {
            $keyword->approved = true;
            $keyword->save();
        }

        $keyword = Keyword::query()->with('customer:id,name')->withAttachmentsCount()->findOrFail($keyword->id);

        return new KeywordResource($keyword);
    }

    public function suggest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'customer_id' => ['nullable', 'integer'],
        ]);

        $query = trim((string) ($validated['q'] ?? ''));

        if ($query === '') {
            return response()->json(['data' => []]);
        }

        $actor = $this->actor($request);
        $customerId = Keyword::customerIdFor($actor, isset($validated['customer_id']) ? (int) $validated['customer_id'] : null);
        $term = '%'.addcslashes($query, '%_\\').'%';

        $keywords = Keyword::query()
            ->where('customer_id', $customerId)
            ->where('name', 'like', $term)
            ->when(! $actor->isStaff(), fn (Builder $inner) => $inner->where('approved', true))
            ->orderBy('name')
            ->limit(20)
            ->get();

        return response()->json([
            'data' => $keywords->map(fn (Keyword $keyword): array => [
                'id' => $keyword->id,
                'name' => $keyword->name,
                'approved' => (bool) $keyword->approved,
            ])->values(),
        ]);
    }

    public function attach(Request $request, Content $content): JsonResponse
    {
        $actor = $this->actor($request);
        $content = $this->taggableContent($actor, $content);

        return $this->attachKeyword($request, $actor, Keyword::CONTENT, $content->id, (int) $content->website->company->customer_id);
    }

    public function detach(Request $request, Content $content, Keyword $keyword): JsonResponse
    {
        $actor = $this->actor($request);
        $content = $this->taggableContent($actor, $content);
        $customerId = (int) $content->website->company->customer_id;
        abort_unless((int) $keyword->customer_id === $customerId, 404);
        $keyword->detachFrom(Keyword::CONTENT, $content->id);

        return response()->json(null, 204);
    }

    public function attachCategory(Request $request, Category $category): JsonResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->visibleCategories()->whereKey($category->id)->exists(), 404);
        $category->loadMissing('categoryType');

        return $this->attachKeyword($request, $actor, Keyword::CATEGORY, $category->id, (int) $category->categoryType?->customer_id);
    }

    public function detachCategory(Request $request, Category $category, Keyword $keyword): JsonResponse
    {
        $actor = $this->actor($request);
        abort_unless($actor->visibleCategories()->whereKey($category->id)->exists(), 404);
        $category->loadMissing('categoryType');
        abort_unless((int) $keyword->customer_id === (int) $category->categoryType?->customer_id, 404);
        $keyword->detachFrom(Keyword::CATEGORY, $category->id);

        return response()->json(null, 204);
    }

    private function attachKeyword(Request $request, User $actor, string $model, int $modelId, int $customerId): JsonResponse
    {
        $validated = $request->validate([
            'keyword_id' => ['nullable', 'integer', 'required_without:name'],
            'name' => ['nullable', 'string', 'max:255', 'required_without:keyword_id'],
        ]);

        if (isset($validated['keyword_id'])) {
            $keyword = Keyword::query()
                ->whereKey((int) $validated['keyword_id'])
                ->where('customer_id', $customerId)
                ->first();

            if (! $keyword instanceof Keyword) {
                throw ValidationException::withMessages([
                    'keyword_id' => __('The selected tag is invalid.'),
                ]);
            }

            if (! $actor->isStaff() && ! $keyword->approved) {
                throw ValidationException::withMessages([
                    'keyword_id' => __('The selected tag is invalid.'),
                ]);
            }
        } else {
            $keyword = Keyword::findOrCreateFor($actor, $customerId, (string) $validated['name'])['keyword'];
        }

        $keyword->attachTo($model, $modelId);

        return (new KeywordResource($keyword))->response()->setStatusCode(201);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    /**
     * @return Builder<Keyword>
     */
    private function visible(User $actor, ?int $customerId): Builder
    {
        $keywords = Keyword::query()->with('customer:id,name')->withAttachmentsCount();

        if ($actor->isSuperAdmin()) {
            return $keywords->when($customerId, fn (Builder $query) => $query->where('customer_id', $customerId));
        }

        return $keywords->where('customer_id', $actor->tenantCustomerId());
    }

    private function ensureSameCustomer(User $actor, Keyword $keyword): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        abort_unless((int) $keyword->customer_id === $actor->tenantCustomerId(), 404);
    }

    private function taggableContent(User $actor, Content $content): Content
    {
        $content->loadMissing('website.company', 'contentType');

        abort_unless(
            $content->website !== null && $actor->visibleWebsites()->whereKey($content->website_id)->exists(),
            404,
        );

        $type = $content->contentType;

        if (! $type instanceof ContentType || ! $type->has_keywords) {
            throw ValidationException::withMessages([
                'content' => __('This content type does not accept tags.'),
            ]);
        }

        return $content;
    }
}
