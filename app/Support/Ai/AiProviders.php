<?php

namespace App\Support\Ai;

use App\Support\Ai\Providers\AiProvider;
use App\Support\Ai\Providers\AnthropicProvider;
use App\Support\Ai\Providers\GeminiProvider;
use App\Support\Ai\Providers\OpenAiProvider;

/**
 * Registry of the available LLM providers. Add a provider by implementing
 * {@see AiProvider} and listing it here.
 */
class AiProviders
{
    /**
     * @return list<AiProvider>
     */
    public static function all(): array
    {
        return [
            new AnthropicProvider,
            new OpenAiProvider,
            new GeminiProvider,
        ];
    }

    public static function for(string $key): AiProvider
    {
        foreach (self::all() as $provider) {
            if ($provider->key() === $key) {
                return $provider;
            }
        }

        return new AnthropicProvider;
    }

    /**
     * Metadata for the settings UI (label + suggested models per provider).
     *
     * @return list<array{key: string, label: string, models: list<string>, default: string}>
     */
    public static function catalog(): array
    {
        return array_map(fn (AiProvider $p): array => [
            'key' => $p->key(),
            'label' => $p->label(),
            'models' => $p->suggestedModels(),
            'default' => $p->defaultModel(),
        ], self::all());
    }

    /**
     * @return list<string>
     */
    public static function keys(): array
    {
        return array_map(fn (AiProvider $p): string => $p->key(), self::all());
    }
}
