<?php

namespace App\Services\Builders;

use App\Contracts\BuildsImages;
use App\Data\BuildResult;
use App\Models\GitSource;

class SelfHostedBuilder implements BuildsImages
{
    public function build(GitSource $source, string $tag): BuildResult
    {
        return match ($source->build_method) {
            'dockerfile' => $this->buildDockerfile($source, $tag),
            'railpack' => $this->buildRailpack($source, $tag),
            default => BuildResult::failure("Unknown build method: {$source->build_method}"),
        };
    }

    private function buildDockerfile(GitSource $source, string $tag): BuildResult
    {
        // TODO: Implement dockerfile build
        // 1. Clone repo using GitProvider credentials
        // 2. Run docker build with context and dockerfile
        // 3. Tag and return image reference
        throw new \RuntimeException('Dockerfile builds not yet implemented');
    }

    private function buildRailpack(GitSource $source, string $tag): BuildResult
    {
        // TODO: Implement railpack build
        // 1. Clone repo using GitProvider credentials
        // 2. Run railpack to detect and build
        // 3. Tag and return image reference
        throw new \RuntimeException('Railpack builds not yet implemented');
    }
}
