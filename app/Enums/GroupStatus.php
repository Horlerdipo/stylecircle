<?php

namespace App\Enums;

enum GroupStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
    case Expired = 'expired';
}
