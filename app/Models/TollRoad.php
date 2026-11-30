<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'operator', 'source_note', 'is_demo'])]
class TollRoad extends Model
{
    protected function casts(): array
    {
        return ['is_demo' => 'boolean'];
    }

    public function gates(): HasMany
    {
        return $this->hasMany(TollGate::class);
    }

    public function connections(): HasMany
    {
        return $this->hasMany(TollConnection::class);
    }
}
