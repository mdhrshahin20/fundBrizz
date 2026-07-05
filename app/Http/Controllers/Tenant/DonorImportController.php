<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\ImportDonorsRequest;
use App\Models\Donor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CSV donor import. The file is parsed + column-mapped in the browser, then the
 * cleaned rows are posted here as JSON. Donors are de-duplicated by email
 * (existing records are updated, new ones created).
 */
class DonorImportController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('tenant/donors/import');
    }

    public function store(ImportDonorsRequest $request): RedirectResponse
    {
        /** @var array<int, array{name: string, email?: string|null, phone?: string|null}> $rows */
        $rows = $request->validated()['rows'];

        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($rows, &$created, &$updated): void {
            foreach ($rows as $row) {
                $email = isset($row['email']) ? trim((string) $row['email']) : '';
                $attributes = [
                    'name' => trim($row['name']),
                    'phone' => isset($row['phone']) ? trim((string) $row['phone']) : null,
                ];

                $existing = $email !== ''
                    ? Donor::query()->where('email', $email)->first()
                    : null;

                if ($existing !== null) {
                    $existing->update($attributes);
                    $updated++;
                } else {
                    Donor::create($attributes + ['email' => $email !== '' ? $email : null]);
                    $created++;
                }
            }
        });

        return redirect()->route('tenant.donors.index')
            ->with('status', "Imported {$created} new and updated {$updated} donors.");
    }
}
