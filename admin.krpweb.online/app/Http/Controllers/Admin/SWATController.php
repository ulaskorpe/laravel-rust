<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class SWATController extends Controller
{
    /**
     * Kullanıcı şifresini güncelle
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePassword(Request $request)
    {
        // Validation - user_id veya email'den biri zorunlu
        $validator = Validator::make($request->all(), [
            'user_id' => 'nullable|integer|exists:users,id',
            'email' => 'nullable|email|exists:users,email',
            'password' => 'required|string|min:6',
            'admin_code' => 'nullable|string|max:255',
        ], [
            'user_id.exists' => 'User with this ID does not exist.',
            'email.exists' => 'User with this email does not exist.',
            'password.required' => 'Password is required.',
            'password.min' => 'Password must be at least 6 characters.',
        ]);

        // user_id veya email'den en az biri olmalı
        if (!$request->has('user_id') && !$request->has('email')) {
            return response()->json([
                'success' => false,
                'message' => 'Either user_id or email must be provided',
                'errors' => ['user_id' => ['Either user_id or email is required'], 'email' => ['Either user_id or email is required']]
            ], 422);
        }

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Kullanıcıyı bul - user_id veya email ile
        $user = null;
        if ($request->has('user_id') && $request->user_id) {
            $user = User::find($request->user_id);
        } elseif ($request->has('email') && $request->email) {
            $user = User::where('email', $request->email)->first();
        }

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }

        // Şifreyi hash'le ve güncelle
        $user->password = Hash::make($request->password);
        
        // admin_code gönderilmişse güncelle
        if ($request->has('admin_code') && $request->admin_code) {
            $user->admin_code = $request->admin_code;
        }
        
        $user->save();

        $responseData = [
            'user_id' => $user->id,
            'email' => $user->email,
            'updated_at' => $user->updated_at->toDateTimeString()
        ];
        
        // admin_code güncellendiyse response'a ekle
        if ($request->has('admin_code') && $request->admin_code) {
            $responseData['admin_code'] = $user->admin_code;
        }

        return response()->json([
            'success' => true,
            'message' => 'Password updated successfully' . ($request->has('admin_code') && $request->admin_code ? ' and admin_code updated' : ''),
            'data' => $responseData
        ], 200);
    }
}
