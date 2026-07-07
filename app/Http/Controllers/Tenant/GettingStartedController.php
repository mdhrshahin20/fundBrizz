<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Support\ActivationChecklist;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The post-onboarding "Workspace Ready" success checklist — a guided activation
 * view a new tenant lands on after finishing the wizard, instead of an empty
 * dashboard.
 */
class GettingStartedController extends Controller
{
    public function index(): Response
    {
        $tenant = tenant();

        return Inertia::render('tenant/getting-started', [
            'workspace' => [
                'name' => $tenant->name,
                'url' => $tenant->url(),
            ],
            'checklist' => ActivationChecklist::for($tenant),
        ]);
    }
}
