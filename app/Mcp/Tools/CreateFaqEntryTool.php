<?php

namespace App\Mcp\Tools;

use App\Models\FaqEntry;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create_faq_entry')]
#[Description('Adds a question and answer to the end of the home page FAQ; it is live at once. The answer is plain text of 40 to 1000 characters that makes sense on its own.')]
#[IsDestructive]
class CreateFaqEntryTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate(FaqRules::RULES, FaqRules::MESSAGES);

        $entry = FaqEntry::query()->create([
            'question' => trim($validated['question']),
            'answer' => trim(strip_tags($validated['answer'])),
            'sort_order' => (int) FaqEntry::query()->max('sort_order') + 1,
        ]);

        return Response::json([
            'id' => $entry->id,
            'question' => $entry->question,
            'answer' => $entry->answer,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The question, up to 160 characters.')->required(),
            'answer' => $schema->string()->description('The answer as plain text, 40 to 1000 characters.')->required(),
        ];
    }
}
