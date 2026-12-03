<?php

use App\Ai\Agents\RequestTriage;
use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Jobs\TriageVisitorRequest;
use App\Livewire\ContactWizard;
use App\Models\Admin;
use App\Models\Visitor;
use Illuminate\Support\Facades\Bus;
use Laravel\Ai\Prompts\AgentPrompt;
use Livewire\Livewire;

beforeEach(function () {
    config(['ai.providers.anthropic.key' => 'test-key']);
});

it('labels a request with its category, urgency and a summary', function () {
    RequestTriage::fake([['category' => 'buyer', 'priority' => 'high', 'summary' => 'يريد فيلا في الياقوت بميزانية مليوني ريال.']]);

    $visitor = Visitor::factory()->create(['message' => 'أبحث عن فيلا في الياقوت، ميزانيتي مليونان، والتمويل جاهز.']);

    (new TriageVisitorRequest($visitor->id))->handle();

    $visitor->refresh();

    expect($visitor->ai_category)->toBe(RequestCategory::Buyer)
        ->and($visitor->ai_priority)->toBe(RequestPriority::High)
        ->and($visitor->ai_summary)->toBe('يريد فيلا في الياقوت بميزانية مليوني ريال.')
        ->and($visitor->triaged_at)->not->toBeNull();
});

it('sends what was asked but not who asked it', function () {
    RequestTriage::fake([['category' => 'inquiry', 'priority' => 'normal', 'summary' => 'استفسار.']]);

    $visitor = Visitor::factory()->create([
        'first_name' => 'سالم',
        'last_name' => 'الحربي',
        'phone' => '0559876543',
        'email' => 'salem@example.com',
        'message' => 'متى يكتمل المشروع؟',
    ]);

    (new TriageVisitorRequest($visitor->id))->handle();

    RequestTriage::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('متى يكتمل المشروع؟')
        && ! $prompt->contains('سالم')
        && ! $prompt->contains('الحربي')
        && ! $prompt->contains('0559876543')
        && ! $prompt->contains('salem@example.com'));
});

it('leaves a request with nothing written alone', function () {
    RequestTriage::fake()->preventStrayPrompts();

    $visitor = Visitor::factory()->create(['message' => null]);

    (new TriageVisitorRequest($visitor->id))->handle();

    expect($visitor->refresh()->triaged_at)->toBeNull();
});

it('does not read a request twice', function () {
    RequestTriage::fake()->preventStrayPrompts();

    $visitor = Visitor::factory()->create(['message' => 'سؤال']);
    $visitor->forceFill(['triaged_at' => now()])->save();

    (new TriageVisitorRequest($visitor->id))->handle();

    RequestTriage::assertNeverPrompted();
});

it('stays off without a key or when switched off', function (array $config) {
    config($config);
    RequestTriage::fake()->preventStrayPrompts();

    $visitor = Visitor::factory()->create(['message' => 'سؤال']);

    (new TriageVisitorRequest($visitor->id))->handle();

    expect($visitor->refresh()->triaged_at)->toBeNull();
})->with([
    'no key' => [['ai.providers.anthropic.key' => null]],
    'switched off' => [['ai.assistants.triage.enabled' => false]],
]);

it('keeps the request when the assistant fails or answers out of shape', function (?array $response) {
    RequestTriage::fake([$response ?? fn () => throw new RuntimeException('down')]);

    $visitor = Visitor::factory()->create(['message' => 'سؤال']);

    (new TriageVisitorRequest($visitor->id))->handle();

    expect($visitor->refresh()->triaged_at)->toBeNull()
        ->and(Visitor::count())->toBe(1);
})->with([
    'failure' => [null],
    'unknown category' => [['category' => 'vip', 'priority' => 'high', 'summary' => 'x']],
]);

it('reads a contact form message after the visitor has their answer', function () {
    Bus::fake();

    Livewire::test(ContactWizard::class)
        ->set('role', 'client')
        ->set('unitType', 'villa')
        ->set('first_name', 'سالم')
        ->set('last_name', 'الحربي')
        ->set('phone', '0559876543')
        ->set('message', 'أبحث عن فيلا قريبة من البحر')
        ->call('save')
        ->assertHasNoErrors();

    $visitor = Visitor::sole();

    expect($visitor->message)->toBe('أبحث عن فيلا قريبة من البحر');
    Bus::assertDispatchedAfterResponse(TriageVisitorRequest::class, fn (TriageVisitorRequest $job): bool => $job->visitorId === $visitor->id);
});

it('saves a contact form without a message as before', function () {
    Bus::fake();

    Livewire::test(ContactWizard::class)
        ->set('role', 'marketer')
        ->set('first_name', 'سالم')
        ->set('last_name', 'الحربي')
        ->set('phone', '0559876543')
        ->call('save')
        ->assertHasNoErrors();

    expect(Visitor::sole()->message)->toBeNull();
    Bus::assertNotDispatchedAfterResponse(TriageVisitorRequest::class);
});

it('refuses an overlong contact form message', function () {
    Livewire::test(ContactWizard::class)
        ->set('role', 'marketer')
        ->set('first_name', 'سالم')
        ->set('last_name', 'الحربي')
        ->set('phone', '0559876543')
        ->set('message', str_repeat('ر', 1001))
        ->call('save')
        ->assertHasErrors(['message' => 'max']);
});

it('shows the label and summary on the visitors screen', function () {
    $visitor = Visitor::factory()->create(['message' => 'أبحث عن شقة']);
    $visitor->forceFill([
        'ai_category' => RequestCategory::Buyer,
        'ai_priority' => RequestPriority::Normal,
        'ai_summary' => 'يبحث عن شقة.',
        'triaged_at' => now(),
    ])->save();

    $this->actingAs(Admin::factory()->create(), 'admin')
        ->getJson(panelUrl('/api/visitors'))
        ->assertSuccessful()
        ->assertJsonPath('data.0.message', 'أبحث عن شقة')
        ->assertJsonPath('data.0.ai_category', 'buyer')
        ->assertJsonPath('data.0.ai_category_label', 'مشترٍ محتمل')
        ->assertJsonPath('data.0.ai_priority_label', 'عادي')
        ->assertJsonPath('data.0.ai_summary', 'يبحث عن شقة.');
});
