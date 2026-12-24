<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FuelLoad extends Model
{
    use HasFactory;

    protected $fillable = ['loaded_at', 'liters', 'amount_clp', 'hour_meter'];

    protected function casts(): array
    {
        return [
            'loaded_at' => 'datetime',
            'liters' => 'decimal:3',
            'amount_clp' => 'integer',
            'hour_meter' => 'decimal:2',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
