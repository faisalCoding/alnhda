<?php

namespace App\Mcp\Tools;

use App\Models\SiteRecordDeletion;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_deleted_site_records')]
#[Description('Lists the most recent deletions made by the agent, newest first, with their deletion_id and whether they were restored.')]
#[IsReadOnly]
class ListDeletedSiteRecordsTool extends Tool
{
    public function handle(Request $request): Response
    {
        $deletions = SiteRecordDeletion::query()
            ->latest('id')
            ->limit(30)
            ->get(['id', 'summary', 'restored_at', 'created_at'])
            ->map(fn (SiteRecordDeletion $deletion): array => [
                'deletion_id' => $deletion->id,
                'deleted' => $deletion->summary,
                'deleted_at' => $deletion->created_at?->toDateTimeString(),
                'restored' => $deletion->restored_at !== null,
            ])
            ->all();

        return Response::json(['deletions' => $deletions]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [];
    }
}
