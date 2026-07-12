<?php

namespace App\Models;

use Database\Factories\DonorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A donor (tenant database): the CRM record for a person or organization that
 * gives. Lifetime value is derived from their completed donations.
 *
 * @property int $id
 * @property string $name
 * @property string|null $email
 * @property string|null $phone
 * @property string|null $notes
 * @property array<int, string>|null $tags
 * @property bool $email_opt_out
 * @property string|null $unsubscribe_token
 */
class Donor extends Model
{
    /** @use HasFactory<DonorFactory> */
    use HasFactory;

    /** A donor is flagged "major" once lifetime giving reaches this (in cents). */
    public const MAJOR_DONOR_CENTS = 50000;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'email_opt_out' => 'boolean',
        ];
    }

    /**
     * The donor's stable one-click unsubscribe token, minted on first use.
     */
    public function unsubscribeToken(): string
    {
        if (empty($this->unsubscribe_token)) {
            $this->forceFill(['unsubscribe_token' => Str::random(48)])->save();
        }

        return (string) $this->unsubscribe_token;
    }

    /**
     * @return HasMany<Donation, $this>
     */
    public function donations(): HasMany
    {
        return $this->hasMany(Donation::class);
    }

    /**
     * The donor's lifetime giving (completed donations only), in minor units.
     */
    public function lifetimeValue(): int
    {
        return (int) $this->donations()
            ->where('status', Donation::STATUS_COMPLETED)
            ->sum('amount');
    }
}
