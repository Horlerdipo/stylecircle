<?php

use App\Enums\MemberStatus;
use App\Models\Group;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class)->in('Feature');
uses(TestCase::class)->in('Unit');

function joinAs(Group $group, User $user): void
{
    $group->members()->attach($user->id, [
        'role' => 'member',
        'status' => MemberStatus::Active->value,
        'joined_at' => now(),
    ]);
}
