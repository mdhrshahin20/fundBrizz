<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Tenant\PublicHomeController;
use App\Support\PublicPlans;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The application root ("/"). On a tenant subdomain it always shows the
 * organization's public home page — for anonymous visitors AND signed-in staff
 * (who get a "Dashboard" shortcut on the page). On the central domain it shows
 * the marketing landing page.
 *
 * Routes are intentionally NOT domain-constrained (which would bake an absolute,
 * port-less host into Wayfinder's generated URLs and break same-origin requests
 * during local development). Central vs tenant is decided by tenancy context.
 */
class HomeController extends Controller
{
    public function __invoke(): Response
    {
        if (tenancy()->initialized) {
            return app(PublicHomeController::class)->index();
        }

        return Inertia::render('marketing/home', [
            'plans' => PublicPlans::all(),
        ]);
    }
}
