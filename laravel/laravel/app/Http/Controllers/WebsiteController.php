<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\WebsiteStatus;
use App\Http\Requests\ListFilterRequest;
use App\Http\Requests\WebsiteRequest;
use App\Http\Resources\WebsiteResource;
use App\Models\Company;
use App\Models\User;
use App\Models\WebSite;
use App\Services\WebsiteMediaStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class WebsiteController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $companyId = $this->allowedCompanyId($actor, $request);

        $websites = $actor->visibleWebsites()
            ->with('company.customer:id,name')
            ->when($companyId !== null, fn (Builder $query) => $query->where('company_id', $companyId))
            ->when($companyId === null && $actor->isSuperAdmin() && $request->filled('customer_id'), function (Builder $query) use ($request) {
                $query->whereHas('company', fn (Builder $company) => $company->where('customer_id', $request->integer('customer_id')));
            })
            ->when($request->searchTerm(), fn (Builder $query, string $search) => $query->where('domain', 'like', "%{$search}%"))
            ->orderBy('domain')
            ->paginate($request->perPage());

        return WebsiteResource::collection($websites);
    }

    public function show(Request $request, WebSite $website): WebsiteResource
    {
        $this->ensureVisible($this->actor($request), $website);

        return new WebsiteResource($this->present($website));
    }

    public function store(WebsiteRequest $request): JsonResponse
    {
        $actor = $this->actor($request);
        $company = $this->companyFor($actor, $request->integer('company_id'));

        $website = WebSite::query()->create([
            'company_id' => $company->id,
            'domain' => $this->domain($request->string('domain')->toString()),
            'status' => WebsiteStatus::Online,
            'languages' => $this->languages($request->input('languages', WebSite::LANGUAGES)),
            'allowed_users' => $this->allowedUsers($company, $request->input('allowed_users', [])),
            'social_media_links' => [],
            'contact_information' => [],
            'seo_information' => [],
            'component_list' => [],
            'suspended_data' => WebSite::emptySuspendedData(),
            'media_library' => [],
            'site_settings' => [
                'allow_comments' => true,
                'thumbs' => [],
            ],
        ]);

        return (new WebsiteResource($this->present($website)))->response()->setStatusCode(201);
    }

    public function update(WebsiteRequest $request, WebSite $website): WebsiteResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $website);
        $website->loadMissing('company');

        $languages = $this->languages($request->input('languages', []));

        $attributes = [
            'status' => $this->status($actor, $website, $request->input('status')),
            'languages' => $languages,
            'contact_information' => $this->contact($request->input('contact_information', [])),
            'social_media_links' => $this->social($request->input('social_media_links', [])),
            'seo_information' => $this->seo($request->input('seo_information', []), $languages),
            'suspended_data' => $this->suspendedData($request->input('suspended_data', []), $website),
        ];

        if ($request->exists('site_settings')) {
            $attributes['site_settings'] = $this->siteSettings(
                $request->input('site_settings', []),
                $website,
                $actor->can('websites.manage'),
            );
        }

        if ($actor->can('websites.manage') && $request->exists('allowed_users')) {
            $attributes['allowed_users'] = $this->allowedUsers(
                $website->company,
                $request->input('allowed_users', []),
            );
        }

        $website->update($attributes);

        return new WebsiteResource($this->present($website));
    }

    public function logo(Request $request, WebSite $website, WebsiteMediaStore $store): WebsiteResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $website);

        $request->validate([
            'site_logo' => ['required', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ]);

        $store->store($actor, $website, $request->file('site_logo'), 'logo');

        return new WebsiteResource($this->present($website->refresh()));
    }

    public function destroy(Request $request, WebSite $website): Response
    {
        $this->ensureVisible($this->actor($request), $website);

        if (is_string($website->site_logo) && str_contains($website->site_logo, '/')) {
            Storage::disk('public')->delete($website->site_logo);
        }

        $website->delete();

        return response()->noContent();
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

    private function allowedCompanyId(User $actor, ListFilterRequest $request): ?int
    {
        if (! $request->filled('company_id')) {
            return null;
        }

        return $actor->visibleCompanies()->whereKey($request->integer('company_id'))->exists()
            ? $request->integer('company_id')
            : 0;
    }

    private function companyFor(User $actor, int $companyId): Company
    {
        $company = $actor->visibleCompanies()->whereKey($companyId)->first();

        if (! $company instanceof Company) {
            throw ValidationException::withMessages([
                'company_id' => __('The selected company is invalid.'),
            ]);
        }

        return $company;
    }

    private function present(WebSite $website): WebSite
    {
        return $website->load('company.customer:id,name');
    }

    private function domain(string $domain): string
    {
        return strtolower(trim($domain));
    }

    /**
     * @param  array<int, mixed>  $languages
     * @return array<int, string>
     */
    private function languages(array $languages): array
    {
        $selected = array_values(array_unique(array_filter(
            $languages,
            fn (mixed $language): bool => is_string($language) && in_array($language, WebSite::LANGUAGES, true),
        )));

        return $selected === [] ? WebSite::LANGUAGES : $selected;
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private function allowedUsers(?Company $company, array $ids): array
    {
        $requested = array_values(array_unique(array_map('intval', array_filter($ids, 'is_numeric'))));

        if ($company === null || $requested === []) {
            return [];
        }

        $valid = User::query()
            ->where('company_id', $company->id)
            ->role(Role::Admin->value)
            ->whereIn('id', $requested)
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();

        if (count($valid) !== count($requested)) {
            throw ValidationException::withMessages([
                'allowed_users' => __('The selected users are invalid.'),
            ]);
        }

        return $valid;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, string>
     */
    private function contact(array $input): array
    {
        $contact = [];

        foreach (['phone', 'email', 'address'] as $key) {
            $value = trim((string) ($input[$key] ?? ''));

            if ($value !== '') {
                $contact[$key] = $value;
            }
        }

        $latitude = $input['latitude'] ?? null;
        $longitude = $input['longitude'] ?? null;

        if (is_numeric($latitude) && is_numeric($longitude)) {
            $contact['latitude'] = round((float) $latitude, 6);
            $contact['longitude'] = round((float) $longitude, 6);
        }

        return $contact;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, array{url: string, active: bool}>
     */
    private function social(array $input): array
    {
        $links = [];

        foreach (WebSite::SOCIAL_PLATFORMS as $platform) {
            $data = $input[$platform] ?? null;

            if (! is_array($data)) {
                continue;
            }

            $url = trim((string) ($data['url'] ?? ''));

            if ($url === '') {
                continue;
            }

            $links[$platform] = [
                'url' => $url,
                'active' => filter_var($data['active'] ?? false, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $links;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<int, string>  $languages
     * @return array<string, array{title: string, keywords: string, description: string}>
     */
    private function seo(array $input, array $languages): array
    {
        $seo = [];

        foreach ($languages as $language) {
            $row = is_array($input[$language] ?? null) ? $input[$language] : [];
            $seo[$language] = [
                'title' => trim((string) ($row['title'] ?? '')),
                'keywords' => trim((string) ($row['keywords'] ?? '')),
                'description' => trim((string) ($row['description'] ?? '')),
            ];
        }

        return $seo;
    }

    private function status(User $actor, WebSite $website, mixed $requested): WebsiteStatus
    {
        $current = $website->status instanceof WebsiteStatus
            ? $website->status
            : WebsiteStatus::tryFrom((string) $website->status) ?? WebsiteStatus::Online;
        $next = WebsiteStatus::tryFrom((string) $requested) ?? $current;

        if (! $actor->isSuperAdmin() && $next === WebsiteStatus::Suspended && $current !== WebsiteStatus::Suspended) {
            throw ValidationException::withMessages([
                'status' => __('Only a super admin can suspend a website.'),
            ]);
        }

        if (! $actor->isSuperAdmin() && $current === WebsiteStatus::Suspended && $next !== $current) {
            throw ValidationException::withMessages([
                'status' => __('A suspended website can only be changed by a super admin.'),
            ]);
        }

        return $next;
    }

    /**
     * The background id is written by the media upload, so a text save keeps it.
     *
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function suspendedData(array $input, ?WebSite $website = null): array
    {
        $title = is_array($input['title'] ?? null) ? $input['title'] : [];
        $text = is_array($input['text'] ?? null) ? $input['text'] : [];
        $data = [
            'title' => [
                'TR' => trim((string) ($title['TR'] ?? '')),
                'EN' => trim((string) ($title['EN'] ?? '')),
            ],
            'text' => [
                'TR' => trim((string) ($text['TR'] ?? '')),
                'EN' => trim((string) ($text['EN'] ?? '')),
            ],
        ];
        $background = data_get($website?->suspended_data, 'bg-image');

        if (is_numeric($background)) {
            $data['bg-image'] = (int) $background;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    private function siteSettings(array $input, WebSite $website, bool $manageThumbs): array
    {
        $settings = is_array($website->site_settings) ? $website->site_settings : [];
        $settings['allow_comments'] = array_key_exists('allow_comments', $input)
            ? filter_var($input['allow_comments'], FILTER_VALIDATE_BOOLEAN)
            : (bool) ($settings['allow_comments'] ?? true);

        if ($manageThumbs && array_key_exists('thumbs', $input)) {
            $next = $this->thumbnailSettings(is_array($input['thumbs']) ? $input['thumbs'] : []);
            $this->deleteRemovedThumbFiles($website, $next);
            $settings['thumbs'] = $next;
        }

        return $settings;
    }

    /**
     * A removed size name deletes every file created with that prefix.
     * The automatic 200×200 files go away once the website has its own sizes.
     *
     * @param  array<int, array{name: string, width: int, height: int}>  $next
     */
    private function deleteRemovedThumbFiles(WebSite $website, array $next): void
    {
        $previous = array_column($website->definedThumbnailSizes(), 'name');
        $kept = array_column($next, 'name');
        $removed = array_values(array_diff($previous, $kept));

        if ($previous === [] && $kept !== []) {
            $removed[] = WebSite::DEFAULT_THUMB['name'];
        }

        $store = app(WebsiteMediaStore::class);

        foreach ($removed as $name) {
            $store->deletePrefixedFiles($website, $name);
        }
    }

    /**
     * @param  array<int, mixed>  $input
     * @return array<int, array{name: string, width: int, height: int}>
     */
    private function thumbnailSettings(array $input): array
    {
        $thumbs = [];

        foreach ($input as $thumb) {
            if (! is_array($thumb)) {
                continue;
            }

            $name = strtolower(trim((string) ($thumb['name'] ?? '')));
            $width = (int) ($thumb['width'] ?? 0);
            $height = (int) ($thumb['height'] ?? 0);

            if ($name === '' || $name === 'default' || ! preg_match('/^[a-z0-9_-]+$/', $name)) {
                continue;
            }

            if ($width < 1 || $height < 1 || $width > 4000 || $height > 4000) {
                continue;
            }

            $thumbs[] = [
                'name' => $name,
                'width' => $width,
                'height' => $height,
            ];
        }

        return $thumbs;
    }

}
