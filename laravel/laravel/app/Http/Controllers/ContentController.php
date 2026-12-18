<?php

namespace App\Http\Controllers;

use App\Http\Resources\ContentResource;
use App\Models\Content;
use App\Models\ContentItem;
use App\Models\ContentType;
use App\Models\Keyword;
use App\Models\Media;
use App\Models\User;
use App\Models\WebSite;
use App\Services\MediaService;
use App\Services\YouTube;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ContentController extends Controller
{
    public function navigation(Request $request): JsonResponse
    {
        $actor = $this->actor($request);
        $websites = $actor->visibleWebsites()->orderBy('domain')->get(['id', 'domain']);

        $types = ContentType::query()
            ->whereIn('website_id', $websites->modelKeys() ?: [0])
            ->where('show_in_menu', true)
            ->orderBy('count')
            ->orderBy('id')
            ->get(['id', 'website_id', 'title', 'icon', 'count']);

        $byWebsite = $types->groupBy('website_id');

        $payload = $websites
            ->filter(fn (WebSite $website): bool => $byWebsite->has($website->id))
            ->map(fn (WebSite $website): array => [
                'id' => $website->id,
                'domain' => $website->domain,
                'content_types' => $byWebsite->get($website->id)->map(fn (ContentType $type): array => [
                    'id' => $type->id,
                    'title' => [
                        'tr' => (string) data_get($type->title, 'tr', ''),
                        'en' => (string) data_get($type->title, 'en', ''),
                    ],
                    'icon' => $type->icon,
                    'count' => (int) $type->count,
                ])->values(),
            ])->values();

        return response()->json([
            'data' => [
                'grouped' => $websites->count() > 1,
                'websites' => $payload,
            ],
        ]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'content_type_id' => ['required', 'integer'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'search' => ['nullable', 'string', 'max:255'],
            'lang' => ['nullable', 'string', Rule::in(['tr', 'en'])],
        ]);

        $type = $this->visibleType($this->actor($request), (int) $validated['content_type_id']);
        $languages = $this->languages($type->website);
        $lang = $validated['lang'] ?? null;

        if ($lang !== null && ! in_array($lang, $languages, true)) {
            throw ValidationException::withMessages([
                'lang' => __('The selected language is not available on this website.'),
            ]);
        }

        $contents = Content::query()
            ->where('content_type_id', $type->id)
            ->when(trim((string) ($validated['search'] ?? '')) !== '', function ($query) use ($validated) {
                $term = '%'.addcslashes(trim((string) $validated['search']), '%_\\').'%';
                $query->where('title', 'like', $term);
            })
            ->when($lang !== null, fn ($query) => $query->where('lang', $lang))
            ->orderBy('count')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 15));

        return ContentResource::collection($contents)->additional([
            'content_type' => [
                'id' => $type->id,
                'title' => [
                    'tr' => (string) data_get($type->title, 'tr', ''),
                    'en' => (string) data_get($type->title, 'en', ''),
                ],
                'website' => [
                    'id' => $type->website->id,
                    'domain' => $type->website->domain,
                ],
                'languages' => $languages,
                'single' => (bool) $type->single,
            ],
        ]);
    }

    public function form(Request $request): JsonResponse
    {
        $request->validate([
            'content_type_id' => ['required', 'integer'],
        ]);

        $type = $this->visibleType($this->actor($request), $request->integer('content_type_id'));

        return response()->json([
            'data' => $this->formPayload($type),
        ]);
    }

    public function show(Request $request, Content $content): JsonResponse
    {
        $type = $this->editableType($this->actor($request), $content);
        $content->load(['items', 'keywords']);

        return response()->json([
            'data' => $this->contentPayload($content),
            'form' => $this->formPayload($type),
        ]);
    }

    public function update(Request $request, Content $content, YouTube $videos, MediaService $media): JsonResponse
    {
        $this->blankToNull($request, ['link', 'lang', 'view_until', 'keywords', 'description']);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'lang' => ['nullable', 'string', Rule::in(['tr', 'en'])],
            'view_until' => ['nullable', 'date'],
            'count' => ['nullable', 'integer', 'min:1'],
            'items' => ['nullable', 'array'],
            'items.*.field_id' => ['required', 'uuid'],
            'items.*.content' => ['nullable', 'string'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
            'image_slots' => ['nullable', 'array'],
            'image_slots.*' => ['string', 'regex:/^(id:\d+|new:\d+|lib:\d+)$/'],
        ]);

        $actor = $this->actor($request);
        $type = $this->editableType($actor, $content);
        $type->loadMissing('website');
        $items = $this->items($type, $validated['items'] ?? [], $videos);
        $lang = $type->has_lang ? $content->lang : null;

        $until = $validated['view_until'] ?? null;
        $currentUntil = $content->view_until?->toDateString();

        if ($type->has_view_until && $until !== null && $until !== $currentUntil && $until <= now()->toDateString()) {
            throw ValidationException::withMessages([
                'view_until' => __('The view date must be after today.'),
            ]);
        }

        if (! $type->has_images && ($request->hasFile('images') || $request->filled('remove_images') || $request->filled('image_slots'))) {
            throw ValidationException::withMessages([
                'images' => __('This content type does not accept images.'),
            ]);
        }

        $recordCount = $this->siblingCount($type->id, $lang);
        $position = $type->has_count
            ? (int) ($validated['count'] ?? $content->count)
            : (int) $content->count;

        if ($type->has_count && ($position < 1 || $position > $recordCount)) {
            throw ValidationException::withMessages([
                'count' => __('The order must be between 1 and :max.', ['max' => $recordCount]),
            ]);
        }

        $moved = $type->has_count && (int) $content->count !== $position;

        $content = DB::transaction(function () use ($request, $actor, $type, $validated, $items, $lang, $position, $moved, $content, $media) {
            $content->update([
                'title' => $validated['title'],
                'keywords' => $type->has_seo ? ($validated['keywords'] ?? null) : null,
                'description' => $type->has_seo ? ($validated['description'] ?? null) : null,
                'link' => $type->has_link ? ($validated['link'] ?? null) : null,
                'lang' => $lang,
                'view_until' => $type->has_view_until ? ($validated['view_until'] ?? null) : null,
            ]);

            $this->syncItems($content, $items);

            if ($moved) {
                $this->place($content, $position);
            }

            $this->syncImages($request, $actor, $type, $content, $media);

            return $content;
        });

        return new ContentResource($content->refresh())->response();
    }

    public function destroy(Request $request, Content $content): JsonResponse
    {
        $type = $this->editableType($this->actor($request), $content);

        DB::transaction(function () use ($content, $type) {
            $lang = $type->has_lang ? $content->lang : null;
            $content->images()->get()->each(fn (Media $row) => $row->delete());
            $content->delete();
            $this->resequence($type->id, $lang);
        });

        return response()->json(null, 204);
    }

    public function youtube(Request $request, YouTube $videos): JsonResponse
    {
        $id = (string) $request->validate([
            'id' => ['required', 'string', 'max:32'],
        ])['id'];

        if (! $videos->exists($id)) {
            throw ValidationException::withMessages([
                'id' => __('The YouTube video id is not valid.'),
            ]);
        }

        return response()->json([
            'data' => [
                'id' => $id,
                'embed' => $videos->embed($id),
            ],
        ]);
    }

    public function store(Request $request, YouTube $videos, MediaService $media): JsonResponse
    {
        $this->blankToNull($request, ['link', 'lang', 'view_until', 'keywords', 'description']);

        $validated = $request->validate([
            'content_type_id' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:255'],
            'keywords' => ['nullable', 'string', 'max:1000'],
            'description' => ['nullable', 'string', 'max:255'],
            'link' => ['nullable', 'url', 'max:2048'],
            'lang' => ['nullable', 'string', Rule::in(['tr', 'en'])],
            'view_until' => ['nullable', 'date', 'after:today'],
            'count' => ['nullable', 'integer', 'min:1'],
            'items' => ['nullable', 'array'],
            'items.*.field_id' => ['required', 'uuid'],
            'items.*.content' => ['nullable', 'string'],
            'images' => ['nullable', 'array'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
            'image_slots' => ['nullable', 'array'],
            'image_slots.*' => ['string', 'regex:/^(id:\d+|new:\d+|lib:\d+)$/'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer'],
        ]);

        $actor = $this->actor($request);
        $type = $this->visibleType($actor, (int) $validated['content_type_id']);

        if ($type->single) {
            throw ValidationException::withMessages([
                'content_type_id' => __('A single content type does not accept new records.'),
            ]);
        }

        $type->loadMissing('website.company');
        $languages = $this->languages($type->website);
        $items = $this->items($type, $validated['items'] ?? [], $videos);
        $lang = $type->has_lang ? ($validated['lang'] ?? null) : null;

        if ($type->has_lang && ($lang === null || ! in_array($lang, $languages, true))) {
            throw ValidationException::withMessages([
                'lang' => __('The selected language is not available on this website.'),
            ]);
        }

        if (! $type->has_images && ($request->hasFile('images') || $request->filled('image_slots'))) {
            throw ValidationException::withMessages([
                'images' => __('This content type does not accept images.'),
            ]);
        }

        if (! $type->has_keywords && $request->filled('tag_ids')) {
            throw ValidationException::withMessages([
                'tag_ids' => __('This content type does not accept tags.'),
            ]);
        }

        $recordCount = $this->siblingCount($type->id, $lang);
        $position = $type->has_count
            ? (int) ($validated['count'] ?? ($recordCount + 1))
            : $recordCount + 1;

        if ($position < 1 || $position > $recordCount + 1) {
            throw ValidationException::withMessages([
                'count' => __('The order must be between 1 and :max.', ['max' => $recordCount + 1]),
            ]);
        }

        $content = DB::transaction(function () use ($request, $actor, $type, $validated, $items, $lang, $position, $media) {
            $content = Content::query()->create([
                'title' => $validated['title'],
                'content_type_id' => $type->id,
                'website_id' => $type->website_id,
                'keywords' => $type->has_seo ? ($validated['keywords'] ?? null) : null,
                'description' => $type->has_seo ? ($validated['description'] ?? null) : null,
                'link' => $type->has_link ? ($validated['link'] ?? null) : null,
                'lang' => $lang,
                'view_until' => $type->has_view_until ? ($validated['view_until'] ?? null) : null,
                'count' => 0,
                'show_post' => true,
                'copied' => false,
            ]);

            foreach ($items as $item) {
                ContentItem::query()->create([
                    'content_id' => $content->id,
                    'field_id' => $item['field_id'],
                    'content' => $item['content'],
                ]);
            }

            $this->place($content, $position);

            $this->syncImages($request, $actor, $type, $content, $media);

            if ($type->has_keywords) {
                $this->attachTags($content, (int) ($type->website->company?->customer_id ?? 0), $validated['tag_ids'] ?? []);
            }

            return $content;
        });

        return (new ContentResource($content->refresh()))->response()->setStatusCode(201);
    }

    /**
     * @param  array<int, mixed>  $ids
     */
    private function attachTags(Content $content, int $customerId, array $ids): void
    {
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

            $keyword->attachContent($content);
        }
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function visibleType(User $actor, int $id): ContentType
    {
        $type = ContentType::query()->with('website')->find($id);

        abort_unless(
            $type instanceof ContentType && $actor->visibleWebsites()->whereKey($type->website_id)->exists(),
            404,
        );

        return $type;
    }

    private function editableType(User $actor, Content $content): ContentType
    {
        return $this->visibleType($actor, (int) $content->content_type_id);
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
     * @return array<string, mixed>
     */
    private function formPayload(ContentType $type): array
    {
        $type->load(['website.company.customer:id,name']);
        $website = $type->website;

        return [
            'id' => $type->id,
            'single' => (bool) $type->single,
            'title' => [
                'tr' => (string) data_get($type->title, 'tr', ''),
                'en' => (string) data_get($type->title, 'en', ''),
            ],
            'fields' => $type->contentFields(),
            'has_images' => (bool) $type->has_images,
            'has_keywords' => (bool) $type->has_keywords,
            'customer_id' => (int) ($website->company?->customer_id ?? 0),
            'website_id' => (int) $website->id,
            'has_seo' => (bool) $type->has_seo,
            'has_lang' => (bool) $type->has_lang,
            'has_link' => (bool) $type->has_link,
            'has_count' => (bool) $type->has_count,
            'has_view_until' => (bool) $type->has_view_until,
            'languages' => $this->languages($website),
            'record_count' => Content::query()->where('content_type_id', $type->id)->count(),
            'record_counts' => $this->recordCounts($type->id),
            'identity' => [
                'customer' => (string) ($website->company?->customer?->name ?? ''),
                'company' => (string) ($website->company?->name ?? ''),
                'website' => $website->domain,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function contentPayload(Content $content): array
    {
        $images = $content->images()->get();

        return [
            'id' => $content->id,
            'title' => $content->title,
            'content_type_id' => $content->content_type_id,
            'keywords' => $content->keywords,
            'description' => $content->description,
            'link' => $content->link,
            'count' => (int) $content->count,
            'lang' => $content->lang,
            'view_until' => $content->view_until?->toDateString(),
            'items' => $content->items->map(fn (ContentItem $item): array => [
                'field_id' => $item->field_id,
                'content' => $item->content,
            ])->values(),
            'images' => $images->map(fn (Media $row): array => [
                'id' => $row->id,
                'url' => $row->publicUrl(),
                'count' => (int) $row->count,
            ])->values(),
            'tags' => $content->keywords()->get()->map(fn (Keyword $keyword): array => [
                'id' => $keyword->id,
                'name' => $keyword->name,
                'approved' => (bool) $keyword->approved,
            ])->values(),
        ];
    }

    /**
     * Delete removed images, then write 1..n from image_slots. Without slots, new files are appended.
     */
    private function syncImages(Request $request, User $actor, ContentType $type, Content $content, MediaService $media): void
    {
        $content->images()
            ->whereIn('id', $request->input('remove_images', []))
            ->get()
            ->each(fn (Media $row) => $row->delete());

        $slots = array_values($request->input('image_slots', []));
        $files = $request->file('images', []);
        $thumbnailSizes = $media->contentThumbnailSizes($type->resize_array, $type->website);

        if ($slots === []) {
            $next = (int) $content->images()->max('count');

            foreach ($files as $file) {
                $next++;
                $media->store($actor, $type->website, $file, 'image', Media::CONTENT, $content->id, $next, $thumbnailSizes);
            }

            return;
        }

        $remaining = $content->images()->get()->keyBy('id');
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
                $media->store($actor, $type->website, $file, 'image', Media::CONTENT, $content->id, $position, $thumbnailSizes);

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
                $media->attach($actor, $type->website, $this->libraryMedia($actor, $type->website, $sourceId), Media::CONTENT, $content->id, $position);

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

    /**
     * @param  list<array{field_id: string, content: string|null}>  $items
     */
    private function syncItems(Content $content, array $items): void
    {
        $keep = [];

        foreach ($items as $item) {
            $keep[] = $item['field_id'];
            ContentItem::query()->updateOrCreate(
                ['content_id' => $content->id, 'field_id' => $item['field_id']],
                ['content' => $item['content']],
            );
        }

        ContentItem::query()
            ->where('content_id', $content->id)
            ->when($keep !== [], fn ($query) => $query->whereNotIn('field_id', $keep))
            ->delete();
    }

    private function isRecordTitle(string $name): bool
    {
        $name = mb_strtolower(trim($name));

        return in_array($name, ['title', 'başlık', 'baslik'], true);
    }

    private function resequence(int $contentTypeId, ?string $lang): void
    {
        $ids = $this->siblings($contentTypeId, $lang)
            ->orderBy('count')
            ->orderBy('id')
            ->pluck('id');

        foreach ($ids as $index => $id) {
            Content::query()->whereKey($id)->update(['count' => $index + 1]);
        }
    }

    private function siblingCount(int $contentTypeId, ?string $lang): int
    {
        return $this->siblings($contentTypeId, $lang)->count();
    }

    /**
     * @return array<string, int>
     */
    private function recordCounts(int $contentTypeId): array
    {
        $counts = [];

        foreach (Content::query()->where('content_type_id', $contentTypeId)->pluck('lang') as $lang) {
            $key = is_string($lang) && $lang !== '' ? $lang : '';
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        return $counts;
    }

    private function siblings(int $contentTypeId, ?string $lang): Builder
    {
        return Content::query()
            ->where('content_type_id', $contentTypeId)
            ->when(
                $lang === null || $lang === '',
                fn ($query) => $query->whereNull('lang'),
                fn ($query) => $query->where('lang', $lang),
            );
    }

    /**
     * @return list<string>
     */
    private function languages(?WebSite $website): array
    {
        $codes = [];

        foreach ($website?->languages ?? [] as $language) {
            $code = strtolower((string) $language);

            if (in_array($code, ['tr', 'en'], true) && ! in_array($code, $codes, true)) {
                $codes[] = $code;
            }
        }

        return $codes;
    }

    /**
     * @param  list<string>  $keys
     */
    private function blankToNull(Request $request, array $keys): void
    {
        $merged = [];

        foreach ($keys as $key) {
            if ($request->exists($key) && ! $request->filled($key)) {
                $merged[$key] = null;
            }
        }

        if ($merged !== []) {
            $request->merge($merged);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $input
     * @return list<array{field_id: string, content: string|null}>
     */
    private function items(ContentType $type, array $input, YouTube $videos): array
    {
        $fields = [];

        foreach ($type->contentFields() as $field) {
            if (isset($field['id'])) {
                $fields[$field['id']] = $field;
            }
        }

        $given = [];

        foreach ($input as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            $fieldId = (string) ($row['field_id'] ?? '');
            $field = $fields[$fieldId] ?? null;

            if ($field === null) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.field_id' => __('The selected field is invalid.'),
                ]);
            }

            if ($this->isRecordTitle($field['name'])) {
                continue;
            }

            $value = isset($row['content']) ? trim((string) $row['content']) : '';
            $plain = trim(html_entity_decode(strip_tags($value)));

            if ($plain === '') {
                $value = '';
            }

            if ($field['required'] && $value === '') {
                throw ValidationException::withMessages([
                    'items.'.$index.'.content' => __('The :name field is required.', ['name' => $field['name']]),
                ]);
            }

            if ($field['type'] === 'video' && $value !== '' && ! $videos->exists($value)) {
                throw ValidationException::withMessages([
                    'items.'.$index.'.content' => __('The YouTube video id is not valid.'),
                ]);
            }

            $given[$fieldId] = $value === '' ? null : $value;
        }

        foreach ($fields as $fieldId => $field) {
            if ($this->isRecordTitle($field['name'])) {
                continue;
            }

            if ($field['required'] && ! array_key_exists($fieldId, $given)) {
                throw ValidationException::withMessages([
                    'items' => __('The :name field is required.', ['name' => $field['name']]),
                ]);
            }
        }

        $items = [];

        foreach ($given as $fieldId => $value) {
            if ($value === null) {
                continue;
            }

            $items[] = ['field_id' => $fieldId, 'content' => $value];
        }

        return $items;
    }

    private function place(Content $content, int $position): void
    {
        $ids = $this->siblings($content->content_type_id, $content->lang)
            ->whereKeyNot($content->id)
            ->orderBy('count')
            ->orderBy('id')
            ->pluck('id')
            ->all();

        $position = max(1, min($position, count($ids) + 1));
        array_splice($ids, $position - 1, 0, [$content->id]);

        foreach ($ids as $index => $id) {
            Content::query()->whereKey($id)->update(['count' => $index + 1]);
        }
    }
}
