<?php

namespace App\Http\Controllers;

use App\Http\Requests\DirectoryFilterRequest;
use App\Http\Requests\UserRequest;
use App\Http\Resources\DirectoryUserResource;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(DirectoryFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);
        $companyId = $this->allowedCompanyId($actor, $request);

        $users = $actor->visibleUsers()
            ->with(['company.customer:id,name', 'roles:id,name'])
            ->when($companyId !== null, fn (Builder $query) => $query->where('company_id', $companyId))
            ->when($companyId === null && $actor->isSuperAdmin() && $request->filled('customer_id'), function (Builder $query) use ($request) {
                $query->whereHas('company', fn (Builder $company) => $company->where('customer_id', $request->integer('customer_id')));
            })
            ->when($request->filled('role'), fn (Builder $query) => $query->role($request->string('role')->toString()))
            ->when($request->searchTerm(), function (Builder $query, string $search) {
                $query->where(function (Builder $inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate($request->perPage());

        return DirectoryUserResource::collection($users);
    }

    public function store(UserRequest $request): JsonResponse
    {
        $actor = $this->actor($request);
        $company = $this->companyFor($actor, $request->integer('company_id'));

        $user = User::query()->create([
            'company_id' => $company->id,
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
            'password' => $request->string('password')->toString(),
        ]);
        $user->syncRoles([$request->string('role')->toString()]);

        return (new DirectoryUserResource($this->present($user)))->response()->setStatusCode(201);
    }

    public function update(UserRequest $request, User $user): DirectoryUserResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $user);
        $company = $this->companyFor($actor, $request->integer('company_id'));

        $attributes = [
            'company_id' => $company->id,
            'name' => $request->string('name')->toString(),
            'email' => $request->string('email')->toString(),
        ];

        if ($request->filled('password')) {
            $attributes['password'] = $request->string('password')->toString();
        }

        $user->update($attributes);
        $user->syncRoles([$request->string('role')->toString()]);

        return new DirectoryUserResource($this->present($user));
    }

    public function suspend(Request $request, User $user): DirectoryUserResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $user);

        if ($actor->is($user)) {
            throw ValidationException::withMessages([
                'user' => __('You cannot suspend your own account.'),
            ]);
        }

        $user->suspend();

        return new DirectoryUserResource($this->present($user));
    }

    public function unsuspend(Request $request, User $user): DirectoryUserResource
    {
        $actor = $this->actor($request);
        $this->ensureVisible($actor, $user);
        $user->unsuspend();

        return new DirectoryUserResource($this->present($user));
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function allowedCompanyId(User $actor, DirectoryFilterRequest $request): ?int
    {
        if (! $request->filled('company_id')) {
            return null;
        }

        $companies = $actor->visibleCompanies();

        if ($actor->isSuperAdmin() && $request->filled('customer_id')) {
            $companies->where('customer_id', $request->integer('customer_id'));
        }

        return $companies->whereKey($request->integer('company_id'))->exists()
            ? $request->integer('company_id')
            : 0;
    }

    private function ensureVisible(User $actor, User $user): void
    {
        abort_unless($actor->visibleUsers()->whereKey($user->id)->exists(), 404);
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

    private function present(User $user): User
    {
        return $user->load(['company.customer:id,name', 'roles:id,name']);
    }
}
