<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['toll_road_id', 'entry_gate_id', 'exit_gate_id', 'distance_km', 'is_active'])]
class TollConnection extends Model
{
    protected function casts(): array
    {
        return ['distance_km' => 'decimal:2', 'is_active' => 'boolean'];
    }

    public function road(): BelongsTo
    {
        return $this->belongsTo(TollRoad::class, 'toll_road_id');
    }

    public function entryGate(): BelongsTo
    {
        return $this->belongsTo(TollGate::class, 'entry_gate_id');
    }

    public function exitGate(): BelongsTo
    {
        return $this->belongsTo(TollGate::class, 'exit_gate_id');
    }

    public function tariffs(): HasMany
    {
        return $this->hasMany(TollTariff::class);
    }
}
