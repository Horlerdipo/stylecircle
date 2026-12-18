<?php

namespace App\Actions\Auth;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class UpgradeGuestAccount
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(User $user, array $data): User
    {
        if (! $user->isGuest()) {
            throw new ApiException('ALREADY_REGISTERED', 'This account is already registered.', 409);
        }

        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        $name = $data['name'] ?? $user->name;

        if (! is_string($email) || ! is_string($password) || ! is_string($name)) {
            throw new ApiException('INVALID_INPUT', 'A name, email and password are required.', 422);
        }

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'is_guest' => false,
        ])->save();

        return $user->refresh();
    }
}
