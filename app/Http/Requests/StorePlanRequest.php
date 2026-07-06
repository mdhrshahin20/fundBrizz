<?php

namespace App\Http\Requests;

use App\Support\PlanFeatures;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validation + normalization for creating a plan. Prices are entered in the
 * major currency unit (dollars) and stored as cents; entitlements are validated
 * against the PlanFeatures registry so only known flags/limits/permissions land
 * in the database.
 */
class StorePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route is already gated by the `super-admin` middleware.
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            // Per-period pricing (major units). At least one is required — see
            // withValidator(). Legacy `price`/`interval` are accepted as a fallback.
            'monthly_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'yearly_price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'lifetime_price' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:1000000'],
            'interval' => ['nullable', Rule::in(['month', 'year'])],
            'currency' => ['required', 'string', 'size:3'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'features' => ['array'],
            'features.*' => ['string', 'max:255'],
            'is_active' => ['boolean'],
            'is_popular' => ['boolean'],
            'is_recommended' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],

            'flags' => ['array'],
            'flags.*' => ['boolean'],
            'limits' => ['array'],
            'limits.*' => ['nullable', 'integer', 'min:0'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(PlanFeatures::gatedPermissions())],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $prices = [$this->periodCents('monthly_price'), $this->periodCents('yearly_price'), $this->periodCents('lifetime_price')];

            if (array_filter($prices, fn ($p) => $p !== null) === [] && $this->legacyPrimaryCents() === null) {
                $validator->errors()->add('monthly_price', 'Set at least one price (monthly, yearly, or lifetime).');
            }
        });
    }

    /**
     * Attributes ready for Plan::create/update: prices converted to cents and
     * entitlements assembled from the known registry keys. The legacy
     * `price`/`interval` are derived from the period prices (monthly preferred)
     * so billing, MRR, and price->plan reconciliation keep working unchanged.
     *
     * @return array<string, mixed>
     */
    public function planAttributes(): array
    {
        $monthly = $this->periodCents('monthly_price');
        $yearly = $this->periodCents('yearly_price');
        $lifetime = $this->periodCents('lifetime_price');

        // Fall back to the legacy single-price input when no period is supplied.
        if ($monthly === null && $yearly === null && $lifetime === null) {
            $legacy = $this->legacyPrimaryCents();
            if ($this->string('interval')->toString() === 'year') {
                $yearly = $legacy;
            } else {
                $monthly = $legacy;
            }
        }

        // Primary recurring price: monthly, else yearly, else lifetime.
        $primaryInterval = $monthly !== null ? 'month' : ($yearly !== null ? 'year' : 'month');
        $primaryPrice = $monthly ?? $yearly ?? $lifetime ?? 0;

        return [
            'name' => $this->string('name')->toString(),
            'description' => $this->input('description'),
            'monthly_price' => $monthly,
            'yearly_price' => $yearly,
            'lifetime_price' => $lifetime,
            'price' => $primaryPrice,
            'interval' => $primaryInterval,
            'currency' => strtolower($this->string('currency')->toString()),
            'trial_days' => (int) $this->input('trial_days'),
            'features' => array_values(array_filter(
                (array) $this->input('features', []),
                fn ($feature) => filled($feature),
            )),
            'entitlements' => $this->normalizedEntitlements(),
            'is_active' => $this->boolean('is_active'),
            'is_popular' => $this->boolean('is_popular'),
            'is_recommended' => $this->boolean('is_recommended'),
            'sort_order' => (int) $this->input('sort_order'),
        ];
    }

    /**
     * A period price field converted to cents, or null when left blank.
     */
    private function periodCents(string $field): ?int
    {
        $value = $this->input($field);

        return ($value === null || $value === '') ? null : (int) round(((float) $value) * 100);
    }

    /**
     * The legacy single `price` input in cents, or null when absent.
     */
    private function legacyPrimaryCents(): ?int
    {
        $value = $this->input('price');

        return ($value === null || $value === '') ? null : (int) round(((float) $value) * 100);
    }

    /**
     * Build the entitlements payload restricted to the registry's known keys.
     *
     * @return array{flags: array<string, bool>, limits: array<string, int|null>, permissions: array<int, string>}
     */
    protected function normalizedEntitlements(): array
    {
        $flagsInput = (array) $this->input('flags', []);
        $limitsInput = (array) $this->input('limits', []);
        $permissionsInput = (array) $this->input('permissions', []);

        $flags = [];
        foreach (array_keys(PlanFeatures::flags()) as $flag) {
            $flags[$flag] = (bool) ($flagsInput[$flag] ?? false);
        }

        $limits = [];
        foreach (array_keys(PlanFeatures::limits()) as $key) {
            $value = $limitsInput[$key] ?? null;
            $limits[$key] = ($value === null || $value === '') ? null : (int) $value;
        }

        $permissions = array_values(array_intersect(
            $permissionsInput,
            PlanFeatures::gatedPermissions(),
        ));

        return [
            'flags' => $flags,
            'limits' => $limits,
            'permissions' => $permissions,
        ];
    }
}
