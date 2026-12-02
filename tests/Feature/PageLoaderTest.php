<?php

namespace Tests\Feature;

use Tests\TestCase;

class PageLoaderTest extends TestCase
{
    public function test_pages_show_a_spinning_inhs_logo_while_loading(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('id="page-loader"', false)
            ->assertSee('page-loader-spin', false)
            ->assertSee('border-radius: 50%', false)
            ->assertSee('backdrop-filter: blur(6px)', false)
            ->assertSee('images/inhs-logo.png', false);
    }
}
