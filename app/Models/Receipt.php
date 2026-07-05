<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A tax receipt for a completed donation (tenant database).
 *
 * @property int $id
 * @property int $donation_id
 * @property int $number
 * @property string $token
 * @property Carbon $issued_at
 */
class Receipt extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'number' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Donation, $this>
     */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(Donation::class);
    }

    /**
     * The formatted receipt number (e.g. R-000042).
     */
    public function reference(): string
    {
        return 'R-'.str_pad((string) $this->number, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Flat data for the PDF template + receipt email (must run in tenant context).
     *
     * @return array<string, mixed>
     */
    public function pdfData(): array
    {
        $tenant = tenant();
        $branding = $tenant->branding();
        $settings = $tenant->receiptSettings();
        $donation = $this->donation;

        $formatted = number_format($donation->amount / 100, 2);
        $amount = $donation->currency === 'USD' ? '$'.$formatted : $donation->currency.' '.$formatted;

        return [
            'brand' => $branding['primary_color'],
            'tenantName' => $tenant->name,
            'taxId' => $settings['tax_id'],
            'statement' => $settings['statement'],
            'reference' => $this->reference(),
            'issuedAt' => $this->issued_at->toFormattedDateString(),
            'donor' => $donation->is_anonymous ? null : $donation->donor?->name,
            'donatedAt' => $donation->donated_at?->toFormattedDateString(),
            'campaign' => $donation->campaign?->title,
            'amount' => $amount,
        ];
    }

    /**
     * Get (or lazily issue) the receipt for a completed donation. The number is
     * the next sequential value within the tenant.
     */
    public static function forDonation(Donation $donation): self
    {
        $existing = static::query()->where('donation_id', $donation->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        return static::create([
            'donation_id' => $donation->id,
            'number' => (int) static::query()->max('number') + 1,
            'token' => Str::random(48),
            'issued_at' => now(),
        ]);
    }
}
