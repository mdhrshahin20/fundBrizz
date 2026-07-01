<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterWorkspaceRequest extends FormRequest
{
    /**
     * Subdomains that must never be handed to a tenant because they collide with
     * platform infrastructure or are reserved for future central features.
     *
     * @var array<int, string>
     */
    public const RESERVED_SUBDOMAINS = [
        'www', 'app', 'api', 'admin', 'auth', 'mail', 'email', 'ftp', 'smtp',
        'imap', 'pop', 'ns1', 'ns2', 'dns', 'blog', 'dev', 'staging', 'test',
        'demo', 'support', 'help', 'docs', 'status', 'cdn', 'assets', 'static',
        'dashboard', 'billing', 'account', 'accounts', 'login', 'register',
        'signup', 'signin', 'localhost', 'root', 'system', 'internal',
    ];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'subdomain' => [
                'required', 'string', 'min:3', 'max:30',
                // Must start with a letter, contain only lowercase letters, digits
                // and hyphens, and not end with a hyphen.
                'regex:/^[a-z][a-z0-9]*(-[a-z0-9]+)*$/',
                Rule::notIn(self::RESERVED_SUBDOMAINS),
                Rule::unique('domains', 'domain'),
            ],
            'owner_name' => ['required', 'string', 'max:255'],
            'owner_email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'confirmed', Password::default()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subdomain.regex' => 'The subdomain may only contain lowercase letters, numbers and hyphens, and must start with a letter.',
            'subdomain.not_in' => 'That subdomain is reserved. Please choose another.',
            'subdomain.unique' => 'That subdomain is already taken.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('subdomain')) {
            $this->merge([
                'subdomain' => mb_strtolower(trim((string) $this->input('subdomain'))),
            ]);
        }
    }
}
