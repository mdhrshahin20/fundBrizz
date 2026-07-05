<?php

namespace App\Http\Requests\Admin;

use App\Support\PlatformRoles;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Invite a new central operator onto the platform panel. The chosen role is any
 * dynamic platform role; the two locked roles (owner/super_admin) grant full
 * access via the `is_super_admin` flag (see {@see PlatformRoles} enforcement).
 */
class StoreStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->canAccessPlatformGroup('Settings') === true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', 'string', Rule::exists('platform_roles', 'name')],
        ];
    }
}
