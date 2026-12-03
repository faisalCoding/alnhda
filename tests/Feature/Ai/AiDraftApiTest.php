<?php

use App\Ai\Agents\ContentDrafter;
use App\Enums\DraftKind;
use App\Models\Admin;
use App\Models\FaqEntry;
use Illuminate\JsonSchema\JsonSchemaTypeFactory;
use Laravel\Ai\Prompts\AgentPrompt;

beforeEach(function () {
    $this->withoutVite();
    $this->admin = Admin::factory()->create();
    config(['ai.providers.anthropic.key' => 'test-key']);

    FaqEntry::factory()->create([
        'question' => 'أين تقع مشاريعكم؟',
        'answer' => 'تقع مشاريع كيان النهضة العقارية في أحياء شمال جدة مثل الياقوت والشراع واللؤلؤ.',
    ]);
});

it('keeps the writing assistant away from guests', function () {
    ContentDrafter::fake()->preventStrayPrompts();

    $this->postJson(panelUrl('/api/ai/drafts'), ['kind' => 'faq_answer', 'brief' => 'سؤال'])->assertUnauthorized();
});

it('drafts an article title and body', function () {
    ContentDrafter::fake([['title' => 'دليل شراء فيلا في جدة', 'content' => '<p>مقدمة</p><h2>الخطوة الأولى</h2>']]);

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/drafts'), ['kind' => 'article', 'brief' => 'خطوات شراء فيلا بالتمويل'])
        ->assertSuccessful()
        ->assertExactJson(['data' => ['title' => 'دليل شراء فيلا في جدة', 'content' => '<p>مقدمة</p><h2>الخطوة الأولى</h2>']]);

    ContentDrafter::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('خطوات شراء فيلا بالتمويل'));
});

it('builds on what the form already holds', function () {
    ContentDrafter::fake([['answer' => 'جواب محسّن']]);

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/drafts'), [
            'kind' => 'faq_answer',
            'brief' => 'هل يوجد ضمان؟',
            'context' => 'نعم يوجد',
        ])
        ->assertSuccessful()
        ->assertJsonPath('data.answer', 'جواب محسّن');

    ContentDrafter::assertPrompted(fn (AgentPrompt $prompt): bool => $prompt->contains('<current>') && $prompt->contains('نعم يوجد'));
});

it('never hands the search snippet more than the limits google shows', function () {
    ContentDrafter::fake([['title' => str_repeat('ع', 90), 'description' => str_repeat('و', 300)]]);

    $draft = $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/drafts'), ['kind' => 'seo', 'brief' => 'صفحة المشاريع'])
        ->assertSuccessful()
        ->json('data');

    expect(mb_strlen($draft['title']))->toBe(ContentDrafter::SEO_TITLE_LIMIT)
        ->and(mb_strlen($draft['description']))->toBe(ContentDrafter::SEO_DESCRIPTION_LIMIT);
});

it('asks each kind for its own shape', function (DraftKind $kind, array $fields) {
    $schema = app(ContentDrafter::class, ['kind' => $kind])->schema(new JsonSchemaTypeFactory);

    expect(array_keys($schema))->toBe($fields);
})->with([
    'article' => [DraftKind::Article, ['title', 'content']],
    'faq answer' => [DraftKind::FaqAnswer, ['answer']],
    'seo' => [DraftKind::Seo, ['title', 'description']],
]);

it('writes from what the site publishes', function () {
    expect((string) app(ContentDrafter::class, ['kind' => DraftKind::FaqAnswer])->instructions())
        ->toContain('أين تقع مشاريعكم؟');
});

it('validates the request', function (array $payload, string $field) {
    ContentDrafter::fake()->preventStrayPrompts();

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/drafts'), $payload)
        ->assertUnprocessable()
        ->assertJsonValidationErrors($field);
})->with([
    'unknown kind' => [['kind' => 'poem', 'brief' => 'موضوع'], 'kind'],
    'missing brief' => [['kind' => 'article'], 'brief'],
    'brief too short' => [['kind' => 'article', 'brief' => 'ab'], 'brief'],
    'brief too long' => [['kind' => 'article', 'brief' => str_repeat('a', 1001)], 'brief'],
]);

it('says so when the assistant is not set up', function () {
    config(['ai.providers.anthropic.key' => null]);
    ContentDrafter::fake()->preventStrayPrompts();

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/drafts'), ['kind' => 'article', 'brief' => 'موضوع'])
        ->assertServiceUnavailable();
});

it('reports a failed draft instead of a server error page', function () {
    ContentDrafter::fake(fn () => throw new RuntimeException('down'));

    $this->actingAs($this->admin, 'admin')
        ->postJson(panelUrl('/api/ai/drafts'), ['kind' => 'article', 'brief' => 'موضوع'])
        ->assertStatus(502)
        ->assertJsonPath('message', 'تعذّر إنشاء المسودة الآن. حاول مرة أخرى بعد قليل.');
});

it('tells the panel whether to show the draft buttons', function () {
    $this->actingAs($this->admin, 'admin')
        ->get(panelUrl('/articles-dashboard'))
        ->assertOk()
        ->assertSee('<meta name="ai-drafts" content="on">', false);

    config(['ai.providers.anthropic.key' => null]);

    $this->actingAs($this->admin, 'admin')
        ->get(panelUrl('/articles-dashboard'))
        ->assertSee('<meta name="ai-drafts" content="off">', false);
});
