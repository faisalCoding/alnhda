<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * A record the AI agent deleted, kept with everything that depended on it so
 * it can be restored.
 *
 * @property list<array{data: string, table: string, attributes: array<string, mixed>}> $records
 */
class SiteRecordDeletion extends Model
{
    protected $fillable = [
        'data',
        'record_id',
        'summary',
        'records',
        'restored_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'records' => 'array',
            'restored_at' => 'datetime',
        ];
    }
}
