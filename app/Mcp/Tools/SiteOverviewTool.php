<?php

namespace App\Mcp\Tools;

use App\Models\AnalyticsDay;
use App\Models\Article;
use App\Models\FaqEntry;
use App\Models\Lead;
use App\Models\Project;
use App\Models\Visitor;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('site_overview')]
#[Description('A snapshot of the site: how many articles, FAQ answers and projects it has, contact requests and leads in the last 7 and 30 days, and visits over the last 7 days.')]
#[IsReadOnly]
class SiteOverviewTool extends Tool
{
    public function handle(Request $request): Response
    {
        $weekAgo = now()->subDays(7);
        $monthAgo = now()->subDays(30);

        $week = AnalyticsDay::query()->where('date', '>=', $weekAgo->toDateString());

        return Response::json([
            'articles' => Article::query()->count(),
            'faq_entries' => FaqEntry::query()->count(),
            'projects' => Project::query()->count(),
            'contact_requests' => [
                'last_7_days' => Visitor::query()->where('created_at', '>=', $weekAgo)->count(),
                'last_30_days' => Visitor::query()->where('created_at', '>=', $monthAgo)->count(),
            ],
            'leads' => [
                'last_7_days' => Lead::query()->where('created_at', '>=', $weekAgo)->count(),
                'last_30_days' => Lead::query()->where('created_at', '>=', $monthAgo)->count(),
            ],
            'traffic_last_7_days' => [
                'users' => (int) (clone $week)->sum('users'),
                'sessions' => (int) (clone $week)->sum('sessions'),
                'views' => (int) (clone $week)->sum('views'),
            ],
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
