<?php

namespace App\Enums;

enum FieldCategory: string
{
    case Source = 'source';
    case Scaling = 'scaling';
    case Environment = 'environment';
    case Metadata = 'metadata';
    case Networking = 'networking';
    case Storage = 'storage';
}
