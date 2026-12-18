<?php

namespace App\Models;

use Database\Factories\ProfilePhotoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property Carbon|null $clothsy_image_expires_at
 *
 * @mixin IdeHelperProfilePhoto
 */
class ProfilePhoto extends Model
{
    /** @use HasFactory<ProfilePhotoFactory> */
    use HasFactory, HasUlids, SoftDeletes;

    protected $fillable = [
        'user_id',
        'storage_path',
        'sha256',
        'clothsy_image_id',
        'clothsy_image_expires_at',
        'consent_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'clothsy_image_expires_at' => 'datetime',
            'consent_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @param  Builder<ProfilePhoto>  $query
     * @return Builder<ProfilePhoto>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function hasFreshClothsyImage(): bool
    {
        return $this->clothsy_image_id !== null
            && $this->clothsy_image_expires_at !== null
            && $this->clothsy_image_expires_at->isFuture();
    }
}
