<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Http\Requests\ListFilterRequest;
use App\Http\Resources\CompanyResource;
use App\Http\Resources\UserResource;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CompanyController extends Controller
{
    public function index(ListFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);

        $companies = $actor->visibleCompanies()
            ->with('customer:id,name,suspended')
            ->withCount('users')
            ->when($actor->isSuperAdmin() && $request->filled('customer_id'), function (Builder $query) use ($request) {
                $query->where('customer_id', $request->integer('customer_id'));
            })
            ->when($request->searchTerm(), fn (Builder $query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->orderBy('name')
            ->paginate($request->perPage());

        return CompanyResource::collection($companies);
    }

    public function show(Request $request, Company $company): CompanyResource
    {
        $this->ensureVisible($this->actor($request), $company);
        $company->load('customer:id,name,suspended')->loadCount('users');

        return new CompanyResource($company);
    }

    public function users(ListFilterRequest $request, Company $company): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $company);

        $users = $actor->visibleUsers()
            ->with(['company.customer:id,name,suspended', 'roles:id,name'])
            ->where('company_id', $company->id)
            ->when($request->filled('role'), fn (Builder $query) => $query->role($request->string('role')->toString()))
            ->when($request->searchTerm(), fn (Builder $query, string $search) => $query->matching($search))
            ->orderBy('name')
            ->paginate($request->perPage());

        return UserResource::collection($users);
    }

    public function store(CompanyRequest $request): JsonResponse
    {
        $actor = $this->actor($request);
        $customerId = $actor->isSuperAdmin()
            ? $request->integer('customer_id')
            : $actor->tenantCustomerId();

        abort_if($customerId === 0, 403);

        $company = Company::query()->create([
            'customer_id' => $customerId,
            'name' => $request->string('name')->toString(),
        ]);
        $company->load('customer:id,name,suspended')->loadCount('users');

        return (new CompanyResource($company))->response()->setStatusCode(201);
    }

    public function update(CompanyRequest $request, Company $company): CompanyResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $company);

        $attributes = ['name' => $request->string('name')->toString()];

        if ($actor->isSuperAdmin()) {
            $attributes['customer_id'] = $request->integer('customer_id');
        }

        $company->update($attributes);
        $company->load('customer:id,name,suspended')->loadCount('users');

        return new CompanyResource($company);
    }

    public function suspend(Request $request, Company $company): CompanyResource
    {
        $this->ensureVisible($this->actor($request), $company);
        $company->suspend();
        $company->load('customer:id,name,suspended')->loadCount('users');

        return new CompanyResource($company);
    }

    public function unsuspend(Request $request, Company $company): CompanyResource
    {
        $this->ensureVisible($this->actor($request), $company);
        $company->unsuspend();
        $company->load('customer:id,name,suspended')->loadCount('users');

        return new CompanyResource($company);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function ensureVisible(User $actor, Company $company): void
    {
        abort_unless($actor->visibleCompanies()->whereKey($company->id)->exists(), 404);
    }
}
