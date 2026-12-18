<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListFilterRequest;
use App\Http\Resources\MediaLibraryResource;
use App\Models\Media;
use App\Models\User;
use App\Models\WebSite;
use App\Services\MediaService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MediaLibraryController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $websiteId = $this->scopedId($actor->libraryWebsites(), $request, 'website_id');

        $media = $actor->visibleMedia()
            ->with([
                'website:id,domain,company_id',
                'website.company:id,name,customer_id',
                'website.company.customer:id,name',
                'customer:id,name',
            ])
            ->when($websiteId !== null, fn (Builder $query) => $query->where('website_id', $websiteId))
            ->when($actor->isSuperAdmin() && $request->filled('customer_id'), function (Builder $query) use ($request) {
                $query->where('customer_id', $request->integer('customer_id'));
            })
            ->when($request->searchTerm(), function (Builder $query, string $search) {
                $query->where('path', 'like', "%{$search}%");
            })
            ->latest('id')
            ->paginate($request->perPage(24));

        return MediaLibraryResource::collection($media);
    }

    public function store(Request $request, MediaService $media): JsonResponse
    {
        $validated = $request->validate([
            'website_id' => ['required', 'integer'],
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ]);

        $actor = $this->actor($request);
        $website = $this->websiteFor($actor, (int) $validated['website_id']);
        $sizes = $website->thumbnailSizes();
        $files = $request->file('images', []);

        $uploaded = DB::transaction(function () use ($actor, $website, $files, $media, $sizes) {
            $rows = [];

            foreach ($files as $file) {
                $rows[] = $media->store($actor, $website, $file, 'image', null, null, 0, $sizes);
            }

            return $rows;
        });

        $ids = array_map(fn (Media $row): int => $row->id, $uploaded);

        $records = Media::query()
            ->whereIn('id', $ids)
            ->with([
                'website:id,domain,company_id',
                'website.company:id,name,customer_id',
                'website.company.customer:id,name',
                'customer:id,name',
            ])
            ->orderBy('id')
            ->get();

        return MediaLibraryResource::collection($records)
            ->response()
            ->setStatusCode(201);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    /**
     * @param  Builder<WebSite>  $visible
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
        $website = $actor->libraryWebsites()->with('company.customer')->whereKey($websiteId)->first();

        if (! $website instanceof WebSite) {
            throw ValidationException::withMessages([
                'website_id' => __('The selected website is invalid.'),
            ]);
        }

        return $website;
    }
}
