<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompleteOnboardingRequest;
use App\Models\Tenant;
use App\Support\Regions;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Post-signup onboarding wizard: a new org sets its name, branding, and regional
 * settings before entering the app. Completion is recorded on the tenant so the
 * dashboard stops redirecting here (see DashboardController).
 */
class OnboardingController extends Controller
{
    public function show(): Response|RedirectResponse
    {
        $tenant = tenant();

        // Already set up — no need to walk the wizard again.
        if ($tenant->isOnboarded()) {
            return redirect()->route('dashboard');
        }

        $branding = $tenant->branding();

        return Inertia::render('onboarding', [
            'organization' => [
                'name' => $tenant->name,
                'tagline' => $branding['tagline'],
                'primary_color' => $branding['primary_color'],
                'logo_url' => $branding['logo_url'],
                'currency' => is_string($tenant->currency) ? $tenant->currency : 'USD',
                'timezone' => is_string($tenant->timezone) ? $tenant->timezone : 'UTC',
                'country' => is_string($tenant->country) ? $tenant->country : null,
                'language' => is_string($tenant->language) ? $tenant->language : 'en',
                'org_type' => is_string($tenant->org_type) ? $tenant->org_type : null,
                'team_size' => is_string($tenant->team_size) ? $tenant->team_size : null,
                'expected_raise' => is_string($tenant->expected_raise) ? $tenant->expected_raise : null,
                'referral_source' => is_string($tenant->referral_source) ? $tenant->referral_source : null,
            ],
            'options' => [
                'currencies' => Regions::currencies(),
                'timezones' => Regions::timezones(),
                'countries' => Regions::countries(),
                'languages' => Regions::languages(),
            ],
        ]);
    }

    public function store(CompleteOnboardingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        /** @var Tenant $tenant */
        $tenant = tenant();

        $tenant->forceFill([
            'name' => $data['name'],
            'tagline' => $data['tagline'] ?? null,
            'primary_color' => strtolower($data['primary_color']),
            'logo_url' => $data['logo_url'] ?? null,
            'currency' => $data['currency'],
            'timezone' => $data['timezone'],
            'country' => $data['country'] ?? null,
            'language' => $data['language'] ?? 'en',
            'org_type' => $data['org_type'],
            'team_size' => $data['team_size'],
            'expected_raise' => $data['expected_raise'],
            'referral_source' => $data['referral_source'] ?? null,
        ])->save();

        $tenant->markOnboarded();

        // Land on the activation checklist rather than an empty dashboard.
        return redirect()->route('tenant.getting-started')
            ->with('status', "You're all set — welcome to {$tenant->name}!");
    }
}
