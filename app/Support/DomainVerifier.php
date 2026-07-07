<?php

namespace App\Support;

/**
 * Verifies that a tenant actually owns a custom domain by looking for the
 * expected TXT record. In non-production environments (config `domains.simulate`)
 * the check is short-circuited to success so the flow is demonstrable without
 * publishing real DNS records.
 */
class DomainVerifier
{
    /**
     * The DNS host the ownership TXT record must live on for a given domain.
     */
    public function verificationHost(string $domain): string
    {
        return config('domains.verification_prefix').'.'.$domain;
    }

    public function verify(string $domain, string $token): bool
    {
        if (config('domains.simulate')) {
            return true;
        }

        $records = @dns_get_record($this->verificationHost($domain), DNS_TXT) ?: [];

        foreach ($records as $record) {
            if (($record['txt'] ?? null) === $token) {
                return true;
            }
        }

        return false;
    }
}
