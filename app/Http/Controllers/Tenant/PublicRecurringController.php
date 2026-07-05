<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ManageRecurringRequest;
use App\Models\RecurringDonation;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Password-less donor self-service portal, reached via a signed manage link
 * (magic link). A donor can change the amount, pause, resume, or cancel their own
 * recurring gift without an account.
 */
class PublicRecurringController extends Controller
{
    public function show(string $token): Response
    {
        $recurring = $this->resolve($token);

        return Inertia::render('public/recurring', [
            'tenant' => ['name' => tenant()->name, 'branding' => tenant()->branding()],
            'token' => $token,
            'recurring' => [
                'donor' => $recurring->donor?->name,
                'campaign' => $recurring->campaign?->title,
                'amount' => $recurring->amount,
                'currency' => $recurring->currency,
                'frequency' => $recurring->frequency,
                'status' => $recurring->status,
                'next_charge_at' => $recurring->next_charge_at?->toDateString(),
            ],
        ]);
    }

    public function update(ManageRecurringRequest $request, string $token): RedirectResponse
    {
        $recurring = $this->resolve($token);
        $data = $request->validated();

        $recurring->applyAction(
            $data['action'],
            isset($data['amount']) ? (float) $data['amount'] : null,
        );

        return redirect()->to('/give/'.$token)->with('status', 'Your recurring gift was updated.');
    }

    private function resolve(string $token): RecurringDonation
    {
        return RecurringDonation::query()
            ->with(['donor:id,name', 'campaign:id,title'])
            ->where('manage_token', $token)
            ->firstOrFail();
    }
}
