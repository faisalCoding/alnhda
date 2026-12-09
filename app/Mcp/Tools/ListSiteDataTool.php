<?php

namespace App\Mcp\Tools;

use App\Services\SiteData\SiteDataCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_site_data')]
#[Description('Lists every kind of site data the agent can reach (projects, units, advertising licences, settings, market data, tasks and more): what it holds, how many records, its fields and which fields can be edited. Call it first when asked about anything other than articles, FAQ, SEO pages or contact requests.')]
#[IsReadOnly]
class ListSiteDataTool extends Tool
{
    public function handle(Request $request): Response
    {
        $sets = [];

        foreach (SiteDataCatalog::definitions() as $key => $definition) {
            $columns = SiteDataCatalog::columns($key);

            $sets[] = [
                'data' => $key,
                'label' => $definition['label'],
                'about' => $definition['about'],
                'records' => SiteDataCatalog::model($key)->newQuery()->count(),
                'fields' => array_map(
                    fn (string $field): string => $field.':'.$columns[$field]['type'],
                    SiteDataCatalog::readableColumns($key),
                ),
                'editable' => SiteDataCatalog::editableFields($key),
                'deletable' => SiteDataCatalog::isDeletable($key),
                'belongs_to' => $definition['parents'] ?? (object) [],
                'searchable' => $definition['search'] ?? [],
            ];
        }

        return Response::json(['data_sets' => $sets]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
