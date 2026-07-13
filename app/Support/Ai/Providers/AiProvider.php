<?php

namespace App\Support\Ai\Providers;

/**
 * A pluggable LLM provider. Each implementation self-describes (for the settings
 * UI) and performs a single grounded completion, returning the model's text or
 * null on failure (never throwing).
 */
interface AiProvider
{
    /** Stable key stored in settings (e.g. "anthropic"). */
    public function key(): string;

    /** Human label for the settings UI. */
    public function label(): string;

    /**
     * Suggested model ids for the settings datalist.
     *
     * @return list<string>
     */
    public function suggestedModels(): array;

    public function defaultModel(): string;

    /**
     * Run one completion. Returns the model's text, or null on any failure.
     */
    public function complete(string $system, string $prompt, string $model, int $maxTokens, string $apiKey): ?string;
}
