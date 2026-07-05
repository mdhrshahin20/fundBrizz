<?php

namespace App\Actions;

use App\Mail\ReceiptMail;
use App\Models\Donation;
use App\Models\Receipt;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Issues and emails a tax receipt for a completed gift, when receipts are enabled
 * and the donor is identifiable. Shared by the public checkout flows and the admin
 * "mark paid" action. Failures are reported but never bubble up to block the caller.
 */
class SendDonationReceipt
{
    public function handle(Donation $donation): void
    {
        if (! tenant()->receiptSettings()['enabled'] || $donation->is_anonymous) {
            return;
        }

        $email = $donation->donor?->email;

        if (blank($email)) {
            return;
        }

        try {
            $receipt = Receipt::forDonation($donation);
            Mail::to($email)->queue(new ReceiptMail($receipt->pdfData()));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
