<?php

namespace App\Http\Controllers;

use App\Support\PublicPlans;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The application root ("/"). On a tenant subdomain it sends the user into the
 * app; on the central domain it shows the marketing landing page.
 *
 * Routes are intentionally NOT domain-constrained (which would bake an absolute,
 * port-less host into Wayfinder's generated URLs and break same-origin requests
 * during local development). Central vs tenant is decided by tenancy context.
 */
class HomeController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        if (tenancy()->initialized) {
            return redirect('/dashboard');
        }

        return Inertia::render('marketing/home', [
            'plans' => PublicPlans::all(),
        ]);
    }
}
