<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['route_id', 'toll_connection_id', 'sequence'])]
class RouteDetail extends Model
{
    public function route(): BelongsTo
    {
        return $this->belongsTo(Route::class);
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(TollConnection::class, 'toll_connection_id');
    }
}
