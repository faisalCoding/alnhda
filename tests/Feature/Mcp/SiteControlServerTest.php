<?php

use App\Mcp\Servers\SiteControlServer;
use App\Mcp\Tools\CreateArticleTool;
use App\Mcp\Tools\CreateFaqEntryTool;
use App\Mcp\Tools\GetArticleTool;
use App\Mcp\Tools\ListArticlesTool;
use App\Mcp\Tools\ListContactRequestsTool;
use App\Mcp\Tools\ListSeoPagesTool;
use App\Mcp\Tools\SiteOverviewTool;
use App\Mcp\Tools\TrafficSummaryTool;
use App\Mcp\Tools\UpdateArticleTool;
use App\Mcp\Tools\UpdateFaqEntryTool;
use App\Mcp\Tools\UpdateSeoPageTool;
use App\Models\Admin;
use App\Models\AnalyticsDay;
use App\Models\Article;
use App\Models\FaqEntry;
use App\Models\SeoPage;
use App\Models\Visitor;
use Laravel\Sanctum\Sanctum;

beforeEach(fn () => usePassportTestKeys());

function mcpInitialize(): array
{
    return [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [
            'protocolVersion' => '2025-06-18',
            'capabilities' => new stdClass,
            'clientInfo' => ['name' => 'test', 'version' => '1.0'],
        ],
    ];
}

it('turns away a caller without a token', function () {
    $this->postJson(panelUrl('/mcp/site-control'), mcpInitialize())->assertUnauthorized();
});

it('turns away a token issued for something else', function () {
    Sanctum::actingAs(Admin::factory()->create(), [Admin::MARKET_CATALOGUE_TOKEN]);

    $this->postJson(panelUrl('/mcp/site-control'), mcpInitialize())->assertForbidden();
});

it('answers a site control token', function () {
    Sanctum::actingAs(Admin::factory()->create(), [SiteControlServer::TOKEN_ABILITY]);

    $this->postJson(panelUrl('/mcp/site-control'), mcpInitialize())
        ->assertSuccessful()
        ->assertJsonPath('result.serverInfo.name', 'Kayan Alnahda Site Control');
});

it('is not served on the public domain', function () {
    Sanctum::actingAs(Admin::factory()->create(), [SiteControlServer::TOKEN_ABILITY]);

    $this->postJson('/mcp/site-control', mcpInitialize())->assertNotFound();
});

it('gives an overview of the site', function () {
    Article::factory()->count(2)->create();
    FaqEntry::factory()->create();
    Visitor::factory()->create();
    AnalyticsDay::query()->create(['date' => now()->subDay()->toDateString(), 'users' => 10, 'sessions' => 12, 'views' => 30]);

    SiteControlServer::tool(SiteOverviewTool::class)
        ->assertOk()
        ->assertSee(['"articles":2', '"faq_entries":1', '"views":30']);
});

it('reports traffic for the days asked', function () {
    AnalyticsDay::query()->create(['date' => now()->subDays(2)->toDateString(), 'users' => 5, 'sessions' => 6, 'views' => 9]);
    AnalyticsDay::query()->create(['date' => now()->subDays(40)->toDateString(), 'users' => 99, 'sessions' => 99, 'views' => 99]);

    SiteControlServer::tool(TrafficSummaryTool::class, ['days' => 7])
        ->assertOk()
        ->assertSee('"users":5')
        ->assertDontSee('99');
});

it('lists and reads articles', function () {
    $article = Article::factory()->create(['title' => 'دليل التمويل العقاري', 'content' => '<p>نص المقال</p>']);

    SiteControlServer::tool(ListArticlesTool::class, ['search' => 'التمويل'])
        ->assertOk()
        ->assertSee('دليل التمويل العقاري');

    SiteControlServer::tool(GetArticleTool::class, ['id' => $article->id])
        ->assertOk()
        ->assertSee('نص المقال');

    SiteControlServer::tool(GetArticleTool::class, ['id' => 9999])
        ->assertHasErrors(['No article has that id.']);
});

it('publishes an article without anything that could run in a browser', function () {
    SiteControlServer::tool(CreateArticleTool::class, [
        'title' => 'كيف تختار حيك في جدة',
        'content' => '<h2 onclick="steal()">مقدمة</h2><p>نص <a href="javascript:alert(1)">رابط</a></p><script>alert(1)</script><iframe src="https://evil.test"></iframe>',
    ])->assertOk()->assertSee('كيف تختار حيك في جدة');

    $article = Article::query()->sole();

    expect($article->content)->toBe('<h2>مقدمة</h2><p>نص <a>رابط</a></p>')
        ->and($article->image_article)->toBe('/img/article.jpg');
});

