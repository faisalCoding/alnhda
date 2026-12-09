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

#[Name('update_site_record')]
#[Description('Changes fields of one record (a project, unit, advertising licence, setting, task…); the change is live at once. Read the record first and send only the fields to change, as a JSON object. Only fields listed as editable are accepted.')]
#[IsDestructive]
class UpdateSiteRecordTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'data' => ['required', 'string', Rule::in(SiteDataCatalog::keys())],
            'id' => 'required|integer',
            'changes' => 'required|string|max:60000',
        ]);

        $key = $validated['data'];
        $editable = SiteDataCatalog::editableFields($key);

        if ($editable === []) {
            return Response::error("{$key} is read-only here; it is managed from the panel.");
        }

        $changes = json_decode($validated['changes'], true);

        if (! is_array($changes) || $changes === [] || array_is_list($changes)) {
            return Response::error('changes must be a JSON object of field => new value.');
        }

        $unknown = array_diff(array_keys($changes), $editable);

        if ($unknown !== []) {
            return Response::error('These fields cannot be changed: '.implode(', ', $unknown).'. Editable: '.implode(', ', $editable));
        }

        $record = SiteDataCatalog::model($key)->newQuery()->find($validated['id']);

        if ($record === null) {
            return Response::error("No record in {$key} has that id.");
        }

        $validator = Validator::make($changes, SiteDataCatalog::rules($key, array_keys($changes), creating: false));

        if ($validator->fails()) {
            return Response::error($validator->errors()->first());
        }

        $before = array_intersect_key(SiteDataCatalog::present($key, $record), $changes);

        $record->update($validator->validated());

        return Response::json([
            'data' => $key,
            'id' => $record->getKey(),
            'before' => $before,
            'after' => array_intersect_key(SiteDataCatalog::present($key, $record->refresh()), $changes),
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
            'changes' => $schema->string()->description('JSON object of the fields to change, e.g. {"price": 1850000, "offer": 1800000}.')->required(),
        ];
    }
}
