<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVolunteerSignupRequest;
use App\Models\Volunteer;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public (unauthenticated) volunteer signup. New volunteers land as `pending`
 * for an admin to review.
 */
class PublicVolunteerController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('public/volunteer', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
            ],
            'availabilityOptions' => Volunteer::AVAILABILITY,
        ]);
    }

    public function store(StoreVolunteerSignupRequest $request): RedirectResponse
    {
        $data = $request->validated();

        Volunteer::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'skills' => $data['skills'] ?? [],
            'availability' => $data['availability'] ?? [],
            'notes' => $data['message'] ?? null,
            'status' => Volunteer::STATUS_PENDING,
        ]);

        return back()->with('status', "Thanks for signing up! We'll be in touch soon.");
    }
}
