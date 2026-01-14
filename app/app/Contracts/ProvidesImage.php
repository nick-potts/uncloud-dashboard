<?php

namespace App\Contracts;

interface ProvidesImage
{
    public function getDeployableImage(): string;
}
