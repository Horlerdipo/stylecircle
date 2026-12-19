<?php

namespace App\Models;

use App\Enums\GarmentCategory;
use App\Enums\GarmentSource;
use Database\Factories\GarmentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property GarmentCategory $category
 * @property GarmentSource $source
 * @property string $title
 * @property string $image_path
 * @property string $image_sha256
 * @property bool $vto_supported
 *
 * @mixin IdeHelperGarment
 */
class Garment extends Model
{
    /** @use HasFactory<GarmentFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'source',
        'merchant',
        'product_url',
        'title',
        'category',
        'price_minor',
        'currency',
        'image_path',
        'image_sha256',
        'vto_supported',
    ];

    protected function casts(): array
    {
        return [
            'source' => GarmentSource::class,
            'category' => GarmentCategory::class,
            'vto_supported' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Look, $this> */
    public function looks(): BelongsToMany
    {
        return $this->belongsToMany(Look::class, 'look_garments')
            ->withPivot(['slot', 'position']);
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
}
