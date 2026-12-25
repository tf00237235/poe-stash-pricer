<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StashImport extends Model
{
    use HasFactory;

    protected $fillable = [
        'label',
        'game',
        'league',
        'source',
        'item_count',
        'matched_count',
        'total_chaos_value',
        'total_divine_value',
        'priced_at',
    ];

    protected function casts(): array
    {
        return [
            'priced_at' => 'datetime',
            'total_chaos_value' => 'decimal:2',
            'total_divine_value' => 'decimal:2',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StashItem::class);
    }
}
