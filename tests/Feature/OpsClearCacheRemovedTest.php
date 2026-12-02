<?php

namespace Tests\Feature;

use Tests\TestCase;

class OpsClearCacheRemovedTest extends TestCase
{
    public function test_ops_clear_cache_route_is_gone(): void
    {
        $this->get('/ops/clear-cache?token=smdtr_pwa_20261123_clear')
            ->assertNotFound();
    }

    public function test_home_ops_clear_query_no_longer_clears_cache(): void
    {
        $this->get('/?ops_clear=smdtr_pwa_20261123_clear')
            ->assertOk()
            ->assertSee('SMART', false);
    }
}
