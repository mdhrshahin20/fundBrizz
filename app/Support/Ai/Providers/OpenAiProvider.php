<?php

namespace App\Support\Ai\Providers;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * OpenAI via the Chat Completions API.
 */
class OpenAiProvider implements AiProvider
{
    private const ENDPOINT = 'https://api.openai.com/v1/chat/completions';

    public function key(): string
    {
        return 'openai';
    }

    public function label(): string
    {
        return 'OpenAI (GPT)';
    }

    public function suggestedModels(): array
    {
        return ['gpt-4o-mini', 'gpt-4o', 'gpt-4.1-mini', 'gpt-4.1'];
    }

    public function defaultModel(): string
    {
        return 'gpt-4o-mini';
    }

    public function complete(string $system, string $prompt, string $model, int $maxTokens, string $apiKey): ?string
    {
        try {
            $response = Http::withToken($apiKey)
                ->timeout(60)
                ->post(self::ENDPOINT, [
                    'model' => $model,
                    'max_tokens' => $maxTokens,
                    'messages' => [
                        ['role' => 'system', 'content' => $system],
                        ['role' => 'user', 'content' => $prompt],
                    ],
                ]);

            if (! $response->successful()) {
                report(new \RuntimeException('OpenAI request failed: '.$response->status()));

                return null;
            }

            $text = $response->json('choices.0.message.content');

            return is_string($text) && $text !== '' ? $text : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
