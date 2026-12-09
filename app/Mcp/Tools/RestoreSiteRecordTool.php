<?php

namespace App\Mcp\Tools;

use App\Models\SiteRecordDeletion;
use App\Services\SiteData\SiteRecordDeleter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\QueryException;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use RuntimeException;

#[Name('restore_site_record')]
#[Description('Undoes a deletion made with delete_site_record: puts the record and everything deleted with it back, with the same ids. Find the deletion_id with list_deleted_site_records.')]
#[IsDestructive]
class RestoreSiteRecordTool extends Tool
{
    public function handle(Request $request, SiteRecordDeleter $deleter): Response
    {
        $validated = $request->validate(['deletion_id' => 'required|integer']);

        $deletion = SiteRecordDeletion::query()->find($validated['deletion_id']);

        if ($deletion === null) {
            return Response::error('No deletion has that id.');
        }

        try {
            $restored = $deleter->restore($deletion);
        } catch (RuntimeException $exception) {
            return Response::error($exception->getMessage());
        } catch (QueryException) {
            return Response::error('The records could not be put back, probably because something they belonged to is gone too. Restore that first.');
        }

        return Response::json(['restored' => $deletion->summary, 'records_restored' => $restored]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'deletion_id' => $schema->integer()->description('The deletion to undo.')->required(),
        ];
    }
}
