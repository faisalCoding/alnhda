<?php

namespace App\Mcp\Tools;

use App\Services\SiteData\SiteDataCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_site_record')]
#[Description('Reads one record in full, with the record it belongs to and the records that belong to it (e.g. a unit with its project, advertising licences and images).')]
#[IsReadOnly]
class GetSiteRecordTool extends Tool
{
    /**
     * The most related records of one kind returned with a record.
     */
    private const RELATED_LIMIT = 50;

    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'data' => ['required', 'string', Rule::in(SiteDataCatalog::keys())],
            'id' => 'required|integer',
        ]);

        $key = $validated['data'];
        $record = SiteDataCatalog::query($key)->find($validated['id']);

        if ($record === null) {
            return Response::error("No record in {$key} has that id.");
        }

        $belongsTo = [];

        foreach (SiteDataCatalog::definition($key)['parents'] ?? [] as $foreignKey => $parentKey) {
            $parentId = $record->getAttribute($foreignKey);
            $parent = $parentId === null ? null : SiteDataCatalog::query($parentKey)->find($parentId);

            $belongsTo[$parentKey] = $parent === null ? null : SiteDataCatalog::present($parentKey, $parent);
        }

        $related = [];

        foreach (SiteDataCatalog::children($key) as $childKey => $foreignKey) {
            $related[$childKey] = SiteDataCatalog::query($childKey)
                ->where($foreignKey, $record->getKey())
                ->orderBy('id')
                ->limit(self::RELATED_LIMIT)
                ->get()
                ->map(fn (Model $child): array => SiteDataCatalog::present($childKey, $child))
                ->all();
        }

        return Response::json([
            'data' => $key,
            'record' => SiteDataCatalog::present($key, $record),
            'belongs_to' => (object) $belongsTo,
            'related' => (object) $related,
            'editable' => SiteDataCatalog::editableFields($key),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->string()->enum(SiteDataCatalog::keys())->description('Which data the record is in.')->required(),
            'id' => $schema->integer()->description('The record id.')->required(),
        ];
    }
}
