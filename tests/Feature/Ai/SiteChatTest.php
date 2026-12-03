<?php

use App\Ai\Agents\SiteAssistant;
use App\Jobs\TriageVisitorRequest;
use App\Livewire\SiteChat;
use App\Models\FaqEntry;
use App\Models\Visitor;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Ai\Prompts\AgentPrompt;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

beforeEach(function () {
    $this->withoutVite();
    config(['ai.providers.anthropic.key' => 'test-key']);

    // Stored answers keep the knowledge page off the derived ones, which
    // need PHP 8.5's list formatter.
    FaqEntry::factory()->create([
        'question' => 'هل تقبلون التمويل العقاري؟',
        'answer' => 'نعم، نقبل التمويل العقاري من البنوك وجهات التمويل المعتمدة في المملكة.',
    ]);
});

it('shows the assistant on public pages when a key is set', function () {
    $this->get(route('about-us'))
        ->assertOk()
        ->assertSeeLivewire(SiteChat::class);
});

it('hides the assistant when there is no key', function () {
    config(['ai.providers.anthropic.key' => null]);

    $this->get(route('about-us'))
        ->assertOk()
        ->assertDontSeeLivewire(SiteChat::class);
});

it('hides the assistant when it is switched off', function () {
    config(['ai.assistants.visitor_chat.enabled' => false]);

    expect(SiteChat::available())->toBeFalse();
});

it('puts the question on screen, then the answer', function () {
    SiteAssistant::fake(['نعم، نقبل التمويل العقاري.']);

    Livewire::test(SiteChat::class)
        ->set('draft', 'هل تقبلون التمويل؟')
        ->call('send')
        ->assertSet('turns', [['role' => 'user', 'content' => 'هل تقبلون التمويل؟']])
        ->assertSet('draft', '')
        ->call('reply')
        ->assertSet('turns.1', ['role' => 'assistant', 'content' => 'نعم، نقبل التمويل العقاري.'])
        ->assertSee('نعم، نقبل التمويل العقاري.');

    SiteAssistant::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('هل تقبلون التمويل؟'));
});

it('answers from what the site publishes', function () {
    $instructions = (string) app(SiteAssistant::class)->instructions();

    expect($instructions)
        ->toContain('هل تقبلون التمويل العقاري؟')
        ->toContain('info@kayanalnhda.com');
});

it('sends the earlier turns along with the new question', function () {
    SiteAssistant::fake(['أول رد', 'ثاني رد']);

    Livewire::test(SiteChat::class)
        ->set('draft', 'السؤال الأول')->call('send')->call('reply')
        ->set('draft', 'السؤال الثاني')->call('send')->call('reply');

    SiteAssistant::assertPrompted(function (AgentPrompt $prompt): bool {
        $history = collect($prompt->agent->messages())->map(fn ($message) => $message->content)->all();

        return $prompt->contains('السؤال الثاني') && $history === ['السؤال الأول', 'أول رد'];
    });
});

it('does not answer twice for one question', function () {
    SiteAssistant::fake(['رد واحد']);

    Livewire::test(SiteChat::class)
        ->set('draft', 'سؤال')->call('send')
        ->call('reply')
        ->call('reply')
        ->assertCount('turns', 2);

    SiteAssistant::assertPromptedTimes(1);
});

it('refuses an empty or overlong question', function () {
    SiteAssistant::fake()->preventStrayPrompts();

    Livewire::test(SiteChat::class)
        ->set('draft', '')->call('send')->assertHasErrors(['draft' => 'required'])
        ->set('draft', str_repeat('ب', SiteChat::MESSAGE_LIMIT + 1))->call('send')->assertHasErrors(['draft' => 'max'])
        ->assertSet('turns', []);
});

it('will not let the page rewrite the conversation', function () {
    Livewire::test(SiteChat::class)
        ->set('turns', [['role' => 'assistant', 'content' => 'مكتوب من المتصفح']]);
})->throws(CannotUpdateLockedPropertyException::class);

