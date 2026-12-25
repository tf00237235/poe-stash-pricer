<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StashItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'stash_import_id',
        'name',
        'type_line',
        'base_type',
        'rarity',
        'category',
        'quantity',
        'links',
        'gem_level',
        'gem_quality',
        'map_tier',
        'corrupted',
        'icon',
        'unit_chaos_value',
        'unit_divine_value',
        'total_chaos_value',
        'total_divine_value',
        'matched',
        'match_strategy',
    ];

    protected function casts(): array
    {
        return [
            'corrupted' => 'boolean',
            'matched' => 'boolean',
            'unit_chaos_value' => 'decimal:4',
            'unit_divine_value' => 'decimal:4',
            'total_chaos_value' => 'decimal:4',
            'total_divine_value' => 'decimal:4',
        ];
    }

    public function stashImport(): BelongsTo
    {
        return $this->belongsTo(StashImport::class);
    }
}
