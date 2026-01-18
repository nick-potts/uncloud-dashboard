<?php

namespace App\Enums;

enum FieldType: string
{
    case String = 'string';
    case Integer = 'integer';
    case KeyValue = 'keyvalue';
    case Collection = 'collection';
}
