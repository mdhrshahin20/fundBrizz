<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TaxRate;
use App\Support\Audit;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tax rules for platform billing: configurable rates per country/type, a
 * reverse-charge flag, and a switch to defer calculation to Stripe Tax.
 */
class TaxController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/taxes', [
            'rates' => TaxRate::query()->latest()->get()->map(fn (TaxRate $r): array => [
                'id' => $r->id,
                'name' => $r->name,
                'country' => $r->country,
                'type' => $r->type,
                'percent' => $r->percent(),
                'reverse_charge' => $r->reverse_charge,
                'is_active' => $r->is_active,
            ])->all(),
            'stripeTax' => PlatformSettings::bool('stripe_tax_enabled'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'country' => ['nullable', 'string', 'size:2'],
            'type' => ['required', Rule::in([TaxRate::TYPE_VAT, TaxRate::TYPE_GST, TaxRate::TYPE_SALES])],
            'percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'reverse_charge' => ['boolean'],
        ]);

        TaxRate::query()->create([
            'name' => $data['name'],
            'country' => isset($data['country']) ? strtoupper($data['country']) : null,
            'type' => $data['type'],
            'rate_bps' => (int) round(((float) $data['percent']) * 100),
            'reverse_charge' => $request->boolean('reverse_charge'),
            'is_active' => true,
        ]);

        Audit::record('tax_rate.created', 'settings', $data['name'], $data);

        return back()->with('status', 'Tax rate added.');
    }

    public function destroy(TaxRate $taxRate): RedirectResponse
    {
        $name = $taxRate->name;
        $taxRate->delete();

        Audit::record('tax_rate.deleted', 'settings', $name);

        return back()->with('status', 'Tax rate removed.');
    }

    public function toggleStripeTax(Request $request): RedirectResponse
    {
        PlatformSettings::put(['stripe_tax_enabled' => $request->boolean('enabled') ? '1' : '0']);

        return back()->with('status', 'Stripe Tax setting updated.');
    }
}
