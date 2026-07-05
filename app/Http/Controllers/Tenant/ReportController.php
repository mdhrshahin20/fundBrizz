<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Receipt;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Donation & tax reports over a date range: headline totals, a completed-donation
 * table with per-row tax receipts, and a CSV export.
 */
class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        [$from, $to] = $this->range($request);

        $completed = Donation::query()
            ->where('status', Donation::STATUS_COMPLETED)
            ->whereBetween('donated_at', [$from, $to]);

        $receiptFor = Receipt::query()->pluck('donation_id')->flip();

        $donations = (clone $completed)
            ->with(['donor:id,name', 'campaign:id,title'])
            ->latest('donated_at')
            ->take(500)
            ->get()
            ->map(fn (Donation $d): array => [
                'id' => $d->id,
                'donated_at' => $d->donated_at?->toDateString(),
                'donor' => $d->is_anonymous ? null : $d->donor?->name,
                'campaign' => $d->campaign?->title,
                'amount' => $d->amount,
                'currency' => $d->currency,
                'has_receipt' => $receiptFor->has($d->id),
            ]);

        return Inertia::render('tenant/reports', [
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
            'summary' => [
                'raised' => (int) (clone $completed)->sum('amount'),
                'count' => (clone $completed)->count(),
                'donors' => (int) (clone $completed)->distinct('donor_id')->count('donor_id'),
            ],
            'donations' => $donations,
            'receiptsEnabled' => tenant()->receiptSettings()['enabled'],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        return response()->streamDownload(function () use ($from, $to): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Date', 'Donor', 'Campaign', 'Amount', 'Currency', 'Method', 'Frequency']);

            Donation::query()
                ->where('status', Donation::STATUS_COMPLETED)
                ->whereBetween('donated_at', [$from, $to])
                ->with(['donor:id,name', 'campaign:id,title'])
                ->latest('donated_at')
                ->chunk(500, function ($rows) use ($out): void {
                    foreach ($rows as $d) {
                        fputcsv($out, [
                            $d->donated_at?->toDateString(),
                            $d->is_anonymous ? 'Anonymous' : $d->donor?->name,
                            $d->campaign?->title,
                            number_format($d->amount / 100, 2, '.', ''),
                            $d->currency,
                            $d->payment_method,
                            $d->frequency,
                        ]);
                    }
                });

            fclose($out);
        }, 'donations-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * The requested date range, defaulting to the last 30 days.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    private function range(Request $request): array
    {
        $to = $request->date('to')?->endOfDay() ?? now()->endOfDay();
        $from = $request->date('from')?->startOfDay() ?? now()->subDays(30)->startOfDay();

        return [$from, $to];
    }
}
