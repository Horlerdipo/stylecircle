<?php

namespace App\Models;

use App\Enums\LookStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Look extends Model
{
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

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Look::class, 'parent_look_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function garments(): BelongsToMany
    {
        return $this->belongsToMany(Garment::class, 'look_garments')
            ->withPivot(['slot', 'position'])
            ->orderByPivot('position');
    }

    public function vtoSession(): BelongsTo
    {
        return $this->belongsTo(VtoSession::class);
    }
}
