<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Roll visit and location rows back with the rest of the test database.
     *
     * @var list<string>
     */
    protected array $connectionsToTransact = ['sqlite', 'counters', 'locations', 'calendar', 'activity'];
}
