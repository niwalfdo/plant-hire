<?php

namespace App\Enums;

enum HireJobStatus: string
{
    case Draft = 'draft';
    case Quoted = 'quoted';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
}
