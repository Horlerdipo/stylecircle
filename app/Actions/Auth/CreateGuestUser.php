<?php

namespace App\Actions\Auth;

use App\Models\User;

final class CreateGuestUser
{
    public function handle(string $name): User
    {
        return User::create([
            'name' => $name,
            'is_guest' => true,
        ]);
    }
}
