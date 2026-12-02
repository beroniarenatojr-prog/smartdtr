<?php

namespace Tests\Feature;

use Tests\TestCase;

class DevicePingTest extends TestCase
{
    public function test_device_ping_identifies_smartdtr_without_token(): void
    {
        $this->getJson('/api/device/ping')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'service' => 'smartdtr',
                'app' => 'INHS SMART-DTR',
            ]);
    }

    public function test_device_ping_still_accepts_device_token_header(): void
    {
        $token = (string) config('smartdtr.device_token');

        $this->withHeader('X-Device-Token', $token)
            ->getJson('/api/device/ping')
            ->assertOk()
            ->assertJson(['ok' => true, 'service' => 'smartdtr']);
    }
}
