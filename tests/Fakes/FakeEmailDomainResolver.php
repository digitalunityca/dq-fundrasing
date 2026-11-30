<?php

namespace Tests\Fakes;

use App\Support\EmailDomainResolver;

/**
 * Every domain exists except those under the reserved ".invalid" top-level
 * domain, so tests never query real DNS.
 */
class FakeEmailDomainResolver extends EmailDomainResolver
{
    public function exists(string $domain): bool
    {
        return ! str_ends_with($domain, '.invalid');
    }
}
