<?php

namespace Tests\Unit;

use App\Support\PusherFailure;
use PHPUnit\Framework\TestCase;
use Pusher\ApiErrorException;
use RuntimeException;

class PusherFailureTest extends TestCase
{
    public function test_diagnostics_distinguish_authentication_quota_and_network_without_leaking_upstream_data(): void
    {
        foreach ([401 => 'xác thực', 403 => 'hạn mức', 0 => 'kết nối'] as $status => $expected) {
            $error = new ApiErrorException('sensitive upstream response', $status);
            $description = PusherFailure::description($error);
            $this->assertStringContainsString($expected, $description);
            $this->assertStringNotContainsString('sensitive', $description);
            $this->assertSame($status, PusherFailure::safeContext($error)['http_status']);
        }

        $this->assertStringContainsString('Chưa lưu đủ', PusherFailure::description(new RuntimeException('Chưa lưu đủ thông tin Pusher.')));
    }
}
