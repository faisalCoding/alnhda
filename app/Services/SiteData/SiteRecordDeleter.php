<?php

namespace App\Services\SiteData;

use App\Models\SiteRecordDeletion;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Deletes a record for the AI agent, copying it first with every record that
 * depends on it (which the database may cascade away or detach), so the
 * whole deletion can be restored. Files on disk are left in place for the
 * same reason.
 */
final class SiteRecordDeleter
{
    /**
     * The most dependent records one deletion may take with it.
     */
    public const MAX_RECORDS = 500;

    public function delete(string $key, int $id): SiteRecordDeletion
    {
        if (! SiteDataCatalog::isDeletable($key)) {
            throw new RuntimeException("{$key} cannot be deleted here; manage it from the panel.");
        }

        $record = SiteDataCatalog::model($key)->newQuery()->find($id);

        if ($record === null) {
            throw new RuntimeException("No record in {$key} has that id.");
        }

        foreach (SiteDataCatalog::definition($key)['protectedChildren'] ?? [] as $childKey) {
            $foreignKey = SiteDataCatalog::children($key)[$childKey];

            if (SiteDataCatalog::model($childKey)->newQuery()->where($foreignKey, $id)->exists()) {
                throw new RuntimeException("This record still has {$childKey}; delete those first.");
            }
        }

        $records = [$this->snapshot($key, $record)];
        $this->collectDescendants($key, $id, $records);

        if (count($records) > self::MAX_RECORDS) {
            throw new RuntimeException('Too many dependent records to delete at once ('.count($records).').');
        }

        return DB::transaction(function () use ($key, $id, $record, $records): SiteRecordDeletion {
            $deletion = SiteRecordDeletion::query()->create([
                'data' => $key,
                'record_id' => $id,
                'summary' => $this->summarise($key, $record),
                'records' => $records,
            ]);

            $record->delete();

            return $deletion;
        });
    }

    /**
     * Put back every record a deletion removed or detached, with its old id.
     */
    public function restore(SiteRecordDeletion $deletion): int
    {
        if ($deletion->restored_at !== null) {
            throw new RuntimeException('This deletion was already restored.');
        }

        return DB::transaction(function () use ($deletion): int {
            foreach ($deletion->records as $saved) {
                $query = DB::table($saved['table']);
                $id = $saved['attributes']['id'];

                $query->clone()->where('id', $id)->exists()
                    ? $query->clone()->where('id', $id)->update($saved['attributes'])
                    : $query->clone()->insert($saved['attributes']);
            }

            $deletion->update(['restored_at' => now()]);

            return count($deletion->records);
        });
    }

    /**
     * @param  list<array{data: string, table: string, attributes: array<string, mixed>}>  $records
     */
    private function collectDescendants(string $key, int $id, array &$records): void
    {
        foreach (SiteDataCatalog::children($key) as $childKey => $foreignKey) {
            $children = SiteDataCatalog::model($childKey)->newQuery()->where($foreignKey, $id)->limit(self::MAX_RECORDS + 1)->get();

            foreach ($children as $child) {
                $records[] = $this->snapshot($childKey, $child);

                if (count($records) > self::MAX_RECORDS) {
                    return;
                }

                $this->collectDescendants($childKey, (int) $child->getKey(), $records);
            }
        }
    }

    /**
     * @return array{data: string, table: string, attributes: array<string, mixed>}
     */
    private function snapshot(string $key, Model $record): array
    {
        return ['data' => $key, 'table' => $record->getTable(), 'attributes' => $record->getRawOriginal()];
    }

    private function summarise(string $key, Model $record): string
    {
        $name = collect(['name', 'title', 'question', 'unit_name', 'licence_number', 'slug'])
            ->intersect(SiteDataCatalog::readableColumns($key))
            ->map(fn (string $field): mixed => $record->getAttribute($field))
            ->first(fn (mixed $value): bool => is_string($value) && $value !== '');

        return mb_substr(SiteDataCatalog::definition($key)['label'].' #'.$record->getKey().($name ? ' — '.$name : ''), 0, 255);
    }
}
