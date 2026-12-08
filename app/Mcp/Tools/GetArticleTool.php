<?php

namespace App\Mcp\Tools;

use App\Models\Article;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_article')]
#[Description('One article in full: its title and HTML content.')]
#[IsReadOnly]
class GetArticleTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'id' => 'required|integer',
        ]);

        $article = Article::query()->find($validated['id']);

        if ($article === null) {
            return Response::error('No article has that id.');
        }

        return Response::json([
            'id' => $article->id,
            'title' => $article->title,
            'content' => $article->content,
            'url' => route('article', $article),
            'updated_at' => $article->updated_at?->toDateTimeString(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->description('The article id from list_articles.')->required(),
        ];
    }
}
