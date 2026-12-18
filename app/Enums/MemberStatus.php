<?php

namespace App\Enums;

enum MemberStatus: string
{
    case Active = 'active';
    case Pending = 'pending';
    case Removed = 'removed';
}
