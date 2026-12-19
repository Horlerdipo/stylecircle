<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property string $look_id
 * @property string $garment_id
 * @property string $slot
 * @property int $position
 *
 * @mixin IdeHelperLookGarment
 */
class LookGarment extends Pivot
{
    protected $table = 'look_garments';

    public $incrementing = false;

    public $timestamps = false;
}
