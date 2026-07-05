<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Receipt;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Tax receipts. The admin issues a receipt for a completed donation (lazily
 * created), which redirects to the public, print-optimized receipt page reachable
 * by token — donor-shareable, no login. (Swap in dompdf here for stored PDFs.)
 */
class ReceiptController extends Controller
{
    public function issue(Donation $donation): RedirectResponse
    {
        abort_unless($donation->status === Donation::STATUS_COMPLETED, 404);

        $receipt = Receipt::forDonation($donation);

        return redirect()->route('public.receipt.show', $receipt->token);
    }

    /**
     * Real server-side PDF download (dompdf), reachable by token.
     */
    public function download(string $token): HttpResponse
    {
        $receipt = Receipt::query()
            ->with(['donation.donor:id,name', 'donation.campaign:id,title'])
            ->where('token', $token)
            ->firstOrFail();

        return Pdf::loadView('receipts.pdf', $receipt->pdfData())
            ->download($receipt->reference().'.pdf');
    }

    public function show(string $token): Response
    {
        $receipt = Receipt::query()
            ->with(['donation.donor:id,name,email', 'donation.campaign:id,title'])
            ->where('token', $token)
            ->firstOrFail();

        $donation = $receipt->donation;
        $tenant = tenant();

        return Inertia::render('public/receipt', [
            'tenant' => [
                'name' => $tenant->name,
                'branding' => $tenant->branding(),
            ],
            'settings' => $tenant->receiptSettings(),
            'receipt' => [
                'reference' => $receipt->reference(),
                'issued_at' => $receipt->issued_at->toDateString(),
                'pdf_url' => '/r/'.$token.'/pdf',
            ],
            'donation' => [
                'amount' => $donation->amount,
                'currency' => $donation->currency,
                'donated_at' => $donation->donated_at?->toDateString(),
                'campaign' => $donation->campaign?->title,
                'donor' => $donation->is_anonymous ? null : $donation->donor?->name,
            ],
        ]);
    }
}
