<?php

namespace App\Ai\Concerns;

use App\Services\AiAssistants;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Exceptions\FailoverableException;
use Laravel\Ai\Responses\AgentResponse;

/**
 * Sends an agent to the provider and model chosen in the panel's AI
 * settings (or in .env when the panel leaves them empty).
 */
trait UsesSiteModel
{
    public function provider(): string
    {
        return app(AiAssistants::class)->provider();
    }

    public function model(): string
    {
        return app(AiAssistants::class)->model();
    }

    /**
     * Prompts the chosen model, and when the provider is busy, out of quota
     * or too slow, asks the provider's lighter fallback model once instead
     * of leaving the visitor or the admin with nothing.
     */
    public function promptWithFallback(string $prompt): AgentResponse
    {
        try {
            return $this->prompt($prompt);
        } catch (FailoverableException $exception) {
            $fallback = app(AiAssistants::class)->fallbackModel();

            if ($fallback === null || $fallback === $this->model()) {
                throw $exception;
            }

            report($exception);

            return $this->prompt($prompt, model: $fallback);
        }
    }

    /**
     * How much the model should think before answering, in each provider's
     * own words. Options one provider does not know are never sent to another.
     *
     * @param  'low'|'medium'  $effort
     * @return array<string, mixed>
     */
    protected function effortOptions(Lab|string $provider, string $effort): array
    {
        $provider = $provider instanceof Lab ? $provider->value : $provider;

        return match ($provider) {
            'anthropic' => [
                'output_config' => ['effort' => $effort],
                'fallbacks' => 'default',
            ],
            'gemini' => ['thinking_level' => $effort],
            default => [],
        };
    }
}
