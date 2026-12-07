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

#[Name('list_articles')]
#[Description('The blog articles on the site, newest first, with id, title, a short excerpt, public URL and last update. Use get_article for the full text.')]
#[IsReadOnly]
class ListArticlesTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
        ]);

        $search = trim((string) ($validated['search'] ?? ''));

        $articles = Article::query()
            ->when($search !== '', fn ($query) => $query->where('title', 'like', '%'.$search.'%'))
            ->latest()
            ->limit(50)
            ->get();

        return Response::json($articles->map(fn (Article $article): array => [
            'id' => $article->id,
            'title' => $article->title,
            'excerpt' => $article->excerpt(),
            'url' => route('article', $article),
            'updated_at' => $article->updated_at?->toDateTimeString(),
        ])->all());
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'search' => $schema->string()->description('Optional words to look for in the titles.'),
        ];
    }
}