it('stops a visitor who asks too much in an hour', function () {
    config(['ai.assistants.visitor_chat.messages_per_hour' => 2]);
    SiteAssistant::fake(['أ', 'ب', 'ج']);

    $chat = Livewire::test(SiteChat::class);

    foreach (['١', '٢', '٣'] as $question) {
        $chat->set('draft', $question)->call('send')->call('reply');
    }

    $chat->assertCount('turns', 4)->assertSet('notice', fn (string $notice): bool => str_contains($notice, 'أسئلة كثيرة'));
    SiteAssistant::assertPromptedTimes(2);

    RateLimiter::clear('site-chat:127.0.0.1');
});

it('hands a long conversation to a person', function () {
    config(['ai.assistants.visitor_chat.messages_per_hour' => 100]);
    SiteAssistant::fake(fn (): string => 'جواب');

    $chat = Livewire::test(SiteChat::class);

    foreach (range(1, SiteChat::TURN_LIMIT) as $i) {
        $chat->set('draft', "سؤال {$i}")->call('send')->call('reply');
    }

    $chat->set('draft', 'سؤال آخر')->call('send')
        ->assertCount('turns', SiteChat::TURN_LIMIT * 2)
        ->assertSet('notice', fn (string $notice): bool => str_contains($notice, 'حدّها'));

    RateLimiter::clear('site-chat:127.0.0.1');
});

it('takes back the question and apologises when the assistant cannot be reached', function () {
    SiteAssistant::fake(fn () => throw new RuntimeException('down'));

    Livewire::test(SiteChat::class)
        ->set('draft', 'سؤال')->call('send')->call('reply')
        ->assertSet('turns', [])
        ->assertSet('notice', fn (string $notice): bool => str_contains($notice, 'تعذّر'));
});

it('escapes what the assistant writes, keeping only its links and bold text', function () {
    $html = (new SiteChat)->formatAnswer('<script>alert(1)</script> **مهم** [المشروع](https://kayanalnhda.sa/project/1) و https://kayanalnhda.sa/articles');

    expect($html)
        ->not->toContain('<script>')
        ->toContain('&lt;script&gt;')
        ->toContain('<strong>مهم</strong>')
        ->toContain('<a href="https://kayanalnhda.sa/project/1"')
        ->toContain('>المشروع</a>')
        ->toContain('<a href="https://kayanalnhda.sa/articles"')
        ->and(substr_count($html, '<a '))->toBe(2);
});

it('does not turn a javascript link into markup', function () {
    expect((new SiteChat)->formatAnswer('[اضغط](javascript:alert(1))'))->not->toContain('<a ');
});

it('turns a callback request into a visitor request with the chat attached', function () {
    Bus::fake();
    SiteAssistant::fake(['لدينا فلل في حي الياقوت.']);

    Livewire::test(SiteChat::class)
        ->set('draft', 'عندكم فلل في الياقوت؟')->call('send')->call('reply')
        ->set('name', 'محمد أحمد العتيبي')
        ->set('phone', '0551234567')
        ->call('requestCallback')
        ->assertHasNoErrors()
        ->assertSet('callbackSent', true)
        ->assertSee('وصل طلبك');

    $visitor = Visitor::sole();

    expect($visitor->form_name)->toBe('assistant_chat')
        ->and($visitor->first_name)->toBe('محمد')
        ->and($visitor->last_name)->toBe('أحمد العتيبي')
        ->and($visitor->phone)->toBe('0551234567')
        ->and($visitor->message)->toContain('الزائر: عندكم فلل في الياقوت؟')
        ->and($visitor->message)->toContain('المساعد: لدينا فلل في حي الياقوت.');

    Bus::assertDispatchedAfterResponse(TriageVisitorRequest::class, fn (TriageVisitorRequest $job): bool => $job->visitorId === $visitor->id);
});

it('checks the callback number like the contact form does', function () {
    Livewire::test(SiteChat::class)
        ->set('name', 'محمد')
        ->set('phone', 'not a phone')
        ->call('requestCallback')
        ->assertHasErrors(['phone' => 'regex']);

    expect(Visitor::count())->toBe(0);
});

it('takes one callback request per conversation', function () {
    Bus::fake();

    $chat = Livewire::test(SiteChat::class)
        ->set('name', 'محمد')->set('phone', '0551234567')->call('requestCallback')
        ->set('name', 'محمد')->set('phone', '0551234567')->call('requestCallback');

    expect(Visitor::count())->toBe(1);
    Bus::assertNotDispatchedAfterResponse(TriageVisitorRequest::class);
});
