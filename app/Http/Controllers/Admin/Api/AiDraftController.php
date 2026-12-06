<?php

namespace App\Http\Controllers\Admin\Api;

use App\Ai\Agents\ContentDrafter;
use App\Enums\DraftKind;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAiDraftRequest;
use App\Services\AiAssistants;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Drafts text for the panel's forms. The draft is returned, not saved: it
 * fills the form, and only the admin's own save publishes it.
 */
class AiDraftController extends Controller
{
    public function __invoke(StoreAiDraftRequest $request): JsonResponse
    {
        if (! self::available()) {
            return response()->json(['message' => 'المساعد غير مفعّل على هذا الخادم.'], 503);
        }

        $kind = $request->kind();

        // An article can take longer than PHP's default 30 seconds to write,
        // and a fallback attempt may follow; let the request outlive both.
        set_time_limit(ContentDrafter::TIME_LIMIT);

        try {
            $draft = ContentDrafter::make(kind: $kind)->promptWithFallback($this->prompt($kind, $request->validated('brief'), $request->validated('context')));
        } catch (Throwable $exception) {
            Log::warning('AI draft failed', ['kind' => $kind->value, 'error' => $exception->getMessage()]);

            return response()->json(['message' => 'تعذّر إنشاء المسودة الآن. حاول مرة أخرى بعد قليل.'], 502);
        }

        return response()->json(['data' => $this->shape($kind, $draft->toArray())]);
    }

    public static function available(): bool
    {
        return app(AiAssistants::class)->enabled('drafts');
    }

    private function prompt(DraftKind $kind, string $brief, ?string $context): string
    {
        $ask = match ($kind) {
            DraftKind::Article => 'موضوع المقال وما يريده الفريق منه',
            DraftKind::FaqAnswer => 'السؤال المطلوب جوابه',
            DraftKind::Seo => 'الصفحة المطلوب كتابة عنوانها ووصفها',
        };

        return collect([
            "{$ask}:\n<brief>\n{$brief}\n</brief>",
            filled($context) ? "ما في النموذج الآن (ابنِ عليه وحسّنه بدل البدء من الصفر):\n<current>\n{$context}\n</current>" : null,
        ])->filter()->implode("\n\n");
    }

    /**
     * Only the fields this kind fills, trimmed to what the form accepts, so a
     * draft can never carry more into the form than the form would save.
     *
     * @param  array<string, mixed>  $draft
     * @return array<string, string>
     */
    private function shape(DraftKind $kind, array $draft): array
    {
        $text = fn (string $key): string => trim((string) ($draft[$key] ?? ''));

        return match ($kind) {
            DraftKind::Article => ['title' => $text('title'), 'content' => $text('content')],
            DraftKind::FaqAnswer => ['answer' => mb_substr($text('answer'), 0, 1000)],
            DraftKind::Seo => [
                'title' => mb_substr($text('title'), 0, ContentDrafter::SEO_TITLE_LIMIT),
                'description' => mb_substr($text('description'), 0, ContentDrafter::SEO_DESCRIPTION_LIMIT),
            ],
        };
    }
}
