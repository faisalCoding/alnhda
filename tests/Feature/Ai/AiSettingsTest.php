<?php

use App\Ai\Agents\ConnectionCheck;
use App\Ai\Agents\ContentDrafter;
use App\Ai\Agents\SiteAssistant;
use App\Enums\DraftKind;
use App\Http\Controllers\Admin\Api\AiDraftController;
use App\Jobs\TriageVisitorRequest;
use App\Livewire\SiteChat;
use App\Models\Admin;
use App\Models\AppSettings;
use App\Models\FaqEntry;
use App\Services\AiAssistants;
use Laravel\Ai\Enums\Lab;
use Laravel\Ai\Exceptions\ProviderOverloadedException;
use Laravel\Ai\Prompts\AgentPrompt;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = Admin::factory()->create();

    config([
        'ai.default' => 'gemini',
        'ai.providers.gemini.key' => 'gemini-test-key',
        'ai.providers.gemini.models.text.default' => 'gemini-3.5-flash-lite',
        'ai.providers.anthropic.key' => null,
        'ai.assistants.visitor_chat.enabled' => true,
        'ai.assistants.drafts.enabled' => true,
        'ai.assistants.triage.enabled' => true,
    ]);
});

it('uses Gemini by default', function () {
    $assistants = new AiAssistants;

    expect(config('ai.default'))->toBe('gemini')
        ->and($assistants->provider())->toBe('gemini')
        ->and($assistants->model())->toBe('gemini-3.5-flash-lite')
        ->and($assistants->enabled('visitor_chat'))->toBeTrue();
});

it('ships Gemini as the default provider in the config file', function () {
    $config = require config_path('ai.php');

    expect($config['providers'])->toHaveKeys(['gemini', 'anthropic'])
        ->and($config['providers']['gemini']['driver'])->toBe('gemini');
});

it('sends the agents to the provider and model saved in the panel', function () {
    FaqEntry::factory()->create(['question' => 'سؤال؟', 'answer' => 'جواب واضح ومكتمل يكفي وحده.']);
    config(['ai.providers.anthropic.key' => 'anthropic-test-key']);
    AppSettings::current()->update(['ai_provider' => 'anthropic', 'ai_model' => 'claude-haiku-5-5']);

    SiteAssistant::fake(['أهلًا']);

    SiteAssistant::make()->prompt('مرحبا');

    SiteAssistant::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->model === 'claude-haiku-5-5'
        && $prompt->provider()->name() === 'anthropic');
});

it('falls back to the provider default model when the panel leaves the model empty', function () {
    config(['ai.providers.anthropic.key' => 'anthropic-test-key', 'ai.providers.anthropic.models.text.default' => 'claude-opus-5-5']);
    AppSettings::current()->update(['ai_provider' => 'anthropic', 'ai_model' => null]);

    expect((new AiAssistants)->model())->toBe('claude-opus-5-5');
});

it('switches every assistant off when the chosen provider has no key', function () {
    AppSettings::current()->update(['ai_provider' => 'anthropic']);

    expect(SiteChat::available())->toBeFalse()
        ->and(AiDraftController::available())->toBeFalse()
        ->and(TriageVisitorRequest::enabled())->toBeFalse();
});

it('lets the panel switch one assistant off or on over the server setting', function () {
    AppSettings::current()->update(['ai_visitor_chat_enabled' => false]);
    config(['ai.assistants.drafts.enabled' => false]);
    AppSettings::current()->update(['ai_drafts_enabled' => true]);

    expect(SiteChat::available())->toBeFalse()
        ->and(AiDraftController::available())->toBeTrue()
        ->and(TriageVisitorRequest::enabled())->toBeTrue();
});

it('asks each provider for effort in its own words', function (Lab $provider, array $expected) {
    $assistant = SiteAssistant::make();
    $drafter = ContentDrafter::make(kind: DraftKind::Article);

    expect($assistant->providerOptions($provider))->toBe($expected[0])
        ->and($drafter->providerOptions($provider))->toBe($expected[1]);
})->with([
    'gemini' => [Lab::Gemini, [['thinking_level' => 'low'], ['thinking_level' => 'medium']]],
    'anthropic' => [Lab::Anthropic, [
        ['output_config' => ['effort' => 'low'], 'fallbacks' => 'default'],
        ['output_config' => ['effort' => 'medium'], 'fallbacks' => 'default'],
    ]],
]);

