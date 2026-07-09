<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateBrandingStudioRequest;
use App\Http\Requests\UpdateOrganizationBrandingRequest;
use App\Http\Requests\UpdateOrganizationProfileRequest;
use App\Http\Requests\UpdateOrganizationReceiptsRequest;
use App\Http\Requests\UpdateOrganizationRegionalRequest;
use App\Support\BrandFonts;
use App\Support\Regions;
use App\Support\RolesAndPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        $tenant = tenant();

        if ($request->hasFile('logo')) {
            $this->deleteAsset($tenant->getAttribute('logo_path'));
            $stored = $request->file('logo')?->store((string) $tenant->getTenantKey(), 'branding');
            $tenant->setAttribute('logo_path', is_string($stored) ? $stored : null);
        } elseif ($data['remove_logo'] ?? false) {
            $this->deleteAsset($tenant->getAttribute('logo_path'));
            $tenant->setAttribute('logo_path', null);
            $tenant->setAttribute('logo_url', null);
        }

        $tenant->forceFill(['primary_color' => strtolower($data['primary_color'])])->save();

        return back()->with('status', 'Branding updated.');
    }

    /**
     * The full Branding Studio: uploaded assets, colours, font, dark-mode, with
     * an instant live preview on the client.
     */
    public function branding(Request $request): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/branding', [
            'canManage' => $request->user()->can(RolesAndPermissions::SETTINGS_MANAGE),
            'branding' => [
                'name' => $tenant->name,
                'tagline' => is_string($tenant->tagline) ? $tenant->tagline : null,
                'primary_color' => $tenant->primaryColor(),
                'secondary_color' => $tenant->secondaryColor(),
                'font' => $tenant->fontKey(),
                'dark_mode' => $tenant->darkMode(),
                'logo_url' => $tenant->logoUrl(),
                'banner_url' => $tenant->bannerUrl(),
                'favicon_url' => $tenant->faviconUrl(),
                'email_header_url' => $tenant->emailHeaderUrl(),
                'social_preview_url' => $tenant->socialPreviewUrl(),
            ],
            'fonts' => collect(BrandFonts::all())->map(fn (array $f, string $key): array => [
                'key' => $key,
                'label' => $f['label'],
                'stack' => $f['stack'],
                'google' => $f['google'],
            ])->values(),
        ]);
    }

    public function updateBrandingStudio(UpdateBrandingStudioRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $tenant = tenant();
        $dir = (string) $tenant->getTenantKey();

        $assets = [
            'logo' => 'logo_path',
            'banner' => 'banner_path',
            'favicon' => 'favicon_path',
            'email_header' => 'email_header_path',
            'social_preview' => 'social_preview_path',
        ];

        // Replace uploaded assets.
        foreach ($assets as $field => $column) {
            if ($request->hasFile($field)) {
                $this->deleteAsset($tenant->getAttribute($column));
                $stored = $request->file($field)?->store($dir, 'branding');
                $tenant->setAttribute($column, is_string($stored) ? $stored : null);
            }
        }

        // Clear any assets flagged for removal.
        foreach ($data['remove'] ?? [] as $key) {
            $column = $assets[$key] ?? null;
            if ($column !== null) {
                $this->deleteAsset($tenant->getAttribute($column));
                $tenant->setAttribute($column, null);
            }
        }

        $tenant->forceFill([
            'primary_color' => strtolower($data['primary_color']),
            'secondary_color' => isset($data['secondary_color']) ? strtolower($data['secondary_color']) : null,
            'font' => $data['font'] ?? 'system',
            'dark_mode' => (bool) ($data['dark_mode'] ?? false),
        ])->save();

        return back()->with('status', 'Branding saved.');
    }

    private function deleteAsset(mixed $path): void
    {
        if (is_string($path) && $path !== '') {
            Storage::disk('branding')->delete($path);
        }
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
