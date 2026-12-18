<?php

namespace App\Enums;

enum OutcomeDecision: string
{
    case Bought = 'bought';
    case Skipped = 'skipped';
    case Undecided = 'undecided';
}
