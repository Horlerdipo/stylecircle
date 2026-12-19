<?php

namespace App\Models;

use App\Enums\GroupJoinMode;
use App\Enums\GroupStatus;
use App\Enums\MemberStatus;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property GroupStatus $status
 * @property GroupJoinMode $join_mode
 * @property Carbon $expires_at
 *
 * @mixin IdeHelperGroup
 */
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'owner_id',
        'title',
        'description',
        'invite_code',
        'join_mode',
        'status',
        'current_look_id',
        'event_seq',
        'member_cap',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'join_mode' => GroupJoinMode::class,
            'status' => GroupStatus::class,
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'group_members')
            ->withPivot(['role', 'status', 'joined_at', 'last_seen_at'])
            ->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function activeMembers(): BelongsToMany
    {
        return $this->members()->wherePivot('status', MemberStatus::Active->value);
    }

    /** @return HasMany<Look, $this> */
    public function looks(): HasMany
    {
        return $this->hasMany(Look::class);
    }

    /** @return BelongsTo<Look, $this> */
    public function currentLook(): BelongsTo
    {
        return $this->belongsTo(Look::class, 'current_look_id');
    }

    /** @return HasMany<Vote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<VtoSession, $this> */
    public function vtoSessions(): HasMany
    {
        return $this->hasMany(VtoSession::class);
    }

    /** @return HasMany<GroupEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(GroupEvent::class);
    }

    /** @return HasOne<Outcome, $this> */
    public function outcome(): HasOne
    {
        return $this->hasOne(Outcome::class);
    }

    public function isActive(): bool
    {
        return $this->status === GroupStatus::Active;
    }

    public function hasMember(string $userId): bool
    {
        return $this->members()
            ->wherePivot('status', MemberStatus::Active->value)
            ->whereKey($userId)
            ->exists();
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }
}
