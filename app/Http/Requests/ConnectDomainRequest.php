<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Stancl\Tenancy\Database\Models\Domain;

/**
 * Validates a custom-domain connection request: a well-formed FQDN that isn't
 * one of the platform's own central domains.
 */
class ConnectDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Lower-case and trim the domain (strip any scheme/path a user pastes) before
     * validation so uniqueness and format checks are consistent.
     */
    protected function prepareForValidation(): void
    {
        $domain = (string) $this->input('domain');
        $domain = strtolower(trim($domain));
        $domain = preg_replace('#^https?://#', '', $domain) ?? $domain;
        $domain = explode('/', $domain)[0];

        $this->merge(['domain' => $domain]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'domain' => [
                'required',
                'string',
                'max:253',
                // A dotted hostname: labels of letters/digits/hyphens, a real TLD.
                'regex:/^(?!-)[a-z0-9-]{1,63}(?<!-)(\.(?!-)[a-z0-9-]{1,63}(?<!-))+$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    foreach ((array) config('tenancy.central_domains') as $central) {
                        if ($value === $central || str_ends_with($value, '.'.$central)) {
                            $fail('You cannot connect a domain on the platform’s own address.');

                            return;
                        }
                    }

                    // Reject a domain already connected to (or the label of) another tenant.
                    $conflict = Domain::query()
                        ->where('domain', $value)
                        ->where('tenant_id', '!=', tenant()->getTenantKey())
                        ->exists();

                    if ($conflict) {
                        $fail('That domain is already connected to another workspace.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'domain.regex' => 'Enter a valid domain like donate.your-org.org.',
        ];
    }
}
