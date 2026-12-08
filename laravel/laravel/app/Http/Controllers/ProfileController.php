<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update($data);

        return response()->json([
            'user' => $user->toSessionArray(),
        ]);
    }

    public function password(Request $request): JsonResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:6', 'max:255', 'confirmed', 'different:current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $user->update([
            'password' => $data['password'],
        ]);

        return response()->json([
            'message' => 'Password updated.',
        ]);
    }
}
