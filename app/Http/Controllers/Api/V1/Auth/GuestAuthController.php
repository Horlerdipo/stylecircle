<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Actions\Auth\CreateGuestUser;
use App\Actions\Auth\UpgradeGuestAccount;
use App\DTOs\Auth\UpgradeGuestData;
use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class GuestAuthController extends Controller
{
    public function store(Request $request, CreateGuestUser $action): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'device_name' => ['sometimes', 'string', 'max:100'],
        ]);

        $user = $action->handle((string) $data['name']);

        Auth::login($user);

        $token = $user->createToken($data['device_name'] ?? 'web')->plainTextToken;

        return response()->json([
            'user' => new UserResource($user),
            'token' => $token,
        ], 201);
    }

    public function upgrade(Request $request, UpgradeGuestAccount $action): UserResource
    {
        /** @var User $user */
        $user = $request->user();

        /** @var array{name?: string, email: string, password: string} $data */
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:60'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        return new UserResource($action->handle($user, UpgradeGuestData::fromValidated($data)));
    }
}
