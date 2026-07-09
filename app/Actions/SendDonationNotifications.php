<?php

namespace App\Actions;

use App\Models\Donation;
use App\Support\TenantEmailTemplates;

/**
 * Fires the donor thank-you and the owner "new donation" alert for a completed
 * gift. Delegates delivery (and all guarding) to {@see SendTenantNotification}.
 */
class SendDonationNotifications
{
    public function __construct(private SendTenantNotification $notifier) {}

    public function handle(Donation $donation): void
    {
        // donor_id is nullable (anonymous / donor-less gifts have no record).
        $donor = $donation->donor_id !== null ? $donation->donor : null;

        $context = [
            'donor_name' => ($donation->is_anonymous || $donor === null) ? 'A supporter' : $donor->name,
            'amount' => $this->money((int) $donation->amount, (string) $donation->currency),
            'campaign' => (string) $donation->campaign->title,
            'organization' => (string) tenant()->name,
            'date' => ($donation->donated_at ?? now())->format('F j, Y'),
        ];

        // Thank the donor (skip anonymous / donor-less gifts).
        $donorEmail = ($donation->is_anonymous || $donor === null) ? null : $donor->email;
        if (filled($donorEmail)) {
            $this->notifier->handle(TenantEmailTemplates::DONOR_THANK_YOU, $context, $donorEmail);
        }

        // Alert the organization.
        $ownerEmail = tenant()->owner_email;
        if (filled($ownerEmail)) {
            $this->notifier->handle(TenantEmailTemplates::OWNER_NEW_DONATION, $context, $ownerEmail);
        }
    }

    private function money(int $cents, string $currency): string
    {
        $symbols = ['USD' => '$', 'EUR' => '€', 'GBP' => '£', 'BDT' => '৳', 'AUD' => '$', 'CAD' => '$'];
        $amount = number_format($cents / 100, 2);
        $symbol = $symbols[$currency] ?? '';

        return $symbol !== '' ? $symbol.$amount : $amount.' '.$currency;
    }
}
