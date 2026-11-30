<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['location_id', 'toll_road_id', 'name', 'latitude', 'longitude'])]
class TollGate extends Model
{
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function road(): BelongsTo
    {
        return $this->belongsTo(TollRoad::class, 'toll_road_id');
    }

    public function outgoingConnections(): HasMany
    {
        return $this->hasMany(TollConnection::class, 'entry_gate_id');
    }
}
