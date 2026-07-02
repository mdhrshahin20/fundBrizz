<?php

namespace App\Http\Requests;

use App\Support\PlanFeatures;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'price' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'currency' => ['required', 'string', 'size:3'],
            'interval' => ['required', Rule::in(['month', 'year'])],
            'stripe_price_id' => ['nullable', 'string', 'max:255'],
            'trial_days' => ['required', 'integer', 'min:0', 'max:365'],
            'features' => ['array'],
            'features.*' => ['string', 'max:255'],
            'is_active' => ['boolean'],
            'sort_order' => ['required', 'integer', 'min:0'],

            'flags' => ['array'],
            'flags.*' => ['boolean'],
            'limits' => ['array'],
            'limits.*' => ['nullable', 'integer', 'min:0'],
            'permissions' => ['array'],
            'permissions.*' => ['string', Rule::in(PlanFeatures::gatedPermissions())],
        ];
    }

    /**
     * Attributes ready for Plan::create/update: price converted to cents and
     * entitlements assembled from the known registry keys.
     *
     * @return array<string, mixed>
     */
    public function planAttributes(): array
    {
        return [
            'name' => $this->string('name')->toString(),
            'description' => $this->input('description'),
            'price' => (int) round(((float) $this->input('price')) * 100),
            'currency' => strtolower($this->string('currency')->toString()),
            'interval' => $this->string('interval')->toString(),
            'stripe_price_id' => $this->input('stripe_price_id') ?: null,
            'trial_days' => (int) $this->input('trial_days'),
            'features' => array_values(array_filter(
                (array) $this->input('features', []),
                fn ($feature) => filled($feature),
            )),
            'entitlements' => $this->normalizedEntitlements(),
            'is_active' => $this->boolean('is_active'),
            'sort_order' => (int) $this->input('sort_order'),
        ];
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
