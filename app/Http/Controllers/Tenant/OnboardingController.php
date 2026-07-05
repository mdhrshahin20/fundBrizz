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
            ],
            'options' => [
                'currencies' => Regions::currencies(),
                'timezones' => Regions::timezones(),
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
        ])->save();

        $tenant->markOnboarded();

        return redirect()->route('dashboard')
            ->with('status', "You're all set — welcome to {$tenant->name}!");
    }
}
