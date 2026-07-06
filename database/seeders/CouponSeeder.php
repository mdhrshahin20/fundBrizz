<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

/**
 * Seeds a handful of example discount codes covering each coupon type.
 */
class CouponSeeder extends Seeder
{
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'WELCOME50',
                'type' => Coupon::TYPE_PERCENTAGE,
                'duration' => Coupon::DURATION_ONCE,
                'value' => 50,
            ],
            [
                'code' => '20OFF',
                'type' => Coupon::TYPE_FIXED,
                'duration' => Coupon::DURATION_ONCE,
                'value' => 2000, // $20.00
            ],
            [
                'code' => 'BLACKFRIDAY',
                'type' => Coupon::TYPE_PERCENTAGE,
                'duration' => Coupon::DURATION_ONCE,
                'value' => 30,
                'max_redemptions' => 100,
                'expires_at' => now()->addMonths(2),
            ],
            [
                'code' => 'LIFETIME30',
                'type' => Coupon::TYPE_LIFETIME_DISCOUNT,
                'duration' => Coupon::DURATION_FOREVER,
                'value' => 30,
            ],
        ];

        foreach ($coupons as $coupon) {
            Coupon::query()->updateOrCreate(['code' => $coupon['code']], $coupon);
        }
    }
}
