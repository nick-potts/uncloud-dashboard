<?php

declare(strict_types=1);

namespace Tests;

use Tests\E2e\Support\TestClusterManager;

abstract class E2eTestCase extends TestCase
{
    protected static ?TestClusterManager $manager = null;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        static::$manager = new TestClusterManager(dirname(__DIR__));

        if (! static::$manager->isDockerAvailable()) {
            static::markTestSkipped('Docker is not available');
        }

        if (! static::$manager->isUcindAvailable()) {
            static::markTestSkipped('ucind binary not found in bin/');
        }

        if (! static::$manager->isUncloudApiAvailable()) {
            static::markTestSkipped('uncloud-api binary not found');
        }

        $clusterName = 'e2e-test-'.bin2hex(random_bytes(4));

        try {
            static::$manager->createCluster($clusterName, machines: 1);
            static::$manager->startApiServer();
        } catch (\Throwable $e) {
            static::$manager->cleanup();
            throw $e;
        }
    }

    public static function tearDownAfterClass(): void
    {
        static::$manager?->cleanup();
        static::$manager = null;

        parent::tearDownAfterClass();
    }

    protected function manager(): TestClusterManager
    {
        return static::$manager;
    }
}
