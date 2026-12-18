<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class GuestAuthController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'is_guest' => true,
        ]);

        Auth::login($user);

        $token = $user->createToken($data['device_name'] ?? 'web')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    public function upgrade(Request $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isGuest()) {
            throw new ApiException('ALREADY_REGISTERED', 'This account is already registered.', 409);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user->forceFill([
            'name' => $data['name'] ?? $user->name,
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'is_guest' => false,
        ])->save();

        return new UserResource($user->refresh());
    }
}
