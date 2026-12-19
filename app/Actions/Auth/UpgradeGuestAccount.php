<?php

namespace App\Actions\Auth;

use App\DTOs\Auth\UpgradeGuestData;
use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

final class UpgradeGuestAccount
{
    public function handle(User $user, UpgradeGuestData $data): User
    {
        if (! $user->isGuest()) {
            throw new ApiException('ALREADY_REGISTERED', 'This account is already registered.', 409);
        }

        $user->forceFill([
            'name' => $data->name ?? $user->name,
            'email' => $data->email,
            'password' => Hash::make($data->password),
            'is_guest' => false,
        ])->save();

        return $user->refresh();
    }
}
