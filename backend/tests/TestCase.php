<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

/**
 * The base of the feature tests: each runs inside a fresh application.
 */
abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;
}
