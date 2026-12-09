<?php

namespace App\Mcp\Tools;

use App\Services\SiteData\SiteDataCatalog;
use App\Services\SiteData\SiteRecordDeleter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use RuntimeException;

#[Name('delete_site_record')]
#[Description('Deletes one record (and the records that depend on it, such as a unit\'s images) from the live site. A copy is kept so it can be undone with restore_site_record. Read the record first and only delete what the admin asked for. A project that still has units cannot be deleted.')]
#[IsDestructive]
class DeleteSiteRecordTool extends Tool
{
    public function handle(Request $request, SiteRecordDeleter $deleter): Response
    {
        $validated = $request->validate([
            'data' => ['required', 'string', Rule::in(SiteDataCatalog::keys())],
            'id' => 'required|integer',
        ]);

        try {
            $deletion = $deleter->delete($validated['data'], (int) $validated['id']);
        } catch (RuntimeException $exception) {
            return Response::error($exception->getMessage());
        }

        return Response::json([
            'deleted' => $deletion->summary,
            'records_removed' => count($deletion->records),
            'deletion_id' => $deletion->id,
            'undo' => 'restore_site_record with this deletion_id',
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
