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
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_faq_entries')]
#[Description('The questions and answers in the home page FAQ section, in the order they are shown.')]
#[IsReadOnly]
class ListFaqEntriesTool extends Tool
{
    public function handle(Request $request): Response
    {
        return Response::json(FaqEntry::query()
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (FaqEntry $entry): array => [
                'id' => $entry->id,
                'question' => $entry->question,
                'answer' => $entry->answer,
            ])
            ->all());
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
