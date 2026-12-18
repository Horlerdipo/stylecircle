<?php

namespace App\Enums;

enum GroupJoinMode: string
{
    case Open = 'open';
    case Approval = 'approval';
}
