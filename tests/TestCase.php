<?php

namespace Tests;

use App\Support\EmailDomainResolver;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Fakes\FakeEmailDomainResolver;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->instance(EmailDomainResolver::class, new FakeEmailDomainResolver);
    }
}
