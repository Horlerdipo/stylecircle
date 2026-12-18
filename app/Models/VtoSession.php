<?php

namespace App\Models;

use App\Enums\VtoKind;
use App\Enums\VtoStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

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
 */
class VtoSession extends Model
{
    use HasFactory, HasUlids;

    protected $fillable = [
        'kind',
        'requester_id',
        'group_id',
        'look_id',
        'garment_id',
        'profile_photo_id',
        'cache_key',
        'idempotency_key',
        'clothsy_tryon_id',
        'status',
        'priority',
        'attempts',
        'error_code',
        'error_message',
        'result_path',
        'result_expires_at',
        'shared_to_group_at',
        'queued_at',
        'started_at',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'kind' => VtoKind::class,
            'status' => VtoStatus::class,
            'priority' => 'integer',
            'result_expires_at' => 'datetime',
            'shared_to_group_at' => 'datetime',
            'queued_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function garment(): BelongsTo
    {
        return $this->belongsTo(Garment::class);
    }

    public function profilePhoto(): BelongsTo
    {
        return $this->belongsTo(ProfilePhoto::class);
    }

    public function look(): BelongsTo
    {
        return $this->belongsTo(Look::class);
    }

    public function isFinished(): bool
    {
        return in_array($this->status, [VtoStatus::Succeeded, VtoStatus::Failed, VtoStatus::Cancelled], true);
    }

    public static function queuePositionFor(self $session): int
    {
        return static::query()
            ->where('status', VtoStatus::Queued->value)
            ->where(function ($query) use ($session) {
                $query->where('priority', '>', $session->priority)
                    ->orWhere(function ($query) use ($session) {
                        $query->where('priority', $session->priority)
                            ->where('queued_at', '<', $session->queued_at);
                    });
            })
            ->count() + 1;
    }

    public static function signedImageUrl(self $session): ?string
    {
        if ($session->result_path === null) {
            return null;
        }

        return URL::temporarySignedRoute('vto.image', now()->addHour(), [
            'session' => $session->id,
        ]);
    }
}
