<?php

namespace App\Http\Controllers\Admin\Api;

use App\Ai\Agents\ConnectionCheck;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAiSettingsRequest;
use App\Models\AppSettings;
use App\Services\AiAssistants;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * The panel's AI settings: which provider and model the site's assistants
 * use, and which assistants are on. Keys are reported only as present or
 * missing; they are never sent to the browser or stored in the database.
 */
class AiSettingsController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = AppSettings::current();
        $assistants = new AiAssistants($settings);

        return response()->json(['data' => [
            'provider' => $settings->ai_provider,
            'model' => $settings->ai_model,
            'visitor_chat_enabled' => $settings->ai_visitor_chat_enabled,
            'drafts_enabled' => $settings->ai_drafts_enabled,
            'triage_enabled' => $settings->ai_triage_enabled,
            'effective' => [
                'provider' => $assistants->provider(),
                'model' => $assistants->model(),
                'has_key' => $assistants->hasKey(),
                'visitor_chat' => $assistants->enabled('visitor_chat'),
                'drafts' => $assistants->enabled('drafts'),
                'triage' => $assistants->enabled('triage'),
            ],
            'env' => [
                'provider' => $assistants->envProvider(),
                'visitor_chat' => $assistants->envSwitchedOn('visitor_chat'),
                'drafts' => $assistants->envSwitchedOn('drafts'),
                'triage' => $assistants->envSwitchedOn('triage'),
            ],
            'providers' => collect(AiAssistants::PROVIDERS)->map(fn (array $provider, string $name): array => [
                'name' => $name,
                'label' => $provider['label'],
                'models' => $provider['models'],
                'env_model' => $assistants->envModel($name),
                'has_key' => $assistants->hasKey($name),
            ])->values(),
        ]]);
    }

    public function update(UpdateAiSettingsRequest $request): JsonResponse
    {
        $validated = $request->validated();

        AppSettings::current()->update([
            'ai_provider' => $validated['provider'] ?? null,
            'ai_model' => filled($validated['model'] ?? null) ? trim($validated['model']) : null,
            'ai_visitor_chat_enabled' => $validated['visitor_chat_enabled'] ?? null,
            'ai_drafts_enabled' => $validated['drafts_enabled'] ?? null,
            'ai_triage_enabled' => $validated['triage_enabled'] ?? null,
        ]);

        return $this->show();
    }

    /**
     * Sends one tiny prompt with the saved settings and reports whether an
     * answer came back.
     */
    public function test(): JsonResponse
    {
        $assistants = new AiAssistants;

        if (! $assistants->hasKey()) {
            return response()->json(['message' => 'لا يوجد مفتاح لهذا المزوّد في ملف ‎.env على الخادم.'], 422);
        }

        try {
            $response = ConnectionCheck::make()->prompt('اكتب: تم');
        } catch (Throwable $exception) {
            Log::warning('AI connection check failed', ['provider' => $assistants->provider(), 'model' => $assistants->model(), 'error' => $exception->getMessage()]);

            return response()->json([
                'message' => 'لم يصل رد من المزوّد. تأكد من المفتاح واسم الموديل. ('.mb_substr($exception->getMessage(), 0, 300).')',
            ], 502);
        }

        return response()->json(['data' => [
            'provider' => $assistants->provider(),
            'model' => $assistants->model(),
            'reply' => mb_substr(trim($response->text), 0, 200),
        ]]);
    }
}
