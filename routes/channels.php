<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// Private per-user channel: try-on results and quota messages that must never
// reach other group members.
Broadcast::channel('user.{id}', function (User $user, string $id) {
    return (string) $user->id === (string) $id;
});
