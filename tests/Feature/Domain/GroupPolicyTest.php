<?php

use App\Enums\GroupStatus;
use App\Enums\MemberStatus;
use App\Models\Group;
use App\Models\User;

test('the owner can manage the group', function () {
    $group = Group::factory()->create();
    $owner = $group->owner;

    expect($owner->can('update', $group))->toBeTrue()
        ->and($owner->can('remix', $group))->toBeTrue()
        ->and($owner->can('close', $group))->toBeTrue()
        ->and($owner->can('invite', $group))->toBeTrue();
});

test('an active member can view and participate but not manage', function () {
    $group = Group::factory()->create();
    $member = User::factory()->create();
    joinAs($group, $member);

    expect($member->can('view', $group))->toBeTrue()
        ->and($member->can('participate', $group))->toBeTrue()
        ->and($member->can('update', $group))->toBeFalse()
        ->and($member->can('remix', $group))->toBeFalse()
        ->and($member->can('close', $group))->toBeFalse();
});

test('an outsider cannot view the group', function () {
    $group = Group::factory()->create();
    $outsider = User::factory()->create();

    expect($outsider->can('view', $group))->toBeFalse()
        ->and($outsider->can('participate', $group))->toBeFalse();
});

test('removed members lose access', function () {
    $group = Group::factory()->create();
    $member = User::factory()->create();
    joinAs($group, $member);

    $group->members()->updateExistingPivot($member->id, [
        'status' => MemberStatus::Removed->value,
    ]);

    expect($member->can('view', $group))->toBeFalse();
});

test('a closed group cannot be participated in', function () {
    $group = Group::factory()->create();
    $member = User::factory()->create();
    joinAs($group, $member);

    $group->update(['status' => GroupStatus::Closed]);

    expect($member->can('view', $group))->toBeTrue()
        ->and($member->can('participate', $group))->toBeFalse();
});
