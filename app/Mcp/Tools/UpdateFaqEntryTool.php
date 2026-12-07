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

#[Name('update_faq_entry')]
#[Description('Replaces the question and answer of an existing FAQ entry; the change is live at once.')]
#[IsDestructive]
class UpdateFaqEntryTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate(['id' => 'required|integer', ...FaqRules::RULES], FaqRules::MESSAGES);

        $entry = FaqEntry::query()->find($validated['id']);

        if ($entry === null) {
            return Response::error('No FAQ entry has that id.');
        }

        $entry->update([
            'question' => trim($validated['question']),
            'answer' => trim(strip_tags($validated['answer'])),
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
            'id' => $schema->integer()->description('The FAQ entry id from list_faq_entries.')->required(),
            'question' => $schema->string()->description('The question, up to 160 characters.')->required(),
            'answer' => $schema->string()->description('The answer as plain text, 40 to 1000 characters.')->required(),
        ];
    }
}
