<?php

namespace App\Mcp\Tools;

use App\Services\SiteData\SiteDataCatalog;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('create_site_record')]
#[Description('Adds a new record (e.g. an advertising licence, a unit, a task); it is live at once. Send the values as a JSON object using only editable fields from list_site_data. Never invent prices, areas, licence numbers or dates.')]
#[IsDestructive]
class CreateSiteRecordTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'data' => ['required', 'string', Rule::in(SiteDataCatalog::keys())],
            'values' => 'required|string|max:60000',
        ]);

        $key = $validated['data'];
        $editable = SiteDataCatalog::editableFields($key);

        if ($editable === []) {
            return Response::error("{$key} is read-only here; it is managed from the panel.");
        }

        $values = json_decode($validated['values'], true);

        if (! is_array($values) || $values === [] || array_is_list($values)) {
            return Response::error('values must be a JSON object of field => value.');
        }

        $unknown = array_diff(array_keys($values), $editable);

        if ($unknown !== []) {
            return Response::error('These fields cannot be set: '.implode(', ', $unknown).'. Editable: '.implode(', ', $editable));
        }

        $validator = Validator::make($values, SiteDataCatalog::rules($key, $editable, creating: true));

        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }

        $record = SiteDataCatalog::model($key)->newQuery()->create($validator->validated());

        return Response::json([
            'data' => $key,
            'record' => SiteDataCatalog::present($key, $record->refresh()),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->string()->enum(SiteDataCatalog::keys())->description('Which data to add to.')->required(),
            'values' => $schema->string()->description('JSON object of the new record\'s fields, e.g. {"properties_id": 12, "licence_number": "7200123456", "expires_on": "2027-05-01"}.')->required(),
        ];
    }
}
