<?php

namespace App\Enums;

enum DeploymentStatus: string
{
    case Pending = 'pending';
    case Deploying = 'deploying';
    case Deployed = 'deployed';
    case Failed = 'failed';
}
