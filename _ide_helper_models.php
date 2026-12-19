<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */


namespace App\Models{
/**
 * @property-read Group|null $group
 * @property Carbon|null $created_at
 * @property string $id
 * @property string $group_id
 * @property string|null $garment_id
 * @property string|null $look_id
 * @property string $user_id
 * @property string|null $parent_id
 * @property string $body
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Garment|null $garment
 * @property-read Comment|null $parent
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Comment> $replies
 * @property-read int|null $replies_count
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereBody($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereGarmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereLookId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereParentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Comment withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperComment {}
}

namespace App\Models{
/**
 * @property GarmentCategory $category
 * @property GarmentSource $source
 * @property string $title
 * @property string $image_path
 * @property string $image_sha256
 * @property bool $vto_supported
 * @property string $id
 * @property string|null $merchant
 * @property string|null $product_url
 * @property int|null $price_minor
 * @property string|null $currency
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Comment> $comments
 * @property-read int|null $comments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Look> $looks
 * @property-read int|null $looks_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Vote> $votes
 * @property-read int|null $votes_count
 * @method static \Database\Factories\GarmentFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereCategory($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereCurrency($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereImagePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereImageSha256($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereMerchant($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment wherePriceMinor($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereProductUrl($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereSource($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Garment whereVtoSupported($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperGarment {}
}

namespace App\Models{
/**
 * @property GroupStatus $status
 * @property GroupJoinMode $join_mode
 * @property Carbon $expires_at
 * @property string $id
 * @property string $owner_id
 * @property string $title
 * @property string|null $description
 * @property string $invite_code
 * @property string|null $current_look_id
 * @property int $event_seq
 * @property int $member_cap
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $activeMembers
 * @property-read int|null $active_members_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Comment> $comments
 * @property-read int|null $comments_count
 * @property-read \App\Models\Look|null $currentLook
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\GroupEvent> $events
 * @property-read int|null $events_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Look> $looks
 * @property-read int|null $looks_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\User> $members
 * @property-read int|null $members_count
 * @property-read \App\Models\Outcome|null $outcome
 * @property-read \App\Models\User $owner
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Vote> $votes
 * @property-read int|null $votes_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\VtoSession> $vtoSessions
 * @property-read int|null $vto_sessions_count
 * @method static \Database\Factories\GroupFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereCurrentLookId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereDescription($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereEventSeq($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereInviteCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereJoinMode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereMemberCap($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereOwnerId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereTitle($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Group whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperGroup {}
}

namespace App\Models{
/**
 * @property int $seq
 * @property array<string, mixed> $payload
 * @property Carbon|null $created_at
 * @property string $group_id
 * @property string $type
 * @property-read \App\Models\Group $group
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent wherePayload($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent whereSeq($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupEvent whereType($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperGroupEvent {}
}

namespace App\Models{
/**
 * @property string $group_id
 * @property string $user_id
 * @property \App\Enums\MemberRole $role
 * @property \App\Enums\MemberStatus $status
 * @property \Illuminate\Support\Carbon|null $joined_at
 * @property \Illuminate\Support\Carbon|null $last_seen_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Group $group
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereJoinedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereLastSeenAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereRole($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|GroupMember whereUserId($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperGroupMember {}
}

namespace App\Models{
/**
 * @property LookStatus $status
 * @property Carbon|null $created_at
 * @property string $id
 * @property string $group_id
 * @property int $version
 * @property string|null $parent_look_id
 * @property string $created_by
 * @property string|null $note
 * @property string|null $vto_session_id
 * @property string|null $result_path
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $createdBy
 * @property-read \App\Models\LookGarment|null $pivot
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Garment> $garments
 * @property-read int|null $garments_count
 * @property-read \App\Models\Group $group
 * @property-read Look|null $parent
 * @property-read \App\Models\VtoSession|null $vtoSession
 * @method static \Database\Factories\LookFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereCreatedBy($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereNote($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereParentLookId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereResultPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereVersion($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Look whereVtoSessionId($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperLook {}
}

namespace App\Models{
/**
 * @property string $look_id
 * @property string $garment_id
 * @property string $slot
 * @property int $position
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LookGarment newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LookGarment newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LookGarment query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LookGarment whereGarmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LookGarment whereLookId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LookGarment wherePosition($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|LookGarment whereSlot($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperLookGarment {}
}

namespace App\Models{
/**
 * @property string $group_id
 * @property \App\Enums\OutcomeDecision $decision
 * @property string|null $garment_id
 * @property int|null $confidence_before
 * @property int|null $confidence_after
 * @property \Illuminate\Support\Carbon|null $decided_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Garment|null $garment
 * @property-read \App\Models\Group $group
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereConfidenceAfter($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereConfidenceBefore($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereDecidedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereDecision($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereGarmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Outcome whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperOutcome {}
}

namespace App\Models{
/**
 * @property Carbon|null $clothsy_image_expires_at
 * @property string $id
 * @property string $user_id
 * @property string $storage_path
 * @property string $sha256
 * @property string|null $clothsy_image_id
 * @property \Illuminate\Support\Carbon $consent_at
 * @property bool $is_active
 * @property \Illuminate\Support\Carbon|null $deleted_at
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto active()
 * @method static \Database\Factories\ProfilePhotoFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereClothsyImageExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereClothsyImageId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereConsentAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereDeletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereIsActive($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereSha256($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereStoragePath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|ProfilePhoto withoutTrashed()
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperProfilePhoto {}
}

namespace App\Models{
/**
 * @property string $id
 * @property string $name
 * @property string|null $email
 * @property \Illuminate\Support\Carbon|null $email_verified_at
 * @property string|null $password
 * @property bool $is_guest
 * @property string|null $avatar_path
 * @property \Illuminate\Support\Carbon|null $adult_confirmed_at
 * @property string|null $remember_token
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Group> $activeGroups
 * @property-read int|null $active_groups_count
 * @property-read \App\Models\ProfilePhoto|null $activePhoto
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Comment> $comments
 * @property-read int|null $comments_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Group> $groups
 * @property-read int|null $groups_count
 * @property-read \Illuminate\Notifications\DatabaseNotificationCollection<int, \Illuminate\Notifications\DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Group> $ownedGroups
 * @property-read int|null $owned_groups_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\ProfilePhoto> $photos
 * @property-read int|null $photos_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Laravel\Sanctum\PersonalAccessToken> $tokens
 * @property-read int|null $tokens_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\Vote> $votes
 * @property-read int|null $votes_count
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \App\Models\VtoSession> $vtoSessions
 * @property-read int|null $vto_sessions_count
 * @method static \Database\Factories\UserFactory factory($count = null, $state = [])
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereAdultConfirmedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereAvatarPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmail($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereEmailVerifiedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereIsGuest($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereName($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User wherePassword($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereRememberToken($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperUser {}
}

namespace App\Models{
/**
 * @property int $id
 * @property string $group_id
 * @property string $garment_id
 * @property string $user_id
 * @property string|null $look_id
 * @property int $value
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read \App\Models\Garment $garment
 * @property-read \App\Models\Group $group
 * @property-read \App\Models\User $user
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereGarmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereLookId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereUpdatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereUserId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Vote whereValue($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperVote {}
}

namespace App\Models{
/**
 * @property VtoStatus $status
 * @property VtoKind $kind
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon|null $queued_at
 * @property Carbon|null $result_expires_at
 * @property Carbon|null $created_at
 * @property-read Garment $garment
 * @property-read ProfilePhoto|null $profilePhoto
 * @property string $id
 * @property string $requester_id
 * @property string|null $group_id
 * @property string|null $look_id
 * @property string $garment_id
 * @property string $profile_photo_id
 * @property string $cache_key
 * @property string $idempotency_key
 * @property string|null $clothsy_tryon_id
 * @property int $priority
 * @property int $attempts
 * @property string|null $error_code
 * @property string|null $error_message
 * @property string|null $result_path
 * @property \Illuminate\Support\Carbon|null $shared_to_group_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property string|null $client_idempotency_key
 * @property string|null $thumbnail_path
 * @property-read \App\Models\Group|null $group
 * @property-read \App\Models\Look|null $look
 * @property-read \App\Models\User $requester
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereAttempts($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereCacheKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereClientIdempotencyKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereClothsyTryonId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereCompletedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereCreatedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereErrorCode($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereErrorMessage($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereGarmentId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereGroupId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereIdempotencyKey($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereKind($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereLookId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession wherePriority($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereProfilePhotoId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereQueuedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereRequesterId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereResultExpiresAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereResultPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereSharedToGroupAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereStartedAt($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereStatus($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereThumbnailPath($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|VtoSession whereUpdatedAt($value)
 * @mixin \Eloquent
 */
	#[\AllowDynamicProperties]
	class IdeHelperVtoSession {}
}

