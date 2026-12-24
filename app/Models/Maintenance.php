<?php

namespace App\Models;

use App\Enums\MaintenanceType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Maintenance extends Model
{
    use HasFactory;

    protected $fillable = [
        'type', 'maintenance_date', 'hour_meter', 'cost_clp', 'description',
    ];

    protected function casts(): array
    {
        return [
            'type' => MaintenanceType::class,
            'maintenance_date' => 'date:Y-m-d',
            'hour_meter' => 'decimal:2',
            'cost_clp' => 'integer',
        ];
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }
}
