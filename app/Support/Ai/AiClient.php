<?php

namespace App\Support\Ai;

use App\Support\Ai\Providers\AiProvider;
use App\Support\PlatformSettings;
use Illuminate\Support\Facades\Crypt;
use Throwable;

/**
 * Provider-agnostic AI facade. The active provider (Anthropic / OpenAI / Gemini),
 * model, API key, and token budget come from super-admin Global Settings. Returns
 * null (never throws) when AI is disabled, unconfigured, or the call fails — so
 * callers degrade gracefully.
 */
class AiClient
{
    public function available(): bool
    {
        return PlatformSettings::bool('ai_enabled') && $this->apiKey() !== null;
    }

    public function provider(): AiProvider
    {
        return AiProviders::for((string) PlatformSettings::get('ai_provider', 'anthropic'));
    }

    public function model(): string
    {
        $model = (string) PlatformSettings::get('ai_model');

        return $model !== '' ? $model : $this->provider()->defaultModel();
    }

    /**
     * Send a grounded prompt to the active provider; returns text or null.
     */
    public function complete(string $system, string $prompt, ?int $maxTokens = null): ?string
    {
        $key = $this->apiKey();

        if (! PlatformSettings::bool('ai_enabled') || $key === null) {
            return null;
        }

        return $this->provider()->complete(
            $system,
            $prompt,
            $this->model(),
            $maxTokens ?? (PlatformSettings::int('ai_max_tokens') ?: 1200),
            $key,
        );
    }

    /**
     * The decrypted API key, or null when unset. Falls back to a plaintext value
     * for keys stored before encryption was in place.
     */
    private function apiKey(): ?string
    {
        $stored = PlatformSettings::get('ai_api_key');

        if (! is_string($stored) || $stored === '') {
            return null;
        }

        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return $stored;
        }
    }
}
