<?php

namespace App\Support\Ai\Providers;

use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Google Gemini via the Generative Language API.
 */
class GeminiProvider implements AiProvider
{
    private const BASE = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function key(): string
    {
        return 'gemini';
    }

    public function label(): string
    {
        return 'Google (Gemini)';
    }

    public function suggestedModels(): array
    {
        return ['gemini-2.0-flash', 'gemini-2.5-flash', 'gemini-2.5-pro'];
    }

    public function defaultModel(): string
    {
        return 'gemini-2.0-flash';
    }

    public function complete(string $system, string $prompt, string $model, int $maxTokens, string $apiKey): ?string
    {
        try {
            $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
                ->timeout(60)
                ->post(self::BASE.$model.':generateContent', [
                    'systemInstruction' => ['parts' => [['text' => $system]]],
                    'contents' => [['role' => 'user', 'parts' => [['text' => $prompt]]]],
                    'generationConfig' => ['maxOutputTokens' => $maxTokens],
                ]);

            if (! $response->successful()) {
                report(new \RuntimeException('Gemini request failed: '.$response->status()));

                return null;
            }

            $text = $response->json('candidates.0.content.parts.0.text');

            return is_string($text) && $text !== '' ? $text : null;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
