<?php

namespace Tests\Feature;

use Tests\TestCase;

class DevicePingTest extends TestCase
{
    public function test_device_ping_requires_token(): void
    {
        $this->getJson('/api/device/ping')
            ->assertUnauthorized()
            ->assertJson(['error' => 'Unauthorized device.']);
    }

    public function test_device_ping_identifies_smartdtr_with_token(): void
    {
        $token = (string) config('smartdtr.device_token');

        $this->withHeader('X-Device-Token', $token)
            ->getJson('/api/device/ping')
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'service' => 'smartdtr',
                'app' => 'INHS SMART-DTR',
            ]);
    }

    public function test_device_ping_accepts_bearer_token(): void
    {
        $token = (string) config('smartdtr.device_token');

        $this->withToken($token)
            ->getJson('/api/device/ping')
            ->assertOk()
            ->assertJson(['ok' => true, 'service' => 'smartdtr']);
    }
}
