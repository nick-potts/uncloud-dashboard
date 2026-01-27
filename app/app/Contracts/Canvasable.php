<?php

namespace App\Contracts;

use App\Enums\CanvasableType;
use App\Enums\NodeDimensions;

interface Canvasable
{
    public function type(): CanvasableType;

    public function width(): NodeDimensions;

    public function height(): NodeDimensions;
}
