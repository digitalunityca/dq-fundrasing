<?php

namespace App\Support;

/**
 * Asks DNS whether an email domain can receive mail: it has an MX record,
 * or at least an A or AAAA record (mail servers fall back to those).
 * Tests swap it for a fake so they never reach the network.
 */
class EmailDomainResolver
{
    public function exists(string $domain): bool
    {
        $domain = idn_to_ascii(rtrim($domain, '.'), IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);

        if ($domain === false || $domain === '' || ! str_contains($domain, '.')) {
            return false;
        }

        foreach (['MX', 'A', 'AAAA'] as $type) {
            if (checkdnsrr($domain.'.', $type)) {
                return true;
            }
        }

        return false;
    }
}