it('keeps the settings away from guests', function () {
    $this->getJson(panelUrl('/api/ai/settings'))->assertUnauthorized();
    $this->putJson(panelUrl('/api/ai/settings'), ['provider' => 'anthropic'])->assertUnauthorized();
    $this->postJson(panelUrl('/api/ai/settings/test'))->assertUnauthorized();
});

it('shows the settings page in the panel', function () {
    $this->actingAs($this->admin, 'admin')
        ->get(panelUrl('/ai-settings'))
        ->assertOk()
        ->assertSee('aiSettingsPage', false);
});

it('reports the current settings without revealing any key', function () {
    $response = $this->actingAs($this->admin, 'admin')
        ->getJson(panelUrl('/api/ai/settings'))
        ->assertOk()
        ->assertJsonPath('data.provider', null)
        ->assertJsonPath('data.effective.provider', 'gemini')
        ->assertJsonPath('data.effective.model', 'gemini-3.5-flash-lite')
        ->assertJsonPath('data.effective.has_key', true)
        ->assertJsonPath('data.providers.0.name', 'gemini')
        ->assertJsonPath('data.providers.0.has_key', true)
        ->assertJsonPath('data.providers.1.name', 'anthropic')
        ->assertJsonPath('data.providers.1.has_key', false);

    expect($response->getContent())->not->toContain('gemini-test-key');
});

it('saves the provider, model and switches', function () {
    config(['ai.providers.anthropic.key' => 'anthropic-test-key']);

    $this->actingAs($this->admin, 'admin')
        ->putJson(panelUrl('/api/ai/settings'), [
            'provider' => 'anthropic',
            'model' => ' claude-sonnet-5-5 ',
            'visitor_chat_enabled' => false,
            'drafts_enabled' => null,
            'triage_enabled' => true,
        ])
        ->assertOk()
        ->assertJsonPath('data.effective.provider', 'anthropic')
        ->assertJsonPath('data.effective.model', 'claude-sonnet-5-5')
        ->assertJsonPath('data.effective.visitor_chat', false)
        ->assertJsonPath('data.effective.drafts', true);

    $settings = AppSettings::current();

    expect($settings->ai_provider)->toBe('anthropic')
        ->and($settings->ai_model)->toBe('claude-sonnet-5-5')
        ->and($settings->ai_visitor_chat_enabled)->toBeFalse()
        ->and($settings->ai_drafts_enabled)->toBeNull()
        ->and($settings->ai_triage_enabled)->toBeTrue();
});

it('goes back to the server settings when the fields are emptied', function () {
    AppSettings::current()->update(['ai_provider' => 'anthropic', 'ai_model' => 'claude-haiku-5-5']);

    $this->actingAs($this->admin, 'admin')
        ->putJson(panelUrl('/api/ai/settings'), ['provider' => null, 'model' => ''])
        ->assertOk()
        ->assertJsonPath('data.effective.provider', 'gemini')
        ->assertJsonPath('data.effective.model', 'gemini-3.5-flash-lite');
});

