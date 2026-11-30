<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'description'])]
class VehicleClass extends Model
{
    public function tariffs(): HasMany
    {
        return $this->hasMany(TollTariff::class);
    }
}
