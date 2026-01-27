<?php

namespace App\Contracts;

use App\Enums\CanvasableType;
use App\Enums\NodeDimentions;

interface Canvasable
{
    public function type(): CanvasableType;

    public function width(): NodeDimentions;

    public function height(): NodeDimentions;
}