it('refuses settings it cannot use', function (array $payload, string $field) {
    $this->actingAs($this->admin, 'admin')
        ->putJson(panelUrl('/api/ai/settings'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'unknown provider' => [['provider' => 'openai'], 'provider'],
    'model with spaces' => [['model' => 'gemini flash'], 'model'],
    'model too long' => [['model' => str_repeat('a', 101)], 'model'],
    'switch not a boolean' => [['triage_enabled' => 'maybe'], 'triage_enabled'],
]);

it('ignores a key sent to the settings', function () {
    $this->actingAs($this->admin, 'admin')
        ->putJson(panelUrl('/api/ai/settings'), ['provider' => 'gemini', 'key' => 'sneaky'])
        ->assertOk();

    expect(config('ai.providers.gemini.key'))->toBe('gemini-test-key')
        ->and(AppSettings::current()->getAttributes())->not->toContain('sneaky');
});

it('tests the connection with the saved settings', function () {
    ConnectionCheck::fake(['تم']);

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/settings/test'))
        ->assertOk()
        ->assertJsonPath('data.provider', 'gemini')
        ->assertJsonPath('data.model', 'gemini-3.5-flash-lite')
        ->assertJsonPath('data.reply', 'تم');

    ConnectionCheck::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->model === 'gemini-3.5-flash-lite');
});

it('says when the connection test has no key to use', function () {
    ConnectionCheck::fake()->preventStrayPrompts();
    config(['ai.providers.gemini.key' => null]);

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/settings/test'))
        ->assertUnprocessable();

    ConnectionCheck::assertNeverPrompted();
});

it('says when the provider does not answer the connection test', function () {
    ConnectionCheck::fake([fn () => throw new RuntimeException('model not found')]);

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/settings/test'))
        ->assertStatus(502)
        ->assertJsonFragment(['message' => 'لم يصل رد من المزوّد. تأكد من المفتاح واسم الموديل. (model not found)']);
});

it('names the provider in use in the privacy policy', function (string $provider, string $vendor) {
    config(['ai.providers.anthropic.key' => 'anthropic-test-key']);
    AppSettings::current()->update(['ai_provider' => $provider]);

    $this->get(route('privacy-policy'))->assertOk()->assertSee("الذكاء الاصطناعي ({$vendor})", false);
})->with([
    'gemini' => ['gemini', 'Google'],
    'anthropic' => ['anthropic', 'Anthropic'],
]);

it('still answers visitors through the chat on Gemini', function () {
    FaqEntry::factory()->create(['question' => 'سؤال؟', 'answer' => 'جواب واضح ومكتمل يكفي وحده.']);
    SiteAssistant::fake(['أهلًا بك']);

    Livewire::test(SiteChat::class)
        ->set('draft', 'مرحبا')
        ->call('send')
        ->call('reply')
        ->assertSet('turns.1', ['role' => 'assistant', 'content' => 'أهلًا بك']);

    SiteAssistant::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->provider()->name() === 'gemini');
});

it('asks the lighter model once when the chosen one is overloaded', function () {
    FaqEntry::factory()->create(['question' => 'سؤال؟', 'answer' => 'جواب واضح ومكتمل يكفي وحده.']);
    config(['ai.providers.gemini.models.text.fallback' => 'gemini-3.1-flash-lite']);

    $calls = 0;

    SiteAssistant::fake(function () use (&$calls): string {
        if (++$calls === 1) {
            throw new ProviderOverloadedException('AI provider [gemini] is overloaded.');
        }

        return 'أهلًا بك';
    });

    Livewire::test(SiteChat::class)
        ->set('draft', 'مرحبا')
        ->call('send')
        ->call('reply')
        ->assertSet('turns.1', ['role' => 'assistant', 'content' => 'أهلًا بك'])
        ->assertSet('notice', '');

    SiteAssistant::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->model === 'gemini-3.5-flash-lite');
    SiteAssistant::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->model === 'gemini-3.1-flash-lite');
});

it('does not retry errors a lighter model would not fix', function () {
    config(['ai.providers.gemini.models.text.fallback' => 'gemini-3.1-flash-lite']);
    $calls = 0;

    SiteAssistant::fake([function () use (&$calls) {
        $calls++;

        throw new RuntimeException('bad request');
    }]);

    expect(fn () => SiteAssistant::make()->promptWithFallback('مرحبا'))->toThrow(RuntimeException::class)
        ->and($calls)->toBe(1);
});

it('has no fallback when it would be the chosen model itself', function () {
    config(['ai.providers.gemini.models.text.fallback' => 'gemini-3.5-flash-lite']);

    expect((new AiAssistants)->fallbackModel())->toBeNull();

    config(['ai.providers.gemini.models.text.fallback' => 'gemini-3.1-flash-lite']);

    expect((new AiAssistants)->fallbackModel())->toBe('gemini-3.1-flash-lite');
});
