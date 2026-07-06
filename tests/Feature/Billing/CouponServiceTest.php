<?php

namespace Tests\Feature\Billing;

use App\Models\Coupon;
use App\Models\Plan;
use App\Support\Billing\CouponService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CouponServiceTest extends TestCase
{
    use RefreshDatabase;

    private function plan(int $monthly = 4900): Plan
    {
        return Plan::create([
            'id' => 'growth',
            'name' => 'Growth',
            'price' => $monthly,
            'monthly_price' => $monthly,
            'currency' => 'usd',
            'interval' => 'month',
        ]);
    }

    private function service(): CouponService
    {
        return app(CouponService::class);
    }

    public function test_percentage_and_fixed_discounts_are_computed(): void
    {
        $percent = new Coupon(['type' => Coupon::TYPE_PERCENTAGE, 'value' => 25]);
        $this->assertSame(1225, $percent->discountFor(4900));

        $fixed = new Coupon(['type' => Coupon::TYPE_FIXED, 'value' => 2000]);
        $this->assertSame(2000, $fixed->discountFor(4900));

        // A fixed discount never exceeds the price.
        $this->assertSame(1000, (new Coupon(['type' => Coupon::TYPE_FIXED, 'value' => 5000]))->discountFor(1000));

        $lifetime = new Coupon(['type' => Coupon::TYPE_LIFETIME_DISCOUNT, 'value' => 30]);
        $this->assertTrue($lifetime->isForever());
        $this->assertSame(1470, $lifetime->discountFor(4900));
    }

    public function test_a_valid_coupon_resolves_and_previews(): void
    {
        $plan = $this->plan();
        Coupon::create(['code' => 'WELCOME50', 'type' => Coupon::TYPE_PERCENTAGE, 'value' => 50]);

        $coupon = $this->service()->resolve('welcome50', $plan);
        $preview = $this->service()->preview($coupon, $plan);

        $this->assertSame(2450, $preview['discount']);
        $this->assertSame(2450, $preview['total']);
    }

    public function test_an_expired_or_inactive_coupon_is_rejected(): void
    {
        $plan = $this->plan();
        Coupon::create(['code' => 'OLD', 'type' => Coupon::TYPE_PERCENTAGE, 'value' => 10, 'expires_at' => now()->subDay()]);

        $this->expectException(ValidationException::class);
        $this->service()->resolve('OLD', $plan);
    }

    public function test_a_coupon_restricted_to_another_plan_is_rejected(): void
    {
        $plan = $this->plan();
        Coupon::create(['code' => 'PROONLY', 'type' => Coupon::TYPE_PERCENTAGE, 'value' => 10, 'plan_id' => 'pro']);

        $this->expectException(ValidationException::class);
        $this->service()->resolve('PROONLY', $plan);
    }

    public function test_a_coupon_below_its_minimum_purchase_is_rejected(): void
    {
        $plan = $this->plan(1900);
        Coupon::create(['code' => 'BIGSPEND', 'type' => Coupon::TYPE_PERCENTAGE, 'value' => 10, 'min_amount' => 5000]);

        $this->expectException(ValidationException::class);
        $this->service()->resolve('BIGSPEND', $plan);
    }

    public function test_a_coupon_at_its_redemption_cap_is_rejected(): void
    {
        $plan = $this->plan();
        Coupon::create(['code' => 'MAXED', 'type' => Coupon::TYPE_PERCENTAGE, 'value' => 10, 'max_redemptions' => 1, 'redeemed_count' => 1]);

        $this->expectException(ValidationException::class);
        $this->service()->resolve('MAXED', $plan);
    }

    public function test_redeeming_increments_the_counter_and_logs_a_redemption(): void
    {
        $coupon = Coupon::create(['code' => 'TRACKED', 'type' => Coupon::TYPE_PERCENTAGE, 'value' => 10]);

        $this->service()->redeem($coupon, 'tenant-123');

        $this->assertSame(1, $coupon->fresh()->redeemed_count);
        $this->assertDatabaseHas('coupon_redemptions', ['coupon_id' => $coupon->id, 'tenant_id' => 'tenant-123']);
    }
}
