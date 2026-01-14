<?php

namespace App\Contracts;

use App\Data\BuildResult;
use App\Models\GitSource;

interface BuildsImages
{
    public function build(GitSource $source, string $tag): BuildResult;
}
