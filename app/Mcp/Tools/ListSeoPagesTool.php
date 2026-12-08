<?php

namespace App\Mcp\Tools;

use App\Models\SeoPage;
use App\Services\SeoPageDefaults;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_seo_pages')]
#[Description('The fixed pages of the site with the search engine title and description set for each (null means the automatic one is used).')]
#[IsReadOnly]
class ListSeoPagesTool extends Tool
{
    public function __construct(private readonly SeoPageDefaults $defaults) {}

    public function handle(Request $request): Response
    {
        $saved = SeoPage::query()->get()->keyBy('route_name');

        return Response::json(collect(SeoPage::editableRoutes())->map(fn (string $route): array => [
            'route_name' => $route,
            'label' => $this->defaults->label($route),
            'url' => route($route),
            'title' => $saved->get($route)?->title,
            'description' => $saved->get($route)?->description,
        ])->all());
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
