<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Validator;

abstract class TestCase extends BaseTestCase
{
    /**
     * The "email:dns" rule answers from Laravel's fake DNS, so the suite runs
     * offline. Reserved domains such as ".invalid" still fail before any lookup.
     */
    protected function setUp(): void
    {
        parent::setUp();

        Validator::fakeDnsLookups();
    }
}
