<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Plan;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * CRUD for platform discount coupons (super-admin).
 */
class CouponController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/coupons', [
            'coupons' => Coupon::query()->latest()->get()->map(fn (Coupon $c): array => [
                'id' => $c->id,
                'code' => $c->code,
                'type' => $c->type,
                'duration' => $c->duration,
                'value' => $c->value,
                'label' => $c->label(),
                'min_amount' => $c->min_amount,
                'plan_id' => $c->plan_id,
                'max_redemptions' => $c->max_redemptions,
                'redeemed_count' => $c->redeemed_count,
                'expires_at' => $c->expires_at?->toDateString(),
                'is_active' => $c->is_active,
                'redeemable' => $c->isRedeemable(),
            ])->all(),
            'plans' => Plan::query()->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['code'] = strtoupper($data['code']);

        // Fixed discounts are entered in dollars; store minor units.
        if ($data['type'] === Coupon::TYPE_FIXED) {
            $data['value'] *= 100;
        } elseif (in_array($data['type'], [Coupon::TYPE_PERCENTAGE, Coupon::TYPE_LIFETIME_DISCOUNT], true)) {
            $data['value'] = min(100, $data['value']);
        }

        // Minimum purchase is entered in dollars.
        if (isset($data['min_amount'])) {
            $data['min_amount'] = (int) round($data['min_amount'] * 100);
        }

        // Lifetime discounts always recur.
        $data['duration'] = $data['type'] === Coupon::TYPE_LIFETIME_DISCOUNT
            ? Coupon::DURATION_FOREVER
            : ($data['duration'] ?? Coupon::DURATION_ONCE);

        Coupon::query()->create($data);

        Audit::record('coupon.created', 'coupons', $data['code'], $data);

        return back()->with('status', 'Coupon created.');
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update([
            'is_active' => $request->boolean('is_active'),
        ]);

        Audit::record('coupon.updated', 'coupons', $coupon->code, ['is_active' => $coupon->is_active]);

        return back()->with('status', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        Audit::record('coupon.deleted', 'coupons', $code);

        return back()->with('status', 'Coupon deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', Rule::unique('coupons', 'code')],
            'type' => ['required', Rule::in([
                Coupon::TYPE_PERCENTAGE,
                Coupon::TYPE_FIXED,
                Coupon::TYPE_TRIAL_EXTENSION,
                Coupon::TYPE_LIFETIME_DISCOUNT,
            ])],
            'duration' => ['nullable', Rule::in([Coupon::DURATION_ONCE, Coupon::DURATION_FOREVER])],
            'value' => ['required', 'integer', 'min:1'],
            'min_amount' => ['nullable', 'numeric', 'min:0'],
            'plan_id' => ['nullable', 'string', Rule::exists('plans', 'id')],
            'max_redemptions' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);
    }
}
