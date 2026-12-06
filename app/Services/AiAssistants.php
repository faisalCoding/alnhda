<?php

namespace App\Services;

use App\Models\AppSettings;

/**
 * Which AI provider and model the site's assistants use, and which of them
 * are switched on.
 *
 * The panel's settings win; anything left empty there falls back to the
 * server's .env, read through config/ai.php. API keys are never read from the
 * database: a provider is usable only when its key is in the .env.
 */
class AiAssistants
{
    /**
     * The providers the panel offers, with the models it suggests for each.
     * Any other model name the provider accepts can still be typed in.
     *
     * @var array<string, array{label: string, models: list<string>}>
     */
    public const PROVIDERS = [
        'gemini' => [
            'label' => 'Google Gemini',
            'models' => ['gemini-3.5-flash-lite', 'gemini-3.1-flash-lite', 'gemini-3.8-flash', 'gemini-3.5-flash', 'gemini-4-hydrogen'],
        ],
        'anthropic' => [
            'label' => 'Claude (Anthropic)',
            'models' => ['claude-opus-5-5', 'claude-sonnet-5-5', 'claude-haiku-5-5'],
        ],
    ];

    /**
     * The assistants the panel can switch on and off, keyed as in config/ai.php.
     *
     * @var array<string, string>
     */
    public const ASSISTANTS = [
        'visitor_chat' => 'ai_visitor_chat_enabled',
        'drafts' => 'ai_drafts_enabled',
        'triage' => 'ai_triage_enabled',
    ];

    public function __construct(private ?AppSettings $settings = null) {}

    public function provider(): string
    {
        $saved = $this->settings()->ai_provider;

        if (is_string($saved) && array_key_exists($saved, self::PROVIDERS)) {
            return $saved;
        }

        return $this->envProvider();
    }

    public function model(): string
    {
        $saved = trim((string) $this->settings()->ai_model);

        return $saved !== '' ? $saved : $this->envModel($this->provider());
    }

    /**
     * A lighter model of the same provider, tried once when the chosen one
     * is overloaded or does not answer in time. Null when there is none, or
     * when it is the chosen model itself.
     */
    public function fallbackModel(): ?string
    {
        $fallback = config('ai.providers.'.$this->provider().'.models.text.fallback');

        return filled($fallback) && $fallback !== $this->model() ? (string) $fallback : null;
    }

    /**
     * The provider .env names, or Gemini if it names one the panel does not offer.
     */
    public function envProvider(): string
    {
        $configured = (string) config('ai.default');

        return array_key_exists($configured, self::PROVIDERS) ? $configured : 'gemini';
    }

    public function envModel(string $provider): string
    {
        return (string) (config("ai.providers.{$provider}.models.text.default") ?: self::PROVIDERS[$provider]['models'][0]);
    }

    /**
     * The company behind the provider, as the privacy policy names it.
     */
    public function vendorName(): string
    {
        return match ($this->provider()) {
            'anthropic' => 'Anthropic',
            default => 'Google',
        };
    }

    public function hasKey(?string $provider = null): bool
    {
        return filled(config('ai.providers.'.($provider ?? $this->provider()).'.key'));
    }

    /**
     * Whether an assistant should run: switched on (in the panel, or in .env
     * when the panel leaves it unset) and its provider has a key.
     */
    public function enabled(string $assistant): bool
    {
        return $this->switchedOn($assistant) && $this->hasKey();
    }

    public function switchedOn(string $assistant): bool
    {
        $saved = $this->settings()->{self::ASSISTANTS[$assistant]};

        return $saved ?? $this->envSwitchedOn($assistant);
    }

    public function envSwitchedOn(string $assistant): bool
    {
        return (bool) config("ai.assistants.{$assistant}.enabled");
    }

    private function settings(): AppSettings
    {
        return $this->settings ??= AppSettings::current();
    }
}
