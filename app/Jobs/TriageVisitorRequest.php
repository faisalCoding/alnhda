<?php

namespace App\Jobs;

use App\Ai\Agents\RequestTriage;
use App\Enums\RequestCategory;
use App\Enums\RequestPriority;
use App\Models\Visitor;
use App\Services\AiAssistants;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Labels one incoming request with what it is about, how urgent it looks and
 * a line saying what the visitor wants.
 *
 * Dispatched after the response, so the visitor never waits on it, and best
 * effort: a request the assistant could not read is still on the visitors
 * screen, only without its label.
 */
class TriageVisitorRequest implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public int $visitorId) {}

    public function handle(): void
    {
        $visitor = Visitor::query()->find($this->visitorId);

        if ($visitor === null || ! $visitor->needsTriage() || ! self::enabled()) {
            return;
        }

        try {
            $result = RequestTriage::make()->promptWithFallback("<request>\n{$visitor->triageText()}\n</request>");
        } catch (Throwable $exception) {
            Log::warning('Visitor request triage failed', ['visitor_id' => $visitor->id, 'error' => $exception->getMessage()]);

            return;
        }

        $category = RequestCategory::tryFrom((string) ($result['category'] ?? ''));
        $priority = RequestPriority::tryFrom((string) ($result['priority'] ?? ''));

        if ($category === null || $priority === null) {
            return;
        }

        $visitor->forceFill([
            'ai_category' => $category,
            'ai_priority' => $priority,
            'ai_summary' => trim((string) ($result['summary'] ?? '')) ?: null,
            'triaged_at' => now(),
        ])->save();
    }

    public static function enabled(): bool
    {
        return app(AiAssistants::class)->enabled('triage');
    }
}
