<?php

namespace App\Enums;

enum ActivityType: string
{
    case Created = 'created';
    case Updated = 'updated';
    case StatusChanged = 'status_changed';
    case Scheduled = 'scheduled';
    case Rescheduled = 'rescheduled';
    case ScheduleCancelled = 'schedule_cancelled';
}
