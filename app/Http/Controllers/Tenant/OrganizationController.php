<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrganizationBrandingRequest;
use App\Http\Requests\UpdateOrganizationProfileRequest;
use App\Http\Requests\UpdateOrganizationReceiptsRequest;
use App\Http\Requests\UpdateOrganizationRegionalRequest;
use App\Support\Regions;
use App\Support\RolesAndPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Organization-wide settings for the current tenant: profile, branding, and
 * regional (timezone / currency). Branding + regional live in the tenant `data`
 * JSON column (no migration). Gated by the settings permissions.
 */
class OrganizationController extends Controller
{
    public function edit(Request $request): Response
    {
        $tenant = tenant();
        $branding = $tenant->branding();

        return Inertia::render('tenant/organization', [
            'canManage' => $request->user()->can(RolesAndPermissions::SETTINGS_MANAGE),
            'organization' => [
                'name' => $tenant->name,
                'tagline' => $branding['tagline'],
                'description' => is_string($tenant->description) ? $tenant->description : null,
                'primary_color' => $branding['primary_color'],
                'logo_url' => $branding['logo_url'],
                'timezone' => is_string($tenant->timezone) ? $tenant->timezone : 'UTC',
                'currency' => is_string($tenant->currency) ? $tenant->currency : 'USD',
                'hostname' => $tenant->hostname(),
                'receipts' => $tenant->receiptSettings(),
            ],
            'options' => [
                'currencies' => Regions::currencies(),
                'timezones' => Regions::timezones(),
            ],
        ]);
    }

    public function updateProfile(UpdateOrganizationProfileRequest $request): RedirectResponse
    {
        $data = $request->validated();

        tenant()->forceFill([
            'name' => $data['name'],
            'tagline' => $data['tagline'] ?? null,
            'description' => $data['description'] ?? null,
        ])->save();

        return back()->with('status', 'Organization profile updated.');
    }

    public function updateBranding(UpdateOrganizationBrandingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        tenant()->forceFill([
            'primary_color' => strtolower($data['primary_color']),
            'logo_url' => $data['logo_url'] ?? null,
        ])->save();

        return back()->with('status', 'Branding updated.');
    }

    public function updateRegional(UpdateOrganizationRegionalRequest $request): RedirectResponse
    {
        $data = $request->validated();

        tenant()->forceFill([
            'timezone' => $data['timezone'],
            'currency' => $data['currency'],
        ])->save();

        return back()->with('status', 'Regional settings updated.');
    }

    public function updateReceipts(UpdateOrganizationReceiptsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        tenant()->forceFill([
            'receipts_enabled' => (bool) ($data['receipts_enabled'] ?? false),
            'tax_id' => $data['tax_id'] ?? null,
            'receipt_statement' => $data['receipt_statement'] ?? null,
        ])->save();

        return back()->with('status', 'Receipt settings updated.');
    }
}
