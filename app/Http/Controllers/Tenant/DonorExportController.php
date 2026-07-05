<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Donation;
use App\Models\Donor;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams the tenant's donors as a CSV download. Lifetime value is exported in
 * major units (dollars) for spreadsheet friendliness.
 */
class DonorExportController extends Controller
{
    public function index(): StreamedResponse
    {
        $filename = 'donors-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function (): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                return;
            }

            fputcsv($out, ['Name', 'Email', 'Phone', 'Tags', 'Lifetime value', 'Gifts', 'Last gift']);

            Donor::query()
                ->withSum(['donations as ltv' => fn ($q) => $q->where('status', Donation::STATUS_COMPLETED)], 'amount')
                ->withCount(['donations as gifts' => fn ($q) => $q->where('status', Donation::STATUS_COMPLETED)])
                ->withMax(['donations as last_gift' => fn ($q) => $q->where('status', Donation::STATUS_COMPLETED)], 'donated_at')
                ->orderBy('name')
                ->chunk(500, function ($donors) use ($out): void {
                    foreach ($donors as $donor) {
                        fputcsv($out, [
                            $donor->name,
                            $donor->email,
                            $donor->phone,
                            implode(', ', $donor->tags ?? []),
                            number_format((int) ($donor->getAttribute('ltv') ?? 0) / 100, 2, '.', ''),
                            (int) $donor->getAttribute('gifts'),
                            $donor->getAttribute('last_gift'),
                        ]);
                    }
                });

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}
