<?php

namespace App\Enums;

enum DeploymentStatus: string
{
    case Committed = 'committed';
    case Deploying = 'deploying';
    case Deployed = 'deployed';
    case Failed = 'failed';
}
