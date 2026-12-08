<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerRequest;
use App\Http\Requests\DirectoryFilterRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    public function index(DirectoryFilterRequest $request): AnonymousResourceCollection
    {
        $actor = $this->actor($request);

        $customers = $actor->visibleCustomers()
            ->when($request->searchTerm(), fn (Builder $query, string $search) => $query->where('name', 'like', "%{$search}%"))
            ->withCount(['companies', 'users'])
            ->orderBy('name')
            ->paginate($request->perPage());

        return CustomerResource::collection($customers);
    }

    public function store(CustomerRequest $request): JsonResponse
    {
        $customer = Customer::query()->create($request->safe()->only('name'));
        $customer->loadCount(['companies', 'users']);

        return (new CustomerResource($customer))->response()->setStatusCode(201);
    }

    public function update(CustomerRequest $request, Customer $customer): CustomerResource
    {
        $customer->update($request->safe()->only('name'));
        $customer->loadCount(['companies', 'users']);

        return new CustomerResource($customer);
    }

    public function suspend(Request $request, Customer $customer): CustomerResource
    {
        $this->ensureVisible($this->actor($request), $customer);
        $customer->suspend();
        $customer->loadCount(['companies', 'users']);

        return new CustomerResource($customer);
    }

    public function unsuspend(Request $request, Customer $customer): CustomerResource
    {
        $this->ensureVisible($this->actor($request), $customer);
        $customer->unsuspend();
        $customer->loadCount(['companies', 'users']);

        return new CustomerResource($customer);
    }

    private function actor(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user->loadMissing('company');
    }

    private function ensureVisible(User $actor, Customer $customer): void
    {
        abort_unless($actor->visibleCustomers()->whereKey($customer->id)->exists(), 404);
    }
}
