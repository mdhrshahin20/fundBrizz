<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Platform API keys (super-admin). The plaintext token is returned once via a
 * flash and never stored.
 */
class ApiKeyController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/api-keys', [
            'keys' => ApiKey::query()->latest()->get()->map(fn (ApiKey $k): array => [
                'id' => $k->id,
                'name' => $k->name,
                'prefix' => $k->prefix,
                'is_active' => $k->is_active,
                'last_used_at' => $k->last_used_at?->diffForHumans(),
                'created_at' => $k->created_at?->toDateString(),
            ])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
        ]);

        [$key, $token] = ApiKey::mint($data['name']);

        Audit::record('api_key.created', 'api-keys', $key->name);

        return back()->with('new_api_key', $token);
    }

    public function destroy(ApiKey $apiKey): RedirectResponse
    {
        $name = $apiKey->name;
        $apiKey->delete();

        Audit::record('api_key.revoked', 'api-keys', $name);

        return back()->with('status', 'API key revoked.');
    }
}
