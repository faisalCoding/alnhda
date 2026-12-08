<?php

namespace App\Mcp\Tools;

use App\Models\Article;
use App\Services\ArticleHtml;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('update_article')]
#[Description('Changes the title and/or content of an existing article; the change is live at once. Send only the fields to change. Read the article with get_article first.')]
#[IsDestructive]
class UpdateArticleTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => 'required|integer',
            'title' => 'nullable|string|max:150',
            'content' => 'nullable|string|max:60000',
        ]);

        $article = Article::query()->find($validated['id']);

        if ($article === null) {
            return Response::error('No article has that id.');
        }

        $changes = array_filter([
            'title' => filled($validated['title'] ?? null) ? trim($validated['title']) : null,
            'content' => filled($validated['content'] ?? null) ? ArticleHtml::clean($validated['content']) : null,
        ], fn (?string $value): bool => $value !== null);

        if ($changes === []) {
            return Response::error('Nothing to change: send a title, content or both.');
        }

        $article->update($changes);

        return Response::json([
            'id' => $article->id,
            'title' => $article->title,
            'url' => route('article', $article),
            'changed' => array_keys($changes),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The article id.')->required(),
            'title' => $schema->string()->description('A new title, if it should change.'),
            'content' => $schema->string()->description('The whole new body as simple HTML, if it should change.'),
        ];
    }
}
