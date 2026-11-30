<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['toll_connection_id', 'vehicle_class_id', 'amount', 'valid_from', 'valid_until', 'source_url', 'is_demo'])]
class TollTariff extends Model
{
    protected function casts(): array
    {
        return ['valid_from' => 'date:Y-m-d', 'valid_until' => 'date:Y-m-d', 'is_demo' => 'boolean'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(TollConnection::class, 'toll_connection_id');
    }

    public function vehicleClass(): BelongsTo
    {
        return $this->belongsTo(VehicleClass::class);
    }
}
