<?php

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Concerns\CreatesTestData;

abstract class TestCase extends BaseTestCase
{
    use CreatesTestData, RefreshDatabase;
}
