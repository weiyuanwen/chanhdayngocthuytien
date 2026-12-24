<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExtensionCorsTest extends TestCase
{
    private function preflight(string $origin)
    {
        return $this->call('OPTIONS', '/api/messenger/contacts/sync', [], [], [], [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization,content-type',
        ]);
    }

    public function test_banana_one_extension_origin_passes_preflight(): void
    {
        $origin = 'chrome-extension://abcdefghijklmnopabcdefghijklmnop';
        $this->assertSame($origin, $this->preflight($origin)->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_other_origins_stay_blocked(): void
    {
        $this->assertNull($this->preflight('https://evil.test')->headers->get('Access-Control-Allow-Origin'));
        $this->assertNull($this->preflight('chrome-extension://short')->headers->get('Access-Control-Allow-Origin'));
    }
}
