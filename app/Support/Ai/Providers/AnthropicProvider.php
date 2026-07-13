<?php

namespace App\Support\Ai\Providers;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Anthropic Claude via the Messages API.
 */
class AnthropicProvider implements AiProvider
{
    private const ENDPOINT = 'https://api.anthropic.com/v1/messages';

    private const VERSION = '2023-06-01';

    public function key(): string
    {
        return 'anthropic';
    }

    public function label(): string
    {
        return 'Anthropic (Claude)';
    }

    public function suggestedModels(): array
    {
        return ['claude-haiku-4-5-20251001', 'claude-sonnet-5', 'claude-opus-4-8'];
    }

    public function defaultModel(): string
    {
        return 'claude-haiku-4-5-20251001';
    }

    public function complete(string $system, string $prompt, string $model, int $maxTokens, string $apiKey): ?string
    {
        try {
            $response = Http::withHeaders([
                'x-api-key' => $apiKey,
                'anthropic-version' => self::VERSION,
                'content-type' => 'application/json',
            ])->timeout(60)->post(self::ENDPOINT, [
                'model' => $model,
                'max_tokens' => $maxTokens,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ]);

            if (! $response->successful()) {
                report(new \RuntimeException('Anthropic request failed: '.$response->status()));

                return null;
            }

            $text = $response->json('content.0.text');

            return is_string($text) && $text !== '' ? $text : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