it('refuses an article without a title', function () {
    SiteControlServer::tool(CreateArticleTool::class, ['content' => '<p>نص</p>'])
        ->assertHasErrors(['The article needs a title.']);

    expect(Article::query()->count())->toBe(0);
});

it('changes only the parts of an article it is sent', function () {
    $article = Article::factory()->create(['title' => 'القديم', 'content' => '<p>المحتوى</p>']);

    SiteControlServer::tool(UpdateArticleTool::class, ['id' => $article->id, 'title' => 'الجديد'])->assertOk();

    expect($article->fresh())
        ->title->toBe('الجديد')
        ->content->toBe('<p>المحتوى</p>');

    SiteControlServer::tool(UpdateArticleTool::class, ['id' => $article->id])
        ->assertHasErrors(['Nothing to change: send a title, content or both.']);
});

it('adds and edits FAQ entries with the panel limits', function () {
    FaqEntry::factory()->create(['sort_order' => 4]);
    $answer = 'تقع مشاريع كيان النهضة العقارية في أحياء شمال جدة مثل الياقوت والشراع.';

    SiteControlServer::tool(CreateFaqEntryTool::class, ['question' => 'أين مشاريعكم؟', 'answer' => '<b>'.$answer.'</b>'])->assertOk();

    $entry = FaqEntry::query()->where('question', 'أين مشاريعكم؟')->sole();
    expect($entry->answer)->toBe($answer)->and($entry->sort_order)->toBe(5);

    SiteControlServer::tool(UpdateFaqEntryTool::class, ['id' => $entry->id, 'question' => 'سؤال', 'answer' => 'قصير'])
        ->assertHasErrors(['The answer must be at least 40 characters.']);

    expect($entry->fresh()->question)->toBe('أين مشاريعكم؟');
});

it('lists contact requests without contact details', function () {
    Visitor::factory()->create([
        'first_name' => 'سالم',
        'phone' => '0555555555',
        'email' => 'salem@example.com',
        'message' => 'أرغب في فيلا بحي الياقوت',
    ]);

    SiteControlServer::tool(ListContactRequestsTool::class)
        ->assertOk()
        ->assertSee('أرغب في فيلا بحي الياقوت')
        ->assertDontSee(['سالم', '0555555555', 'salem@example.com']);
});

it('sets the search title of a fixed page only', function () {
    $route = SeoPage::editableRoutes()[0];

    SiteControlServer::tool(ListSeoPagesTool::class)->assertOk()->assertSee($route);

    SiteControlServer::tool(UpdateSeoPageTool::class, [
        'route_name' => $route,
        'title' => 'فلل للبيع في جدة',
        'description' => 'اكتشف فلل كيان النهضة في شمال جدة بتصاميم عصرية وضمانات طويلة، واحجز زيارتك اليوم.',
    ])->assertOk();

    expect(SeoPage::query()->where('route_name', $route)->value('title'))->toBe('فلل للبيع في جدة');

    SiteControlServer::tool(UpdateSeoPageTool::class, ['route_name' => 'admin.login', 'title' => 'x', 'description' => 'y'])
        ->assertHasErrors(['Unknown page: use a route_name from list_seo_pages.']);
});

it('marks every tool that writes as destructive and the rest as read only', function () {
    $writers = [CreateArticleTool::class, UpdateArticleTool::class, CreateFaqEntryTool::class, UpdateFaqEntryTool::class, UpdateSeoPageTool::class];

    foreach ([SiteOverviewTool::class, TrafficSummaryTool::class, ListArticlesTool::class, GetArticleTool::class, ListContactRequestsTool::class, ListSeoPagesTool::class, ...$writers] as $tool) {
        $annotations = app($tool)->toArray()['annotations'] ?? [];

        expect($annotations)->toHaveKey(in_array($tool, $writers, true) ? 'destructiveHint' : 'readOnlyHint');
    }
});

it('issues a token that only reaches the site control tools', function () {
    $admin = Admin::factory()->create();

    $this->artisan('site-control:token', ['admin' => $admin->email, '--plain' => true])->assertSuccessful();
    $this->artisan('site-control:token', ['admin' => $admin->email, '--plain' => true])->assertSuccessful();

    expect($admin->tokens()->count())->toBe(1)
        ->and($admin->tokens()->first()->abilities)->toBe([SiteControlServer::TOKEN_ABILITY]);
});
