<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\ClerkTokens;

abstract class TestCase extends BaseTestCase
{
    use ClerkTokens;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureClerk();
    }
}
