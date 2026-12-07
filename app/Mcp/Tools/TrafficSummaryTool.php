<?php

namespace App\Mcp\Tools;

use App\Models\AnalyticsDay;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('traffic_summary')]
#[Description('Daily visits to the site as Google Analytics recorded them (users, sessions, page views), with totals, for the last N days.')]
#[IsReadOnly]
class TrafficSummaryTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'days' => 'nullable|integer|min:1|max:365',
        ]);

        $days = (int) ($validated['days'] ?? 30);

        $rows = AnalyticsDay::query()
            ->where('date', '>=', now()->subDays($days)->toDateString())
            ->orderBy('date')
            ->get(['date', 'users', 'sessions', 'views']);

        return Response::json([
            'days' => $days,
            'totals' => [
                'users' => $rows->sum('users'),
                'sessions' => $rows->sum('sessions'),
                'views' => $rows->sum('views'),
            ],
            'daily' => $rows->map(fn (AnalyticsDay $day): array => [
                'date' => $day->date->toDateString(),
                'users' => $day->users,
                'sessions' => $day->sessions,
                'views' => $day->views,
            ])->all(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'days' => $schema->integer()->description('How many days back to report, 1 to 365. Defaults to 30.')->min(1)->max(365),
        ];
    }
}
