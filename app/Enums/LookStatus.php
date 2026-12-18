<?php

namespace App\Enums;

enum LookStatus: string
{
    case Rendering = 'rendering';
    case Ready = 'ready';
    case Failed = 'failed';
}
