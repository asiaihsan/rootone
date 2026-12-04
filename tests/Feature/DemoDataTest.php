<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeder_creates_the_demo_system(): void
    {
        $this->seed();

        $this->assertDatabaseCount('tokens', 15);
        $this->assertDatabaseCount('contrast_pairs', 2);
        $this->assertDatabaseCount('versions', 2);
        $this->get('/api/v1/systems/rootone-demo/export')->assertOk()->assertSee('--primary-500: #1E3A5F;');
    }
}
