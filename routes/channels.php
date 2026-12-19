<?php

use App\Models\Group;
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

// Presence channel: active members of a group. Pending, removed and outsiders
// cannot subscribe.
Broadcast::channel('group.{groupId}', function (User $user, string $groupId) {
    $group = Group::query()->find($groupId);

    if (! $group instanceof Group || ! $group->hasMember($user->id)) {
        return false;
    }

    return [
        'id' => $user->id,
        'name' => $user->name,
    ];
});
