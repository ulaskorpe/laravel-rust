<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\DashboardMetrics;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Visit counts for the signed-in account, read from the dashboard cache.
     */
    public function counters(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        return response()->json($metrics->show($this->account($request), $this->filters($request)));
    }

    /**
     * Throw away this account's dashboard cache and build the current view again.
     */
    public function refresh(Request $request, DashboardMetrics $metrics): JsonResponse
    {
        return response()->json($metrics->refresh($this->account($request), $this->filters($request)));
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'customer_id' => ['nullable', 'integer'],
            'company_id' => ['nullable', 'integer'],
            'website_id' => ['nullable', 'integer'],
            'country' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:255'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date'],
        ]);
    }

    private function account(Request $request): User
    {
        /** @var User $account */
        $account = $request->user();

        return $account;
    }
}
