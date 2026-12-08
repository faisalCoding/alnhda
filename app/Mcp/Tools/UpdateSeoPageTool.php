<?php

namespace App\Mcp\Tools;

use App\Models\SeoPage;
use App\Services\SeoRecordDefaults;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('update_seo_page')]
#[Description('Sets the search engine title (up to 60 characters, without the company name) and description (120 to 155 characters) of one fixed page; live at once.')]
#[IsDestructive]
class UpdateSeoPageTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'route_name' => ['required', 'string', Rule::in(SeoPage::editableRoutes())],
            'title' => 'required|string|max:120',
            'description' => 'required|string|max:'.(SeoRecordDefaults::DESCRIPTION_LIMIT * 2),
        ], [
            'route_name.in' => 'Unknown page: use a route_name from list_seo_pages.',
        ]);

        $page = SeoPage::query()->updateOrCreate(
            ['route_name' => $validated['route_name']],
            ['title' => trim($validated['title']), 'description' => trim($validated['description'])],
        );

        return Response::json([
            'route_name' => $page->route_name,
            'title' => $page->title,
            'description' => $page->description,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'route_name' => $schema->string()->description('The page, as route_name from list_seo_pages.')->required(),
            'title' => $schema->string()->description('The search title.')->required(),
            'description' => $schema->string()->description('The search description.')->required(),
        ];
    }
}
