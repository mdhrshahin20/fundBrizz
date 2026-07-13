<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Ai\AiProviders;
use App\Support\Audit;
use App\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Super-admin configuration for the AI Assistant (Anthropic). The operator sets
 * the API key + model here; the key is stored encrypted and never echoed back.
 */
class AiSettingsController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('admin/ai-settings', [
            'settings' => [
                'ai_enabled' => PlatformSettings::get('ai_enabled', '0'),
                'ai_provider' => PlatformSettings::get('ai_provider', 'anthropic'),
                'ai_model' => PlatformSettings::get('ai_model'),
                'ai_max_tokens' => PlatformSettings::get('ai_max_tokens'),
            ],
            'hasKey' => filled(PlatformSettings::get('ai_api_key')),
            'providers' => AiProviders::catalog(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ai_enabled' => ['required', Rule::in(['0', '1'])],
            'ai_provider' => ['required', Rule::in(AiProviders::keys())],
            'ai_model' => ['required', 'string', 'max:80'],
            'ai_max_tokens' => ['required', 'integer', 'min:256', 'max:8000'],
            'ai_api_key' => ['nullable', 'string', 'max:250'],
            'clear_key' => ['nullable', 'boolean'],
        ]);

        $values = [
            'ai_enabled' => $data['ai_enabled'],
            'ai_provider' => $data['ai_provider'],
            'ai_model' => $data['ai_model'],
            'ai_max_tokens' => (string) $data['ai_max_tokens'],
        ];

        if ($request->boolean('clear_key')) {
            $values['ai_api_key'] = null;
        } elseif (filled($data['ai_api_key'] ?? null)) {
            $values['ai_api_key'] = Crypt::encryptString((string) $data['ai_api_key']);
        }

        PlatformSettings::put($values);

        Audit::record('settings.ai.updated', 'settings', null, [
            'ai_enabled' => $data['ai_enabled'],
            'ai_provider' => $data['ai_provider'],
            'ai_model' => $data['ai_model'],
        ]);

        return redirect()->route('admin.settings.ai')->with('status', 'AI settings saved.');
    }
}
