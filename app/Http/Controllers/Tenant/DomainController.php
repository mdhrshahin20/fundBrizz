<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ConnectDomainRequest;
use App\Models\Tenant;
use App\Support\DomainVerifier;
use App\Support\RolesAndPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The tenant "Connect your domain" flow: request a white-label domain, view the
 * DNS records to add, verify ownership, and disconnect. A verified domain is
 * written to the central `domains` table so tenancy resolves it to this tenant
 * (see InitializeTenancyByDomainOrSubdomain).
 */
class DomainController extends Controller
{
    public function __construct(private DomainVerifier $verifier) {}

    public function edit(Request $request): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/domain', [
            'canManage' => $request->user()->can(RolesAndPermissions::SETTINGS_MANAGE),
            'subdomainUrl' => $tenant->url(),
            'domain' => $this->domainState($tenant),
        ]);
    }

    public function store(ConnectDomainRequest $request): RedirectResponse
    {
        $tenant = tenant();
        $domain = $request->validated()['domain'];

        // Drop any previously-connected domain row before switching targets.
        $this->removeDomainRow($tenant);

        $tenant->forceFill([
            'custom_domain' => $domain,
            'custom_domain_token' => 'bloom-verify='.Str::lower(Str::random(32)),
            'custom_domain_verified_at' => null,
        ])->save();

        return back()->with('status', 'Domain saved. Add the DNS records, then verify.');
    }

    public function verify(): RedirectResponse
    {
        $tenant = tenant();
        $domain = $tenant->customDomain();

        if ($domain === null) {
            return back()->with('error', 'Add a domain first.');
        }

        $token = is_string($tenant->custom_domain_token) ? $tenant->custom_domain_token : '';

        if (! $this->verifier->verify($domain, $token)) {
            return back()->with('error', 'We couldn’t find the verification record yet. DNS can take a while to propagate — try again shortly.');
        }

        // Publish the domain so tenancy resolves it to this tenant. Guard against
        // a race where the row already exists.
        if (! $tenant->domains()->where('domain', $domain)->exists()) {
            $tenant->domains()->create(['domain' => $domain]);
        }

        $tenant->forceFill([
            'custom_domain_verified_at' => now()->toIso8601String(),
        ])->save();

        return back()->with('status', 'Your domain is connected and live.');
    }

    public function destroy(): RedirectResponse
    {
        $tenant = tenant();

        $this->removeDomainRow($tenant);

        $tenant->forceFill([
            'custom_domain' => null,
            'custom_domain_token' => null,
            'custom_domain_verified_at' => null,
        ])->save();

        return back()->with('status', 'Custom domain disconnected.');
    }

    /**
     * Remove the connected custom-domain row (never the bare subdomain label).
     */
    private function removeDomainRow(Tenant $tenant): void
    {
        $domain = $tenant->customDomain();

        if ($domain !== null) {
            $tenant->domains()->where('domain', $domain)->delete();
        }
    }

    /**
     * The domain panel state for the frontend: current domain, status, and the
     * DNS records the tenant must publish.
     *
     * @return array{
     *     value: string|null,
     *     status: string,
     *     verified_at: string|null,
     *     url: string|null,
     *     records: list<array{type: string, host: string, value: string, note: string}>
     * }
     */
    private function domainState(Tenant $tenant): array
    {
        $domain = $tenant->customDomain();
        $token = is_string($tenant->custom_domain_token) ? $tenant->custom_domain_token : '';

        $records = [];

        if ($domain !== null) {
            $base = parse_url((string) config('app.url'));
            $scheme = $base['scheme'] ?? 'http';
            $port = isset($base['port']) ? ':'.$base['port'] : '';

            $records = [
                [
                    'type' => 'TXT',
                    'host' => $this->verifier->verificationHost($domain),
                    'value' => $token,
                    'note' => 'Proves you own the domain.',
                ],
                [
                    'type' => 'CNAME',
                    'host' => $domain,
                    'value' => (string) config('domains.cname_target'),
                    'note' => 'Points traffic to the platform. Use an A record to '.config('domains.ip').' for an apex domain.',
                ],
            ];

            $url = $tenant->customDomainVerified()
                ? $scheme.'://'.$domain.$port.'/'
                : null;
        } else {
            $url = null;
        }

        return [
            'value' => $domain,
            'status' => $tenant->customDomainStatus(),
            'verified_at' => is_string($tenant->custom_domain_verified_at) ? $tenant->custom_domain_verified_at : null,
            'url' => $url,
            'records' => $records,
        ];
    }
}
