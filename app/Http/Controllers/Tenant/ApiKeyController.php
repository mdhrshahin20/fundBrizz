<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApiKeyRequest;
use App\Models\TenantApiKey;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tenant-admin management of REST API keys. The plaintext token is revealed once
 * (via flash) at creation and never stored or shown again.
 */
class ApiKeyController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('tenant/api-keys', [
            'keys' => TenantApiKey::query()->latest()->get()->map(fn (TenantApiKey $k): array => [
                'id' => $k->id,
                'name' => $k->name,
                'prefix' => $k->prefix,
                'scopes' => $k->scopes,
                'is_active' => $k->is_active,
                'last_used_at' => $k->last_used_at?->diffForHumans(),
                'created_at' => $k->created_at?->toDateString(),
            ])->all(),
            'availableScopes' => TenantApiKey::SCOPES,
            'apiBaseUrl' => rtrim((string) tenant()->url('/'), '/').'/api/v1',
        ]);
    }

    public function store(StoreApiKeyRequest $request): RedirectResponse
    {
        $data = $request->validated();

        [, $token] = TenantApiKey::mint($data['name'], $data['scopes']);

        return back()->with('new_api_key', $token);
    }

    public function destroy(TenantApiKey $apiKey): RedirectResponse
    {
        $apiKey->delete();

        return back()->with('status', 'API key revoked.');
    }
}
