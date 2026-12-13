<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CreatesVillains;
use Tests\TestCase;

/*
 * Feature tests run inside the Laravel application, on the villfind_testing
 * database (see phpunit.xml), which RefreshDatabase migrates once and rolls
 * back after each test. Unit tests run on plain PHPUnit, without the app.
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class, CreatesVillains::class)
    ->in('Feature');
