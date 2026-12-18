<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\MemberStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

/**
 * @mixin IdeHelperUser
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasUlids, Notifiable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_guest',
        'avatar_path',
        'adult_confirmed_at',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_guest' => 'boolean',
            'adult_confirmed_at' => 'datetime',
        ];
    }

    /** @return HasMany<Group, $this> */
    public function ownedGroups(): HasMany
    {
        return $this->hasMany(Group::class, 'owner_id');
    }

    /** @return BelongsToMany<Group, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'group_members')
            ->withPivot(['role', 'status', 'joined_at', 'last_seen_at'])
            ->withTimestamps();
    }

    /** @return BelongsToMany<Group, $this> */
    public function activeGroups(): BelongsToMany
    {
        return $this->groups()->wherePivot('status', MemberStatus::Active->value);
    }

    /** @return HasMany<ProfilePhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ProfilePhoto::class);
    }

    /** @return HasOne<ProfilePhoto, $this> */
    public function activePhoto(): HasOne
    {
        return $this->hasOne(ProfilePhoto::class)->where('is_active', true)->latestOfMany();
    }

    /** @return HasMany<VtoSession, $this> */
    public function vtoSessions(): HasMany
    {
        return $this->hasMany(VtoSession::class, 'requester_id');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<Vote, $this> */
    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function isGuest(): bool
    {
        return (bool) $this->is_guest;
    }
}
