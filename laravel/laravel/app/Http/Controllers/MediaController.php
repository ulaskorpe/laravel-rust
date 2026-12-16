<?php

namespace App\Http\Controllers;

use App\Http\Resources\MediaResource;
use App\Http\Resources\WebsiteResource;
use App\Models\Media;
use App\Models\User;
use App\Models\WebSite;
use App\Services\WebsiteMediaStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    /**
     * The image itself. No query returns the original. thumb=name returns that
     * size, or the original when the named thumb does not exist.
     */
    public function show(Request $request, Media $media): StreamedResponse
    {
        $thumb = $request->string('thumb')->toString();
        $path = $media->filePath($thumb !== '' ? $thumb : null);

        $absolute = $path === null ? null : Storage::disk('public')->path($path);

        if ($absolute === null || ! is_file($absolute)) {
            abort(404);
        }

        return Storage::disk('public')->response($path);
    }

    public function index(Request $request, WebSite $website): AnonymousResourceCollection
    {
        $this->ensureVisible($this->actor($request), $website);

        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $media = $website->media()
            ->latest('id')
            ->paginate($request->integer('per_page', 20));

        return MediaResource::collection($media);
    }

    public function store(Request $request, WebSite $website, WebsiteMediaStore $store): JsonResponse
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $website);

        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,gif,webp,svg', 'max:5120'],
            'purpose' => ['required', Rule::in(WebsiteMediaStore::SLOTS)],
        ]);

        $media = $store->store($actor, $website, $request->file('file'), $validated['purpose']);

        return response()->json([
            'data' => (new MediaResource($media))->resolve($request),
            'website' => (new WebsiteResource($website->refresh()->load('company.customer:id,name')))->resolve($request),
        ], 201);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function ensureVisible(User $actor, WebSite $website): void
    {
        abort_unless($actor->visibleWebsites()->whereKey($website->id)->exists(), 404);
    }
}
