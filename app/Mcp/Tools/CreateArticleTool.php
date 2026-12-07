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

#[Name('create_article')]
#[Description('Publishes a new article on the site at once. Content is simple HTML (p, h2, h3, ul, ol, li, b, a); any other markup is removed.')]
#[IsDestructive]
class CreateArticleTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'title' => 'required|string|max:150',
            'content' => 'required|string|max:60000',
        ], [
            'title.required' => 'The article needs a title.',
            'content.required' => 'The article needs content.',
        ]);

        $article = Article::query()->create([
            'title' => trim($validated['title']),
            'content' => ArticleHtml::clean($validated['content']),
            'image_article' => '/img/article.jpg',
        ]);

        return Response::json([
            'id' => $article->id,
            'title' => $article->title,
            'url' => route('article', $article),
            'published' => true,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The article title in Arabic, up to about 70 characters.')->required(),
            'content' => $schema->string()->description('The article body as simple HTML, without an h1.')->required(),
        ];
    }
}
