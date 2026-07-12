<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Donor;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One-click, password-less marketing unsubscribe reached from the footer of a
 * broadcast. Flipping the opt-out is idempotent; transactional receipts still send.
 */
class PublicUnsubscribeController extends Controller
{
    public function show(string $token): Response
    {
        $donor = Donor::query()->where('unsubscribe_token', $token)->firstOrFail();

        if (! $donor->email_opt_out) {
            $donor->forceFill(['email_opt_out' => true])->save();
        }

        return Inertia::render('public/unsubscribe', [
            'tenant' => [
                'name' => tenant()->name,
                'branding' => tenant()->branding(),
            ],
            'email' => $donor->email,
        ]);
    }
}
