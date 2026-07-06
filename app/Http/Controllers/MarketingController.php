<?php

namespace App\Http\Controllers;

use App\Support\PublicPlans;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public Bloom marketing site, served on the central domain. Each method
 * renders a static Inertia page wrapped in the marketing layout. No tenancy or
 * auth is required — these are the top-of-funnel pages.
 */
class MarketingController extends Controller
{
    public function product(): Response
    {
        return Inertia::render('marketing/product');
    }

    public function features(): Response
    {
        return Inertia::render('marketing/features');
    }

    public function pricing(): Response
    {
        return Inertia::render('marketing/pricing', [
            'plans' => PublicPlans::all(),
        ]);
    }

    public function useCases(): Response
    {
        return Inertia::render('marketing/use-cases');
    }

    public function integrations(): Response
    {
        return Inertia::render('marketing/integrations');
    }

    public function security(): Response
    {
        return Inertia::render('marketing/security');
    }

    public function about(): Response
    {
        return Inertia::render('marketing/about');
    }

    public function comparison(): Response
    {
        return Inertia::render('marketing/comparison');
    }

    public function contact(): Response
    {
        return Inertia::render('marketing/contact');
    }
}
