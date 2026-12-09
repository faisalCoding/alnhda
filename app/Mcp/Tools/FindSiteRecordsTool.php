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

#[Name('find_site_records')]
#[Description('Finds records in one kind of site data (see list_site_data). Search words match the searchable fields; filters match fields exactly, e.g. {"project_id": 3}. Returns every readable field of each record.')]
#[IsReadOnly]
class FindSiteRecordsTool extends Tool
{
    public function handle(Request $request): Response
    {
        $validated = $request->validate([
            'data' => ['required', 'string', Rule::in(SiteDataCatalog::keys())],
            'search' => 'nullable|string|max:100',
            'filters' => 'nullable|string|max:2000',
            'order_by' => 'nullable|string|max:64',
            'descending' => 'nullable|boolean',
            'limit' => 'nullable|integer|min:1|max:'.SiteDataCatalog::MAX_RECORDS,
            'offset' => 'nullable|integer|min:0',
        ]);

        $key = $validated['data'];
        $readable = SiteDataCatalog::readableColumns($key);
        $query = SiteDataCatalog::query($key);

        $filters = filled($validated['filters'] ?? null) ? json_decode($validated['filters'], true) : [];

        if (! is_array($filters)) {
            return Response::error('filters must be a JSON object such as {"project_id": 3}.');
        }

        foreach ($filters as $field => $value) {
            if (! in_array($field, $readable, true) || is_array($value)) {
                return Response::error("Cannot filter on [{$field}]. Fields: ".implode(', ', $readable));
            }

            $value === null ? $query->whereNull($field) : $query->where($field, $value);
        }

        $search = trim((string) ($validated['search'] ?? ''));
        $searchable = SiteDataCatalog::definition($key)['search'] ?? [];

        if ($search !== '' && $searchable !== []) {
            $query->where(function ($inner) use ($search, $searchable): void {
                foreach ($searchable as $field) {
                    $inner->orWhere($field, 'like', '%'.addcslashes($search, '%_\\').'%');
                }
            });
        }

        $orderBy = $validated['order_by'] ?? 'id';

        if (! in_array($orderBy, $readable, true)) {
            return Response::error("Cannot order by [{$orderBy}].");
        }

        $total = (clone $query)->count();

        $records = $query
            ->orderBy($orderBy, ($validated['descending'] ?? false) ? 'desc' : 'asc')
            ->offset($validated['offset'] ?? 0)
            ->limit($validated['limit'] ?? 25)
            ->get()
            ->map(fn (Model $record): array => SiteDataCatalog::present($key, $record))
            ->all();

        return Response::json([
            'data' => $key,
            'total' => $total,
            'returned' => count($records),
            'records' => $records,
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'data' => $schema->string()->enum(SiteDataCatalog::keys())->description('Which data to search, e.g. units or advertising_licences.')->required(),
            'search' => $schema->string()->description('Optional words to look for, e.g. a unit name like "فيلا B".'),
            'filters' => $schema->string()->description('Optional JSON object of exact matches, e.g. {"project_id": 3}.'),
            'order_by' => $schema->string()->description('Optional field to sort by (default id).'),
            'descending' => $schema->boolean()->description('Sort from highest to lowest.'),
            'limit' => $schema->integer()->description('How many records, 1 to 100 (default 25).'),
            'offset' => $schema->integer()->description('Records to skip, for the next page.'),
        ];
    }
}
