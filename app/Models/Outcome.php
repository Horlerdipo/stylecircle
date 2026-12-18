<?php

namespace App\Models;

use App\Enums\OutcomeDecision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Outcome extends Model
{
    protected $primaryKey = 'group_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'group_id',
        'decision',
        'garment_id',
        'confidence_before',
        'confidence_after',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'decision' => OutcomeDecision::class,
            'confidence_before' => 'integer',
            'confidence_after' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function garment(): BelongsTo
    {
        return $this->belongsTo(Garment::class);
    }
}
