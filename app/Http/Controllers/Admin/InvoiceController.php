<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformInvoice;
use App\Models\Tenant;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform invoice ledger for the super-admin: the real recognized revenue,
 * derived from paid invoices (populated by Stripe webhooks). Unlike the MRR
 * figures on the dashboard, these are actual charged amounts.
 */
class InvoiceController extends Controller
{
    public function index(): Response
    {
        $tenantNames = Tenant::query()->pluck('name', 'id');

        $paid = PlatformInvoice::query()->where('status', PlatformInvoice::STATUS_PAID);

        return Inertia::render('admin/invoices', [
            'summary' => [
                'revenue_month' => (int) (clone $paid)
                    ->where('paid_at', '>=', now()->startOfMonth())
                    ->sum('total'),
                'revenue_year' => (int) (clone $paid)
                    ->where('paid_at', '>=', now()->startOfYear())
                    ->sum('total'),
                'revenue_total' => (int) (clone $paid)->sum('total'),
                'outstanding' => (int) PlatformInvoice::query()
                    ->whereIn('status', [PlatformInvoice::STATUS_PENDING, PlatformInvoice::STATUS_FAILED])
                    ->sum('total'),
            ],
            'invoices' => PlatformInvoice::query()
                ->latest()
                ->paginate(25)
                ->withQueryString()
                ->through(fn (PlatformInvoice $i): array => [
                    'id' => $i->id,
                    'number' => $i->number,
                    'tenant' => $tenantNames->get($i->tenant_id) ?? $i->tenant_id,
                    'plan' => $i->plan_id,
                    'total' => $i->total,
                    'currency' => $i->currency,
                    'status' => $i->status,
                    'paid_at' => $i->paid_at?->toDateString(),
                    'created_at' => $i->created_at?->toDateString(),
                ]),
        ]);
    }
}
