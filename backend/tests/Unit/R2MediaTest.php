<?php

namespace Tests\Unit;

use App\Models\WebsiteSetting;
use App\Support\R2Media;
use Tests\TestCase;

class R2MediaTest extends TestCase
{
    protected function tearDown(): void
    {
        R2Media::$diskFactory = null;
        parent::tearDown();
    }

    public function test_can_connect_returns_true_when_the_disk_call_succeeds(): void
    {
        $disk = new class
        {
            public function getClient()
            {
                return new class
                {
                    public function listObjectsV2($args)
                    {
                        return [];
                    }
                };
            }

            public function getConfig()
            {
                return ['bucket' => 'media'];
            }
        };
        R2Media::$diskFactory = fn () => $disk;

        $this->assertTrue(R2Media::canConnect(new WebsiteSetting()));
    }

    public function test_can_connect_returns_false_when_the_disk_call_throws(): void
    {
        $disk = new class
        {
            public function getClient()
            {
                return new class
                {
                    public function listObjectsV2($args)
                    {
                        throw new \RuntimeException('Access Denied');
                    }
                };
            }

            public function getConfig()
            {
                return ['bucket' => 'media'];
            }
        };
        R2Media::$diskFactory = fn () => $disk;

        $this->assertFalse(R2Media::canConnect(new WebsiteSetting()));
    }
}
