<?php

namespace App\Models;

use App\Enums\LookStatus;
use Database\Factories\LookFactory;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @mixin IdeHelperLook
 */
/**
 * @property LookStatus $status
 * @property Carbon|null $created_at
 *
 * @mixin IdeHelperLook
 */
class Look extends Model
{
    /** @use HasFactory<LookFactory> */
    use HasFactory, HasUlids;

    protected $fillable = [
        'group_id',
        'version',
        'parent_look_id',
        'created_by',
        'note',
        'status',
        'vto_session_id',
        'result_path',
    ];

    protected function casts(): array
    {
        return [
            'status' => LookStatus::class,
        ];
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return BelongsTo<Look, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Look::class, 'parent_look_id');
    }

    /** @return BelongsTo<User, $this> */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsToMany<Garment, $this, LookGarment> */
    public function garments(): BelongsToMany
    {
        return $this->belongsToMany(Garment::class, 'look_garments')
            ->using(LookGarment::class)
            ->withPivot(['slot', 'position'])
            ->orderByPivot('position');
    }

    /** @return BelongsTo<VtoSession, $this> */
    public function vtoSession(): BelongsTo
    {
        return $this->belongsTo(VtoSession::class);
    }
}
