<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateWhiteLabelRequest;
use App\Support\PlanFeatures;
use App\Support\PlatformSettings;
use App\Support\RolesAndPermissions;
use App\Support\TenantAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * White-label controls for donor-facing surfaces: hide the platform credit, set
 * a custom support address, email sender name, and footer note. The feature is
 * plan-gated ({@see PlanFeatures::WHITE_LABEL}); the page always renders so lower
 * plans see the upsell, but the effective settings are gated in {@see Tenant::whiteLabel()}.
 */
class WhiteLabelController extends Controller
{
    public function edit(Request $request): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/white-label', [
            'canManage' => $request->user()->can(RolesAndPermissions::SETTINGS_MANAGE),
            'planAllows' => $tenant->planAllows(PlanFeatures::WHITE_LABEL),
            'platformName' => (string) PlatformSettings::get('platform_name'),
            'settings' => [
                'hide_platform_credit' => (bool) $tenant->white_label_hide_credit,
                'support_email' => is_string($tenant->white_label_support_email) ? $tenant->white_label_support_email : null,
                'footer_note' => is_string($tenant->white_label_footer_note) ? $tenant->white_label_footer_note : null,
            ],
        ]);
    }

    public function update(UpdateWhiteLabelRequest $request): RedirectResponse
    {
        $data = $request->validated();

        tenant()->forceFill([
            'white_label_hide_credit' => (bool) ($data['hide_platform_credit'] ?? false),
            'white_label_support_email' => $data['support_email'] ?? null,
            'white_label_footer_note' => $data['footer_note'] ?? null,
        ])->save();

        TenantAudit::record(
            'settings.white_label_updated',
            TenantAudit::MODULE_SETTINGS,
            null,
            [
                'hide_platform_credit' => (bool) ($data['hide_platform_credit'] ?? false),
                'support_email' => $data['support_email'] ?? null,
            ],
        );

        return back()->with('status', 'White-label settings saved.');
    }
}
