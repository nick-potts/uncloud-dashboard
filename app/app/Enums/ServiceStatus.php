<?php

namespace App\Enums;

enum ServiceStatus: string
{
    case Uncommitted = 'uncommitted';
    case Offline = 'offline';
    case Online = 'online';
    case Deploying = 'deploying';
    case Failed = 'failed';
}
